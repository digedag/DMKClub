<?php

namespace DMKClub\Bundle\MemberBundle\Dashboard;

/**
 * Berechnet die kommenden Geburtstage einer Personenliste.
 *
 * Die Liste ist bewusst unabhängig von Doctrine, damit die Logik
 * (Jahreswechsel, 29. Februar, Sortierung) einfach testbar bleibt.
 */
class UpcomingBirthdayCalculator
{
    /**
     * @param array<int, array{id?: mixed, firstName?: ?string, lastName?: ?string, birthday?: mixed}> $people
     *
     * @return array<int, array{id: mixed, name: string, birthday: \DateTimeInterface, nextBirthday: \DateTimeImmutable, age: int, daysLeft: int}>
     */
    public function getUpcomingBirthdays(array $people, \DateTimeImmutable $today, int $days): array
    {
        $today = $today->setTime(0, 0);
        $lastDay = $today->modify(sprintf('+%d days', max(0, $days)));
        $result = [];

        foreach ($people as $person) {
            $birthday = $this->normalizeBirthday($person['birthday'] ?? null);
            if (null === $birthday) {
                continue;
            }

            $nextBirthday = $this->getNextBirthday($birthday, $today);
            if ($nextBirthday < $today || $nextBirthday > $lastDay) {
                continue;
            }

            $result[] = [
                'id' => $person['id'] ?? null,
                'name' => trim(($person['firstName'] ?? '') . ' ' . ($person['lastName'] ?? '')),
                'birthday' => $birthday,
                'nextBirthday' => $nextBirthday,
                // Der 29. Februar wird in Nicht-Schaltjahren am 28. Februar gefeiert.
                'age' => (int) $nextBirthday->format('Y') - (int) $birthday->format('Y'),
                'daysLeft' => (int) $today->diff($nextBirthday)->days,
            ];
        }

        usort($result, static function (array $left, array $right): int {
            $compare = $left['nextBirthday'] <=> $right['nextBirthday'];

            return 0 !== $compare ? $compare : strcmp($left['name'], $right['name']);
        });

        return $result;
    }

    public function getNextBirthday(\DateTimeInterface $birthday, \DateTimeImmutable $today): \DateTimeImmutable
    {
        $month = (int) $birthday->format('n');
        $day = (int) $birthday->format('j');
        $year = (int) $today->format('Y');

        $nextBirthday = $this->createDate($today, $year, $month, $day);
        if ($nextBirthday < $today) {
            $nextBirthday = $this->createDate($today, $year + 1, $month, $day);
        }

        return $nextBirthday;
    }

    private function createDate(\DateTimeImmutable $reference, int $year, int $month, int $day): \DateTimeImmutable
    {
        if (2 === $month && 29 === $day && !checkdate(2, 29, $year)) {
            $day = 28;
        }

        return $reference->setDate($year, $month, $day);
    }

    private function normalizeBirthday(mixed $birthday): ?\DateTimeImmutable
    {
        if ($birthday instanceof \DateTimeImmutable) {
            return $birthday;
        }

        if ($birthday instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($birthday);
        }

        if (is_string($birthday) && '' !== $birthday) {
            try {
                return new \DateTimeImmutable($birthday);
            } catch (\Exception) {
                return null;
            }
        }

        return null;
    }
}
