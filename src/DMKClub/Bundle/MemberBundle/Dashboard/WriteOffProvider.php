<?php

namespace DMKClub\Bundle\MemberBundle\Dashboard;

use Doctrine\Persistence\ManagerRegistry;
use DMKClub\Bundle\MemberBundle\Dashboard\Calculator\WriteOffCalculator;
use DMKClub\Bundle\MemberBundle\Entity\MemberFee;

/**
 * Liefert die Daten für das Widget "Abschreibungen".
 */
class WriteOffProvider
{
    /** @var array<int, array<string, mixed>>|null */
    private ?array $writeOffs = null;

    public function __construct(
        private ManagerRegistry $registry,
        private WriteOffCalculator $calculator
    ) {
    }

    /**
     * @return array{total: int, count: int, members: int}
     */
    public function getSummary(?\DateTimeImmutable $from, ?\DateTimeImmutable $to): array
    {
        return $this->calculator->getSummary($this->getWriteOffs(), $from, $to);
    }

    /**
     * @return array<int, array{memberId: int, memberName: string, amount: int,
     *     date: ?\DateTimeImmutable, reason: string}>
     */
    public function getRecent(
        ?\DateTimeImmutable $from,
        ?\DateTimeImmutable $to,
        int $limit = 20
    ): array {
        return $this->calculator->getRecent($this->getWriteOffs(), $from, $to, $limit);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getWriteOffs(): array
    {
        if (null === $this->writeOffs) {
            $this->writeOffs = $this->registry->getRepository(MemberFee::class)
                ->createQueryBuilder('f')
                ->select(
                    'f.id',
                    'IDENTITY(f.member) AS memberId',
                    'm.name AS memberName',
                    'c.firstName',
                    'c.lastName',
                    'f.writtenOffTotal',
                    'f.writtenOffAt',
                    'f.writtenOffReason'
                )
                ->join('f.member', 'm')
                ->leftJoin('m.contact', 'c')
                ->where('COALESCE(f.writtenOffTotal, 0) > 0')
                ->getQuery()
                ->getArrayResult();
        }

        return $this->writeOffs;
    }
}
