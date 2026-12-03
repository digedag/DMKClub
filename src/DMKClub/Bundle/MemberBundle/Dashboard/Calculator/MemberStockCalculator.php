<?php

namespace DMKClub\Bundle\MemberBundle\Dashboard\Calculator;

/**
 * Berechnet den Mitgliederbestand aus Eintritts- und Austrittsdaten.
 *
 * Die Klasse ist bewusst unabhängig von Doctrine, damit die Monats- und
 * Grenzlogik ohne Datenbank getestet werden kann.
 */
class MemberStockCalculator extends AbstractMemberPeriodCalculator
{
    /**
     * @param array<int, array{startDate?: ?\DateTimeInterface, endDate?: ?\DateTimeInterface}> $members
     *
     * @return array<int, array{label: string, value: int}>
     */
    public function getMonthlyStock(array $members, \DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        $from = $this->firstDayOfMonth($from);
        $to = $this->firstDayOfMonth($to);
        if ($to < $from) {
            return [];
        }

        $result = [];
        $month = $from;
        while ($month <= $to) {
            $monthEnd = $month->modify('last day of this month')->setTime(0, 0);
            $count = 0;
            foreach ($members as $member) {
                if ($this->isMemberInPeriod($member, $month, $monthEnd)) {
                    $count++;
                }
            }

            $result[] = [
                'label' => $month->format('Y-m-d'),
                'value' => $count,
            ];
            $month = $month->modify('+1 month');
        }

        return $result;
    }

    /**
     * @param array<int, array{startDate?: ?\DateTimeInterface, endDate?: ?\DateTimeInterface}> $members
     */
    public function getCurrentTotal(array $members, \DateTimeImmutable $today): int
    {
        $today = $today->setTime(0, 0);
        $count = 0;
        foreach ($members as $member) {
            if ($this->isActiveAt($member, $today)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @param array<int, array{startDate?: ?\DateTimeInterface, endDate?: ?\DateTimeInterface}> $members
     *
     * @return array{absolute: int, percent: ?float}
     */
    public function getGrowthLast12Months(array $members, \DateTimeImmutable $today): array
    {
        $today = $today->setTime(0, 0);
        $previous = $today->modify('-12 months');

        $currentTotal = $this->getCurrentTotal($members, $today);
        $previousTotal = $this->getCurrentTotal($members, $previous);
        $absolute = $currentTotal - $previousTotal;

        return [
            'absolute' => $absolute,
            'percent' => $previousTotal > 0 ? (float) ($absolute / $previousTotal * 100) : null,
        ];
    }

    /**
     * @param array{startDate?: ?\DateTimeInterface, endDate?: ?\DateTimeInterface} $member
     */
    private function isMemberInPeriod(array $member, \DateTimeImmutable $periodStart, \DateTimeImmutable $periodEnd): bool
    {
        $start = $this->normalizeDate($member['startDate'] ?? null);
        $end = $this->normalizeDate($member['endDate'] ?? null);

        if (null !== $start && $start > $periodEnd) {
            return false;
        }
        if (null !== $end && $end < $periodStart) {
            return false;
        }

        return true;
    }

    private function firstDayOfMonth(\DateTimeImmutable $date): \DateTimeImmutable
    {
        return $date->setDate((int) $date->format('Y'), (int) $date->format('n'), 1)->setTime(0, 0);
    }
}
