<?php

namespace DMKClub\Bundle\MemberBundle\Dashboard;

use Doctrine\Persistence\ManagerRegistry;
use DMKClub\Bundle\MemberBundle\Dashboard\Calculator\MemberGrowthCalculator;
use DMKClub\Bundle\MemberBundle\Entity\Member;
use DMKClub\Bundle\MemberBundle\Entity\Repository\MemberRepository;

/**
 * Liefert die Daten für das Widget "Neue Mitglieder pro Jahr".
 */
class MemberGrowthProvider
{
    /** @var array<int, array{startDate: ?\DateTimeInterface, endDate: ?\DateTimeInterface}>|null */
    private ?array $members = null;

    public function __construct(
        private ManagerRegistry $registry,
        private MemberGrowthCalculator $calculator
    ) {
    }

    /**
     * @return array<int, array{label: string, value: int}>
     */
    public function getNewMembersPerYear(int $fromYear, int $toYear): array
    {
        return $this->calculator->getNewMembersPerYear($this->getMembers(), $fromYear, $toYear);
    }

    /**
     * @return array<int, array{year: int, newMembers: int, stock: int, rate: ?float, provisional: bool}>
     */
    public function getAcquisitionRates(int $fromYear, int $toYear, \DateTimeImmutable $today): array
    {
        return $this->calculator->getAcquisitionRates($this->getMembers(), $fromYear, $toYear, $today);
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
