<?php

namespace DMKClub\Bundle\MemberBundle\Dashboard;

use Doctrine\Persistence\ManagerRegistry;
use DMKClub\Bundle\MemberBundle\Dashboard\Calculator\MemberDevelopmentCalculator;
use DMKClub\Bundle\MemberBundle\Entity\Member;
use DMKClub\Bundle\MemberBundle\Entity\Repository\MemberRepository;

/**
 * Liefert die Daten für das Widget "Mitgliederentwicklung".
 */
class MemberDevelopmentProvider
{
    /** @var array<int, array{startDate: ?\DateTimeInterface, endDate: ?\DateTimeInterface}>|null */
    private ?array $members = null;

    public function __construct(
        private ManagerRegistry $registry,
        private MemberDevelopmentCalculator $calculator
    ) {
    }

    /**
     * @return array<int, array{year: int, entries: int, exits: int, net: int, stock: int,
     *     entriesRate: ?float, exitsRate: ?float, provisional: bool}>
     */
    public function getYearStatistics(int $fromYear, int $toYear, \DateTimeImmutable $today): array
    {
        return $this->calculator->getYearStatistics($this->getMembers(), $fromYear, $toYear, $today);
    }

    /**
     * @return array<int, array{startDate: ?\DateTimeInterface, endDate: ?\DateTimeInterface}>
     */
    private function getMembers(): array
    {
        if (null === $this->members) {
            /** @var MemberRepository $repository */
            $repository = $this->registry->getRepository(Member::class);
            $this->members = $repository->getMemberPeriodsForDashboard();
        }

        return $this->members;
    }
}
