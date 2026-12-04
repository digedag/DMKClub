<?php

namespace DMKClub\Bundle\MemberBundle\Dashboard\Calculator;

/**
 * Wertet offene Beitragsforderungen für das Dashboard aus.
 *
 * Beträge sind ganzzahlige Cent. Die Klasse ist doctrinefrei und damit
 * ohne Datenbank testbar.
 */
class OutstandingFeeCalculator
{
    public const BUCKET_NOT_DUE = 'not_due';
    public const BUCKET_DAYS_1_30 = 'days_1_30';
    public const BUCKET_DAYS_31_60 = 'days_31_60';
    public const BUCKET_DAYS_61_90 = 'days_61_90';
    public const BUCKET_OVER_90 = 'over_90';
    public const BUCKET_NO_DUE_DATE = 'no_due_date';

    /**
     * @param array<int, array{memberId?: mixed, priceTotal?: mixed, payedTotal?: mixed, writtenOffTotal?: mixed}> $fees
     *
     * @return array{totalOpen: int, count: int, members: int}
     */
    public function getSummary(array $fees): array
    {
        $totalOpen = 0;
        $count = 0;
        $members = [];

        foreach ($fees as $fee) {
            $open = $this->getOpenAmount($fee);
            if ($open <= 0) {
                continue;
            }

            $totalOpen += $open;
            $count++;
            if (isset($fee['memberId'])) {
                $members[(int) $fee['memberId']] = true;
            }
        }

        return [
            'totalOpen' => $totalOpen,
            'count' => $count,
            'members' => count($members),
        ];
    }

    /**
     * @param array<int, array{priceTotal?: mixed, payedTotal?: mixed, writtenOffTotal?: mixed, dueDate?: mixed, billDate?: mixed}> $fees
     *
     * @return array<string, int>
     */
    public function getAgingBuckets(array $fees, \DateTimeImmutable $today): array
    {
        $today = $today->setTime(0, 0);
        $buckets = [
            self::BUCKET_NOT_DUE => 0,
            self::BUCKET_DAYS_1_30 => 0,
            self::BUCKET_DAYS_31_60 => 0,
            self::BUCKET_DAYS_61_90 => 0,
            self::BUCKET_OVER_90 => 0,
            self::BUCKET_NO_DUE_DATE => 0,
        ];

        foreach ($fees as $fee) {
            $open = $this->getOpenAmount($fee);
            if ($open <= 0) {
                continue;
            }

            $reference = $this->getReferenceDate($fee);
            if (null === $reference) {
                $buckets[self::BUCKET_NO_DUE_DATE] += $open;
                continue;
            }

            if ($reference >= $today) {
                $buckets[self::BUCKET_NOT_DUE] += $open;
                continue;
            }

            $days = (int) $reference->diff($today)->days;
            if ($days <= 30) {
                $buckets[self::BUCKET_DAYS_1_30] += $open;
            } elseif ($days <= 60) {
                $buckets[self::BUCKET_DAYS_31_60] += $open;
            } elseif ($days <= 90) {
                $buckets[self::BUCKET_DAYS_61_90] += $open;
            } else {
                $buckets[self::BUCKET_OVER_90] += $open;
            }
        }

        return $buckets;
    }

    /**
     * @param array<int, array{memberId?: mixed, memberName?: mixed, firstName?: mixed, lastName?: mixed,
     *     priceTotal?: mixed, payedTotal?: mixed, writtenOffTotal?: mixed, dueDate?: mixed, billDate?: mixed}> $fees
     *
     * @return array<int, array{memberId: int, memberName: string, open: int, dueDate: ?\DateTimeImmutable, daysOverdue: ?int}>
     */
    public function getOldestOpen(array $fees, \DateTimeImmutable $today, int $limit = 10): array
    {
        $today = $today->setTime(0, 0);
        $rows = [];

        foreach ($fees as $fee) {
            $open = $this->getOpenAmount($fee);
            if ($open <= 0) {
                continue;
            }

            $reference = $this->getReferenceDate($fee);
            $daysOverdue = null;
            if (null !== $reference) {
                $daysOverdue = $reference >= $today ? 0 : (int) $reference->diff($today)->days;
            }

            $rows[] = [
                'memberId' => (int) ($fee['memberId'] ?? 0),
                'memberName' => $this->getMemberName($fee),
                'open' => $open,
                'dueDate' => $reference,
                'daysOverdue' => $daysOverdue,
            ];
        }

        usort($rows, static function (array $left, array $right): int {
            $leftDate = $left['dueDate']?->format('Y-m-d') ?? '9999-12-31';
            $rightDate = $right['dueDate']?->format('Y-m-d') ?? '9999-12-31';

            $compare = $leftDate <=> $rightDate;

            return 0 !== $compare ? $compare : $right['open'] <=> $left['open'];
        });

        return array_slice($rows, 0, max(0, $limit));
    }

    /**
     * @param array{priceTotal?: mixed, payedTotal?: mixed, writtenOffTotal?: mixed} $fee
     */
    private function getOpenAmount(array $fee): int
    {
        return max(
            0,
            (int) ($fee['priceTotal'] ?? 0)
            - (int) ($fee['payedTotal'] ?? 0)
            - (int) ($fee['writtenOffTotal'] ?? 0)
        );
    }

    /**
     * @param array{dueDate?: mixed, billDate?: mixed} $fee
     */
    private function getReferenceDate(array $fee): ?\DateTimeImmutable
    {
        return $this->normalizeDate($fee['dueDate'] ?? null)
            ?? $this->normalizeDate($fee['billDate'] ?? null);
    }

    /**
     * @param array{memberName?: mixed, firstName?: mixed, lastName?: mixed} $fee
     */
    private function getMemberName(array $fee): string
    {
        $name = trim((string) ($fee['memberName'] ?? ''));
        if ('' !== $name) {
            return $name;
        }

        return trim(sprintf('%s %s', $fee['firstName'] ?? '', $fee['lastName'] ?? ''));
    }

    private function normalizeDate(mixed $date): ?\DateTimeImmutable
    {
        if ($date instanceof \DateTimeImmutable) {
            return $date->setTime(0, 0);
        }
        if ($date instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($date)->setTime(0, 0);
        }
        if (is_string($date) && '' !== $date) {
            try {
                return (new \DateTimeImmutable($date))->setTime(0, 0);
            } catch (\Exception) {
                return null;
            }
        }

        return null;
    }
}
