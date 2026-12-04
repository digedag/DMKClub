<?php

namespace DMKClub\Bundle\MemberBundle\Tests\Unit\Dashboard;

use DMKClub\Bundle\MemberBundle\Dashboard\Calculator\WriteOffCalculator;
use PHPUnit\Framework\TestCase;

class WriteOffCalculatorTest extends TestCase
{
    private WriteOffCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new WriteOffCalculator();
    }

    public function testSummaryFiltersByPeriodAndCountsDistinctMembers(): void
    {
        $writeOffs = [
            ['memberId' => 1, 'writtenOffTotal' => 1000, 'writtenOffAt' => new \DateTimeImmutable('2024-06-15')],
            ['memberId' => 1, 'writtenOffTotal' => 500, 'writtenOffAt' => new \DateTimeImmutable('2024-07-01')],
            ['memberId' => 2, 'writtenOffTotal' => 2000, 'writtenOffAt' => new \DateTimeImmutable('2023-12-31')],
        ];

        $summary = $this->calculator->getSummary(
            $writeOffs,
            new \DateTimeImmutable('2024-01-01'),
            new \DateTimeImmutable('2024-12-31')
        );

        self::assertSame(1500, $summary['total']);
        self::assertSame(2, $summary['count']);
        self::assertSame(1, $summary['members']);
    }

    public function testSummaryWithoutPeriodIncludesAll(): void
    {
        $writeOffs = [
            ['memberId' => 1, 'writtenOffTotal' => 1000, 'writtenOffAt' => new \DateTimeImmutable('2024-06-15')],
            ['memberId' => 2, 'writtenOffTotal' => 500, 'writtenOffAt' => new \DateTimeImmutable('2020-01-01')],
        ];

        $summary = $this->calculator->getSummary($writeOffs, null, null);

        self::assertSame(1500, $summary['total']);
        self::assertSame(2, $summary['count']);
        self::assertSame(2, $summary['members']);
    }

    public function testRecentSortsByDateDescendingAndNormalizesRows(): void
    {
        $writeOffs = [
            [
                'memberId' => 1,
                'memberName' => 'Alt',
                'writtenOffTotal' => 1000,
                'writtenOffAt' => new \DateTimeImmutable('2024-01-01'),
                'writtenOffReason' => 'Altfall',
            ],
            [
                'memberId' => 2,
                'memberName' => '',
                'firstName' => 'Erika',
                'lastName' => 'Musterfrau',
                'writtenOffTotal' => 2000,
                'writtenOffAt' => new \DateTimeImmutable('2024-06-01'),
                'writtenOffReason' => '  uneinbringlich  ',
            ],
        ];

        $recent = $this->calculator->getRecent($writeOffs, null, null, 10);

        self::assertSame([2, 1], array_column($recent, 'memberId'));
        self::assertSame('Erika Musterfrau', $recent[0]['memberName']);
        self::assertSame('uneinbringlich', $recent[0]['reason']);
        self::assertSame(2000, $recent[0]['amount']);
    }

    public function testRecentRespectsLimitAndIgnoresRowsWithoutDate(): void
    {
        $writeOffs = [
            ['memberId' => 1, 'writtenOffTotal' => 1000, 'writtenOffAt' => new \DateTimeImmutable('2024-01-01')],
            ['memberId' => 2, 'writtenOffTotal' => 1000, 'writtenOffAt' => new \DateTimeImmutable('2024-02-01')],
            ['memberId' => 3, 'writtenOffTotal' => 1000, 'writtenOffAt' => new \DateTimeImmutable('2024-03-01')],
            ['memberId' => 4, 'writtenOffTotal' => 1000, 'writtenOffAt' => null],
        ];

        $recent = $this->calculator->getRecent($writeOffs, null, null, 2);

        self::assertCount(2, $recent);
        self::assertSame([3, 2], array_column($recent, 'memberId'));
    }
}
