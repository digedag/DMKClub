<?php

namespace DMKClub\Bundle\MemberBundle\Dashboard;

use Doctrine\Persistence\ManagerRegistry;
use DMKClub\Bundle\MemberBundle\Dashboard\Calculator\MemberStockCalculator;
use DMKClub\Bundle\MemberBundle\Entity\Member;
use DMKClub\Bundle\MemberBundle\Entity\Repository\MemberRepository;

/**
 * Liefert die Daten für das Widget "Mitgliederbestand".
 */
class MemberStockProvider
{
    /** @var array<int, array{startDate: ?\DateTimeInterface, endDate: ?\DateTimeInterface}>|null */
    private ?array $members = null;

    public function __construct(
        private ManagerRegistry $registry,
        private MemberStockCalculator $calculator
    ) {
    }

    /**
     * @return array<int, array{label: string, value: int}>
     */
    public function getMonthlyStock(\DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        return $this->calculator->getMonthlyStock($this->getMembers(), $from, $to);
    }

    public function getCurrentTotal(\DateTimeImmutable $today): int
    {
        return $this->calculator->getCurrentTotal($this->getMembers(), $today);
    }

    /**
     * @return array{absolute: int, percent: ?float}
     */
    public function getGrowthLast12Months(\DateTimeImmutable $today): array
    {
        return $this->calculator->getGrowthLast12Months($this->getMembers(), $today);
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
