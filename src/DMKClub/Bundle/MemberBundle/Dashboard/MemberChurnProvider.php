<?php

namespace DMKClub\Bundle\MemberBundle\Dashboard;

use Doctrine\Persistence\ManagerRegistry;
use DMKClub\Bundle\MemberBundle\Dashboard\Calculator\MemberChurnCalculator;
use DMKClub\Bundle\MemberBundle\Entity\Member;
use DMKClub\Bundle\MemberBundle\Entity\Repository\MemberRepository;

/**
 * Liefert die Daten für das Widget "Austritte und Kündigungsquote".
 */
class MemberChurnProvider
{
    /** @var array<int, array{startDate: ?\DateTimeInterface, endDate: ?\DateTimeInterface}>|null */
    private ?array $members = null;

    public function __construct(
        private ManagerRegistry $registry,
        private MemberChurnCalculator $calculator
    ) {
    }

    /**
     * @return array<int, array{label: string, value: int}>
     */
    public function getExitsPerYear(int $fromYear, int $toYear): array
    {
        return $this->calculator->getExitsPerYear($this->getMembers(), $fromYear, $toYear);
    }

    /**
     * @return array<int, array{year: int, exits: int, stock: int, rate: ?float, provisional: bool}>
     */
    public function getChurnRates(int $fromYear, int $toYear, \DateTimeImmutable $today): array
    {
        return $this->calculator->getChurnRates($this->getMembers(), $fromYear, $toYear, $today);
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
