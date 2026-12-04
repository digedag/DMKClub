<?php

namespace DMKClub\Bundle\MemberBundle\Dashboard\Calculator;

/**
 * Wertet Abschreibungen von Mitgliedsbeiträgen aus.
 */
class WriteOffCalculator
{
    /**
     * @param array<int, array{memberId?: mixed, memberName?: mixed, firstName?: mixed, lastName?: mixed,
     *     writtenOffTotal?: mixed, writtenOffAt?: mixed, writtenOffReason?: mixed}> $writeOffs
     *
     * @return array{total: int, count: int, members: int}
     */
    public function getSummary(
        array $writeOffs,
        ?\DateTimeImmutable $from = null,
        ?\DateTimeImmutable $to = null
    ): array {
        $filtered = $this->filterByPeriod($writeOffs, $from, $to);
        $total = 0;
        $members = [];

        foreach ($filtered as $writeOff) {
            $total += $this->getAmount($writeOff);
            if (isset($writeOff['memberId'])) {
                $members[(int) $writeOff['memberId']] = true;
            }
        }

        return [
            'total' => $total,
            'count' => count($filtered),
            'members' => count($members),
        ];
    }

    /**
     * @param array<int, array{memberId?: mixed, memberName?: mixed, firstName?: mixed, lastName?: mixed,
     *     writtenOffTotal?: mixed, writtenOffAt?: mixed, writtenOffReason?: mixed}> $writeOffs
     *
     * @return array<int, array{memberId: int, memberName: string, amount: int,
     *     date: ?\DateTimeImmutable, reason: string}>
     */
    public function getRecent(
        array $writeOffs,
        ?\DateTimeImmutable $from = null,
        ?\DateTimeImmutable $to = null,
        int $limit = 20
    ): array {
        $rows = [];
        foreach ($this->filterByPeriod($writeOffs, $from, $to) as $writeOff) {
            $name = trim((string) ($writeOff['memberName'] ?? ''));
            if ('' === $name) {
                $name = trim(sprintf('%s %s', $writeOff['firstName'] ?? '', $writeOff['lastName'] ?? ''));
            }

            $rows[] = [
                'memberId' => (int) ($writeOff['memberId'] ?? 0),
                'memberName' => $name,
                'amount' => $this->getAmount($writeOff),
                'date' => $this->normalizeDate($writeOff['writtenOffAt'] ?? null),
                'reason' => trim((string) ($writeOff['writtenOffReason'] ?? '')),
            ];
        }

        usort($rows, static function (array $left, array $right): int {
            $leftDate = $left['date']?->format('Y-m-d') ?? '0000-00-00';
            $rightDate = $right['date']?->format('Y-m-d') ?? '0000-00-00';

            $compare = $rightDate <=> $leftDate;

            return 0 !== $compare ? $compare : strcmp($left['memberName'], $right['memberName']);
        });

        return array_slice($rows, 0, max(0, $limit));
    }

    /**
     * @param array<int, array{writtenOffAt?: mixed}> $writeOffs
     *
     * @return array<int, array<string, mixed>>
     */
    private function filterByPeriod(
        array $writeOffs,
        ?\DateTimeImmutable $from,
        ?\DateTimeImmutable $to
    ): array {
        $from = $from?->setTime(0, 0);
        $to = $to?->setTime(0, 0);

        return array_values(array_filter($writeOffs, function (array $writeOff) use ($from, $to): bool {
            $date = $this->normalizeDate($writeOff['writtenOffAt'] ?? null);
            if (null === $date) {
                return false;
            }

            if (null !== $from && $date < $from) {
                return false;
            }
            if (null !== $to && $date > $to) {
                return false;
            }

            return true;
        }));
    }

    /**
     * @param array{writtenOffTotal?: mixed} $writeOff
     */
    private function getAmount(array $writeOff): int
    {
        return max(0, (int) ($writeOff['writtenOffTotal'] ?? 0));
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
