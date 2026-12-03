<?php

namespace DMKClub\Bundle\MemberBundle\Dashboard;

use Doctrine\Persistence\ManagerRegistry;
use DMKClub\Bundle\MemberBundle\Dashboard\Calculator\OutstandingFeeCalculator;
use DMKClub\Bundle\MemberBundle\Entity\MemberFee;
use DMKClub\Bundle\MemberBundle\Entity\Repository\MemberFeeRepository;

/**
 * Liefert die Daten für das Widget "Offene Forderungen".
 */
class OutstandingFeeProvider
{
    /** @var array<int, array<string, mixed>>|null */
    private ?array $fees = null;

    public function __construct(
        private ManagerRegistry $registry,
        private OutstandingFeeCalculator $calculator
    ) {
    }

    /**
     * @return array{totalOpen: int, count: int, members: int}
     */
    public function getSummary(): array
    {
        return $this->calculator->getSummary($this->getFees());
    }

    /**
     * @return array<string, int>
     */
    public function getAgingBuckets(\DateTimeImmutable $today): array
    {
        return $this->calculator->getAgingBuckets($this->getFees(), $today);
    }

    /**
     * @return array<int, array{memberId: int, memberName: string, open: int, dueDate: ?\DateTimeImmutable, daysOverdue: ?int}>
     */
    public function getOldestOpen(\DateTimeImmutable $today, int $limit = 10): array
    {
        return $this->calculator->getOldestOpen($this->getFees(), $today, $limit);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getFees(): array
    {
        if (null === $this->fees) {
            /** @var MemberFeeRepository $repository */
            $repository = $this->registry->getRepository(MemberFee::class);
            $this->fees = $repository->getOpenFeesForDashboard();
        }

        return $this->fees;
    }
}
