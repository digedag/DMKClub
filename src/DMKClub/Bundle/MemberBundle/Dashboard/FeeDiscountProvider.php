<?php

namespace DMKClub\Bundle\MemberBundle\Dashboard;

use Doctrine\Persistence\ManagerRegistry;
use DMKClub\Bundle\MemberBundle\Dashboard\Calculator\FeeDiscountCalculator;
use DMKClub\Bundle\MemberBundle\Entity\MemberFeeDiscount;

/**
 * Liefert die Daten für das Widget "Ermäßigungen".
 *
 * Berücksichtigt nur Mitglieder mit laufender Mitgliedschaft.
 */
class FeeDiscountProvider
{
    /** @var array<int, array<string, mixed>>|null */
    private ?array $discounts = null;

    public function __construct(
        private ManagerRegistry $registry,
        private FeeDiscountCalculator $calculator
    ) {
    }

    /**
     * @return array{activeMembers: int, activePeriods: int, expiring: int, unlimitedMembers: int}
     */
    public function getSummary(\DateTimeImmutable $today, int $days): array
    {
        return $this->calculator->getSummary($this->getDiscounts($today), $today, $days);
    }

    /**
     * @return array<int, array{memberId: int, memberName: string, startDate: ?\DateTimeImmutable,
     *     endDate: ?\DateTimeImmutable, reason: string, daysLeft: int}>
     */
    public function getExpiringDiscounts(\DateTimeImmutable $today, int $days): array
    {
        return $this->calculator->getExpiringDiscounts($this->getDiscounts($today), $today, $days);
    }

    /**
     * @return array<int, array{memberId: int, memberName: string, startDate: ?\DateTimeImmutable,
     *     endDate: ?\DateTimeImmutable, reason: string}>
     */
    public function getActiveDiscounts(\DateTimeImmutable $today): array
    {
        return $this->calculator->getActiveDiscounts($this->getDiscounts($today), $today);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getDiscounts(\DateTimeImmutable $today): array
    {
        if (null === $this->discounts) {
            $repository = $this->registry->getRepository(MemberFeeDiscount::class);
            $this->discounts = $repository->createQueryBuilder('d')
                ->select(
                    'd.id',
                    'IDENTITY(d.member) AS memberId',
                    'm.name AS memberName',
                    'c.firstName',
                    'c.lastName',
                    'd.startDate',
                    'd.endDate',
                    'd.reason'
                )
                ->join('d.member', 'm')
                ->leftJoin('m.contact', 'c')
                ->where('m.endDate IS NULL OR m.endDate >= :today')
                ->setParameter('today', $today)
                ->getQuery()
                ->getArrayResult();
        }

        return $this->discounts;
    }
}
