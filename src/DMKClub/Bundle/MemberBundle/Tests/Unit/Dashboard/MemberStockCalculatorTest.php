<?php

namespace DMKClub\Bundle\MemberBundle\Tests\Unit\Dashboard;

use DMKClub\Bundle\MemberBundle\Dashboard\Calculator\MemberStockCalculator;
use PHPUnit\Framework\TestCase;

class MemberStockCalculatorTest extends TestCase
{
    private MemberStockCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new MemberStockCalculator();
    }

    public function testMonthlyStockCountsEntryAndExitInclusive(): void
    {
        $members = [
            ['startDate' => new \DateTimeImmutable('2023-06-15'), 'endDate' => null],
            ['startDate' => new \DateTimeImmutable('2024-02-01'), 'endDate' => new \DateTimeImmutable('2024-03-31')],
            ['startDate' => null, 'endDate' => null],
        ];

        $result = $this->calculator->getMonthlyStock(
            $members,
            new \DateTimeImmutable('2024-01-01'),
            new \DateTimeImmutable('2024-03-01')
        );

        self::assertSame([
            ['label' => '2024-01-01', 'value' => 2],
            ['label' => '2024-02-01', 'value' => 3],
            ['label' => '2024-03-01', 'value' => 3],
        ], $result);
    }

    public function testMembersOutsideThePeriodAreNotCounted(): void
    {
        $members = [
            ['startDate' => new \DateTimeImmutable('2019-01-01'), 'endDate' => new \DateTimeImmutable('2023-12-31')],
            ['startDate' => new \DateTimeImmutable('2024-05-01'), 'endDate' => null],
        ];

        $result = $this->calculator->getMonthlyStock(
            $members,
            new \DateTimeImmutable('2024-01-01'),
            new \DateTimeImmutable('2024-03-01')
        );

        self::assertSame([0, 0, 0], array_column($result, 'value'));
    }

    public function testCurrentTotalTreatsEndDateAsInclusive(): void
    {
        $today = new \DateTimeImmutable('2024-06-15');
        $members = [
            ['startDate' => new \DateTimeImmutable('2020-01-01'), 'endDate' => new \DateTimeImmutable('2024-06-15')],
            ['startDate' => new \DateTimeImmutable('2020-01-01'), 'endDate' => new \DateTimeImmutable('2024-06-14')],
        ];

        self::assertSame(1, $this->calculator->getCurrentTotal($members, $today));
    }

    public function testGrowthComparesCurrentStockWithStockOneYearAgo(): void
    {
        $today = new \DateTimeImmutable('2024-06-15');
        $members = [
            ['startDate' => new \DateTimeImmutable('2020-01-01'), 'endDate' => null],
            ['startDate' => new \DateTimeImmutable('2023-12-01'), 'endDate' => null],
            ['startDate' => new \DateTimeImmutable('2024-06-01'), 'endDate' => new \DateTimeImmutable('2024-06-15')],
        ];

        $growth = $this->calculator->getGrowthLast12Months($members, $today);

        self::assertSame(2, $growth['absolute']);
        self::assertSame(200.0, $growth['percent']);
    }

    public function testGrowthPercentIsNullWhenThereWasNoStockOneYearAgo(): void
    {
        $today = new \DateTimeImmutable('2024-06-15');
        $members = [
            ['startDate' => new \DateTimeImmutable('2024-06-01'), 'endDate' => null],
        ];

        $growth = $this->calculator->getGrowthLast12Months($members, $today);

        self::assertSame(1, $growth['absolute']);
        self::assertNull($growth['percent']);
    }

    public function testReturnsEmptySeriesWhenPeriodIsInvalid(): void
    {
        self::assertSame([], $this->calculator->getMonthlyStock(
            [],
            new \DateTimeImmutable('2024-06-01'),
            new \DateTimeImmutable('2024-01-01')
        ));
    }
}
