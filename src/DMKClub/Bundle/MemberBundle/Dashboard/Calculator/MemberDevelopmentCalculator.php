<?php

namespace DMKClub\Bundle\MemberBundle\Dashboard\Calculator;

/**
 * Berechnet Eintritte, Austritte, Saldo und Bestand je Jahr.
 */
class MemberDevelopmentCalculator extends AbstractMemberPeriodCalculator
{
    /**
     * @param array<int, array{startDate?: ?\DateTimeInterface, endDate?: ?\DateTimeInterface}> $members
     *
     * @return array<int, array{year: int, entries: int, exits: int, net: int, stock: int,
     *     entriesRate: ?float, exitsRate: ?float, provisional: bool}>
     */
    public function getYearStatistics(
        array $members,
        int $fromYear,
        int $toYear,
        \DateTimeImmutable $today
    ): array {
        $currentYear = (int) $today->format('Y');
        $result = [];

        for ($year = $fromYear; $year <= $toYear; $year++) {
            $stockDate = (new \DateTimeImmutable(sprintf('%d-01-01', $year)))->setTime(0, 0);
            $entries = 0;
            $exits = 0;
            $stock = 0;

            foreach ($members as $member) {
                $start = $this->normalizeDate($member['startDate'] ?? null);
                $end = $this->normalizeDate($member['endDate'] ?? null);

                if (null !== $start && (int) $start->format('Y') === $year) {
                    $entries++;
                }
                if (null !== $end && (int) $end->format('Y') === $year) {
                    $exits++;
                }
                if ($this->isActiveAt($member, $stockDate)) {
                    $stock++;
                }
            }

            $result[] = [
                'year' => $year,
                'entries' => $entries,
                'exits' => $exits,
                'net' => $entries - $exits,
                'stock' => $stock,
                'entriesRate' => $stock > 0 ? (float) ($entries / $stock * 100) : null,
                'exitsRate' => $stock > 0 ? (float) ($exits / $stock * 100) : null,
                'provisional' => $year >= $currentYear,
            ];
        }

        return $result;
    }
}
