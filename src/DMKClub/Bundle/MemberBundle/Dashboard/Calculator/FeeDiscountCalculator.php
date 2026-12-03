<?php

namespace DMKClub\Bundle\MemberBundle\Dashboard\Calculator;

/**
 * Wertet laufende und bald auslaufende Ermäßigungen aus.
 *
 * Beträge sind hier bewusst nicht enthalten: Die Höhe der Ermäßigung ist die
 * Processor-Option "fee_discount" des Abrechnungslaufs und nicht am
 * MemberFeeDiscount gespeichert.
 */
class FeeDiscountCalculator
{
    /**
     * @param array<int, array{memberId?: mixed, memberName?: mixed, firstName?: mixed, lastName?: mixed,
     *     startDate?: mixed, endDate?: mixed, reason?: mixed}> $discounts
     *
     * @return array<int, array{memberId: int, memberName: string, startDate: ?\DateTimeImmutable,
     *     endDate: ?\DateTimeImmutable, reason: string}>
     */
    public function getActiveDiscounts(array $discounts, \DateTimeImmutable $today): array
    {
        $today = $today->setTime(0, 0);
        $result = [];

        foreach ($discounts as $discount) {
            if (!$this->isActive($discount, $today)) {
                continue;
            }
            $result[] = $this->normalizeDiscount($discount);
        }

        usort($result, static function (array $left, array $right): int {
            $leftDate = $left['endDate']?->format('Y-m-d') ?? '9999-12-31';
            $rightDate = $right['endDate']?->format('Y-m-d') ?? '9999-12-31';

            $compare = $leftDate <=> $rightDate;

            return 0 !== $compare ? $compare : strcmp($left['memberName'], $right['memberName']);
        });

        return $result;
    }

    /**
     * @param array<int, array{memberId?: mixed, memberName?: mixed, firstName?: mixed, lastName?: mixed,
     *     startDate?: mixed, endDate?: mixed, reason?: mixed}> $discounts
     *
     * @return array<int, array{memberId: int, memberName: string, startDate: ?\DateTimeImmutable,
     *     endDate: ?\DateTimeImmutable, reason: string, daysLeft: int}>
     */
    public function getExpiringDiscounts(
        array $discounts,
        \DateTimeImmutable $today,
        int $days
    ): array {
        $today = $today->setTime(0, 0);
        $lastDay = $today->modify(sprintf('+%d days', max(0, $days)));
        $result = [];

        foreach ($discounts as $discount) {
            if (!$this->isActive($discount, $today)) {
                continue;
            }

            $end = $this->normalizeDate($discount['endDate'] ?? null);
            if (null === $end || $end < $today || $end > $lastDay) {
                continue;
            }

            $row = $this->normalizeDiscount($discount);
            $row['daysLeft'] = (int) $today->diff($end)->days;
            $result[] = $row;
        }

        usort($result, static function (array $left, array $right): int {
            return $left['endDate'] <=> $right['endDate']
                ?: strcmp($left['memberName'], $right['memberName']);
        });

        return $result;
    }

    /**
     * @param array<int, array{memberId?: mixed, memberName?: mixed, firstName?: mixed, lastName?: mixed,
     *     startDate?: mixed, endDate?: mixed, reason?: mixed}> $discounts
     *
     * @return array{activeMembers: int, activePeriods: int, expiring: int, unlimitedMembers: int}
     */
    public function getSummary(array $discounts, \DateTimeImmutable $today, int $days): array
    {
        $active = $this->getActiveDiscounts($discounts, $today);
        $activeMembers = [];
        $unlimitedMembers = [];
        foreach ($active as $discount) {
            $activeMembers[$discount['memberId']] = true;
            if (null === $discount['endDate']) {
                $unlimitedMembers[$discount['memberId']] = true;
            }
        }

        return [
            'activeMembers' => count($activeMembers),
            'activePeriods' => count($active),
            'expiring' => count($this->getExpiringDiscounts($discounts, $today, $days)),
            'unlimitedMembers' => count($unlimitedMembers),
        ];
    }

    /**
     * @param array{startDate?: mixed, endDate?: mixed} $discount
     */
    private function isActive(array $discount, \DateTimeImmutable $today): bool
    {
        $start = $this->normalizeDate($discount['startDate'] ?? null);
        $end = $this->normalizeDate($discount['endDate'] ?? null);

        if (null !== $start && $start > $today) {
            return false;
        }
        if (null !== $end && $end < $today) {
            return false;
        }

        return true;
    }

    /**
     * @param array{memberId?: mixed, memberName?: mixed, firstName?: mixed, lastName?: mixed,
     *     startDate?: mixed, endDate?: mixed, reason?: mixed} $discount
     *
     * @return array{memberId: int, memberName: string, startDate: ?\DateTimeImmutable,
     *     endDate: ?\DateTimeImmutable, reason: string}
     */
    private function normalizeDiscount(array $discount): array
    {
        $name = trim((string) ($discount['memberName'] ?? ''));
        if ('' === $name) {
            $name = trim(sprintf('%s %s', $discount['firstName'] ?? '', $discount['lastName'] ?? ''));
        }

        return [
            'memberId' => (int) ($discount['memberId'] ?? 0),
            'memberName' => $name,
            'startDate' => $this->normalizeDate($discount['startDate'] ?? null),
            'endDate' => $this->normalizeDate($discount['endDate'] ?? null),
            'reason' => trim((string) ($discount['reason'] ?? '')),
        ];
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
