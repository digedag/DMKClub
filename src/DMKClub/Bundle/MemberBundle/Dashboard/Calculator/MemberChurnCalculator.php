<?php

namespace DMKClub\Bundle\MemberBundle\Dashboard\Calculator;

/**
 * Berechnet Austritte pro Jahr und die Kündigungsquote.
 *
 * Die Quote ist definiert als Austritte im Jahr geteilt durch den Bestand
 * am 1.1. des Jahres. Das laufende Jahr wird als vorläufig markiert.
 */
class MemberChurnCalculator extends AbstractMemberPeriodCalculator
{
    /**
     * @param array<int, array{startDate?: ?\DateTimeInterface, endDate?: ?\DateTimeInterface}> $members
     *
     * @return array<int, array{label: string, value: int}>
     */
    public function getExitsPerYear(array $members, int $fromYear, int $toYear): array
    {
        $result = [];
        for ($year = $fromYear; $year <= $toYear; $year++) {
            $count = 0;
            foreach ($members as $member) {
                $end = $this->normalizeDate($member['endDate'] ?? null);
                if (null !== $end && (int) $end->format('Y') === $year) {
                    $count++;
                }
            }

            $result[] = [
                'label' => (string) $year,
                'value' => $count,
            ];
        }

        return $result;
    }

    /**
     * @param array<int, array{startDate?: ?\DateTimeInterface, endDate?: ?\DateTimeInterface}> $members
     *
     * @return array<int, array{year: int, exits: int, stock: int, rate: ?float, provisional: bool}>
     */
    public function getChurnRates(
        array $members,
        int $fromYear,
        int $toYear,
        \DateTimeImmutable $today
    ): array {
        $currentYear = (int) $today->format('Y');
        $result = [];

        for ($year = $fromYear; $year <= $toYear; $year++) {
            $stockDate = (new \DateTimeImmutable(sprintf('%d-01-01', $year)))->setTime(0, 0);
            $exits = 0;
            $stock = 0;

            foreach ($members as $member) {
                $end = $this->normalizeDate($member['endDate'] ?? null);
                if (null !== $end && (int) $end->format('Y') === $year) {
                    $exits++;
                }
                if ($this->isActiveAt($member, $stockDate)) {
                    $stock++;
                }
            }

            $result[] = [
                'year' => $year,
                'exits' => $exits,
                'stock' => $stock,
                'rate' => $stock > 0 ? (float) ($exits / $stock * 100) : null,
                'provisional' => $year >= $currentYear,
            ];
        }

        return $result;
    }
}
