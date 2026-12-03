<?php

namespace DMKClub\Bundle\MemberBundle\Dashboard\Calculator;

/**
 * Berechnet Neuaufnahmen pro Jahr und die Zuwachsquote.
 *
 * Die Quote ist definiert als Neuaufnahmen im Jahr geteilt durch den Bestand
 * am 1.1. des Jahres. Das laufende Jahr wird als vorläufig markiert.
 */
class MemberGrowthCalculator extends AbstractMemberPeriodCalculator
{
    /**
     * @param array<int, array{startDate?: ?\DateTimeInterface, endDate?: ?\DateTimeInterface}> $members
     *
     * @return array<int, array{label: string, value: int}>
     */
    public function getNewMembersPerYear(array $members, int $fromYear, int $toYear): array
    {
        $result = [];
        for ($year = $fromYear; $year <= $toYear; $year++) {
            $count = 0;
            foreach ($members as $member) {
                $start = $this->normalizeDate($member['startDate'] ?? null);
                if (null !== $start && (int) $start->format('Y') === $year) {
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
     * @return array<int, array{year: int, newMembers: int, stock: int, rate: ?float, provisional: bool}>
     */
    public function getAcquisitionRates(
        array $members,
        int $fromYear,
        int $toYear,
        \DateTimeImmutable $today
    ): array {
        $currentYear = (int) $today->format('Y');
        $result = [];

        for ($year = $fromYear; $year <= $toYear; $year++) {
            $stockDate = (new \DateTimeImmutable(sprintf('%d-01-01', $year)))->setTime(0, 0);
            $newMembers = 0;
            $stock = 0;

            foreach ($members as $member) {
                $start = $this->normalizeDate($member['startDate'] ?? null);
                if (null !== $start && (int) $start->format('Y') === $year) {
                    $newMembers++;
                }
                if ($this->isActiveAt($member, $stockDate)) {
                    $stock++;
                }
            }

            $result[] = [
                'year' => $year,
                'newMembers' => $newMembers,
                'stock' => $stock,
                'rate' => $stock > 0 ? (float) ($newMembers / $stock * 100) : null,
                'provisional' => $year >= $currentYear,
            ];
        }

        return $result;
    }
}
