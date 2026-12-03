<?php

namespace DMKClub\Bundle\MemberBundle\Dashboard;

use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use DMKClub\Bundle\MemberBundle\Entity\Member;

/**
 * Liefert die Daten für das Widget "Datenqualität".
 *
 * Geprüft werden nur Mitglieder mit laufender Mitgliedschaft.
 */
class DataQualityProvider
{
    public function __construct(private ManagerRegistry $registry)
    {
    }

    /**
     * @return array<string, int> Prüfschlüssel => Anzahl
     */
    public function getCounts(): array
    {
        $counts = [];
        foreach (array_keys(DataQualityChecks::all()) as $check) {
            $counts[$check] = $this->getCount($check);
        }

        return $counts;
    }

    /**
     * @return array<int, array{id: int, name: string, memberCode: ?string}>
     */
    public function getMembers(string $check, int $limit = 200): array
    {
        if (!DataQualityChecks::isValid($check)) {
            return [];
        }

        $queryBuilder = $this->createListQueryBuilder($check);
        $queryBuilder->setMaxResults(max(1, $limit));

        return array_map(
            [$this, 'normalizeRow'],
            $queryBuilder->getQuery()->getArrayResult()
        );
    }

    private function getCount(string $check): int
    {
        $queryBuilder = $this->registry->getRepository(Member::class)
            ->createQueryBuilder('m')
            ->select('COUNT(DISTINCT m.id)')
            ->leftJoin('m.contact', 'c')
            ->where('m.endDate IS NULL');

        $this->applyCheck($queryBuilder, $check);

        return (int) $queryBuilder->getQuery()->getSingleScalarResult();
    }

    private function createListQueryBuilder(string $check): QueryBuilder
    {
        $queryBuilder = $this->registry->getRepository(Member::class)
            ->createQueryBuilder('m')
            ->select('m.id', 'm.name', 'm.memberCode', 'c.firstName', 'c.lastName')
            ->leftJoin('m.contact', 'c')
            ->where('m.endDate IS NULL')
            ->orderBy('c.lastName', 'ASC')
            ->addOrderBy('c.firstName', 'ASC');

        $this->applyCheck($queryBuilder, $check);

        return $queryBuilder;
    }

    private function applyCheck(QueryBuilder $queryBuilder, string $check): void
    {
        switch ($check) {
            case DataQualityChecks::BIRTHDAY:
                $queryBuilder->andWhere('c.birthday IS NULL');
                break;
            case DataQualityChecks::EMAIL:
                $queryBuilder
                    ->leftJoin('c.emails', 'e', 'WITH', 'e.primary = true')
                    ->andWhere("e.id IS NULL OR e.email IS NULL OR e.email = ''")
                    ->distinct();
                break;
            case DataQualityChecks::ADDRESS:
                $queryBuilder->andWhere('m.postalAddress IS NULL');
                break;
            case DataQualityChecks::PRIVACY:
                $queryBuilder->leftJoin('m.privacy', 'p')->andWhere('p.id IS NULL');
                break;
            case DataQualityChecks::BANK_ACCOUNT:
                $queryBuilder->andWhere('m.bankAccount IS NULL');
                break;
        }
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array{id: int, name: string, memberCode: ?string}
     */
    private function normalizeRow(array $row): array
    {
        $name = trim((string) ($row['name'] ?? ''));
        if ('' === $name) {
            $name = trim(sprintf('%s %s', $row['firstName'] ?? '', $row['lastName'] ?? ''));
        }

        return [
            'id' => (int) ($row['id'] ?? 0),
            'name' => $name,
            'memberCode' => $row['memberCode'] ?? null,
        ];
    }
}
