<?php

namespace DMKClub\Bundle\MemberBundle\Tests\Unit\Dashboard;

use DMKClub\Bundle\MemberBundle\Dashboard\Calculator\MemberDevelopmentCalculator;
use PHPUnit\Framework\TestCase;

class MemberDevelopmentCalculatorTest extends TestCase
{
    private MemberDevelopmentCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new MemberDevelopmentCalculator();
    }

    public function testYearStatisticsCountsEntriesExitsNetAndStock(): void
    {
        $today = new \DateTimeImmutable('2024-06-15');
        $members = [
            ['startDate' => new \DateTimeImmutable('2020-01-01'), 'endDate' => null],
            ['startDate' => new \DateTimeImmutable('2024-03-01'), 'endDate' => null],
            ['startDate' => new \DateTimeImmutable('2020-01-01'), 'endDate' => new \DateTimeImmutable('2024-05-01')],
        ];

        $statistics = $this->calculator->getYearStatistics($members, 2024, 2024, $today);

        self::assertCount(1, $statistics);
        self::assertSame(2024, $statistics[0]['year']);
        self::assertSame(1, $statistics[0]['entries']);
        self::assertSame(1, $statistics[0]['exits']);
        self::assertSame(0, $statistics[0]['net']);
        self::assertSame(2, $statistics[0]['stock']);
        self::assertSame(50.0, $statistics[0]['entriesRate']);
        self::assertSame(50.0, $statistics[0]['exitsRate']);
        self::assertTrue($statistics[0]['provisional']);
    }

    public function testNetCanBeNegative(): void
    {
        $today = new \DateTimeImmutable('2024-06-15');
        $members = [
            ['startDate' => new \DateTimeImmutable('2020-01-01'), 'endDate' => new \DateTimeImmutable('2024-04-01')],
        ];

        $statistics = $this->calculator->getYearStatistics($members, 2024, 2024, $today);

        self::assertSame(0, $statistics[0]['entries']);
        self::assertSame(1, $statistics[0]['exits']);
        self::assertSame(-1, $statistics[0]['net']);
        self::assertSame(100.0, $statistics[0]['exitsRate']);
    }

    public function testPastYearIsNotProvisionalAndRatesAreNullWithoutStock(): void
    {
        $today = new \DateTimeImmutable('2024-06-15');
        $members = [
            ['startDate' => new \DateTimeImmutable('2023-05-01'), 'endDate' => null],
        ];

        $statistics = $this->calculator->getYearStatistics($members, 2023, 2023, $today);

        self::assertSame(1, $statistics[0]['entries']);
        self::assertSame(0, $statistics[0]['exits']);
        self::assertSame(1, $statistics[0]['net']);
        self::assertSame(0, $statistics[0]['stock']);
        self::assertNull($statistics[0]['entriesRate']);
        self::assertNull($statistics[0]['exitsRate']);
        self::assertFalse($statistics[0]['provisional']);
    }
}
