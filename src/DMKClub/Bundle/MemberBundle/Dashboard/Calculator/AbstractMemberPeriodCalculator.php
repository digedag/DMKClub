<?php

namespace DMKClub\Bundle\MemberBundle\Dashboard\Calculator;

/**
 * Gemeinsame Datums- und Mitgliedschaftslogik der Dashboard-Calculator.
 */
abstract class AbstractMemberPeriodCalculator
{
    /**
     * @param array{startDate?: ?\DateTimeInterface, endDate?: ?\DateTimeInterface} $member
     */
    protected function isActiveAt(array $member, \DateTimeImmutable $date): bool
    {
        $start = $this->normalizeDate($member['startDate'] ?? null);
        $end = $this->normalizeDate($member['endDate'] ?? null);

        if (null !== $start && $start > $date) {
            return false;
        }
        if (null !== $end && $end < $date) {
            return false;
        }

        return true;
    }

    protected function normalizeDate(mixed $date): ?\DateTimeImmutable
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
