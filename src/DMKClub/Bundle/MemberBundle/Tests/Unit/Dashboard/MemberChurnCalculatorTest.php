<?php

namespace DMKClub\Bundle\MemberBundle\Tests\Unit\Dashboard;

use DMKClub\Bundle\MemberBundle\Dashboard\Calculator\MemberChurnCalculator;
use PHPUnit\Framework\TestCase;

class MemberChurnCalculatorTest extends TestCase
{
    private MemberChurnCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new MemberChurnCalculator();
    }

    public function testExitsPerYearUsesTheEndDateYear(): void
    {
        $members = [
            ['startDate' => new \DateTimeImmutable('2020-01-01'), 'endDate' => new \DateTimeImmutable('2023-12-31')],
            ['startDate' => new \DateTimeImmutable('2020-01-01'), 'endDate' => new \DateTimeImmutable('2024-01-01')],
            ['startDate' => new \DateTimeImmutable('2020-01-01'), 'endDate' => new \DateTimeImmutable('2024-12-31')],
            ['startDate' => new \DateTimeImmutable('2020-01-01'), 'endDate' => null],
        ];

        $result = $this->calculator->getExitsPerYear($members, 2023, 2024);

        self::assertSame([
            ['label' => '2023', 'value' => 1],
            ['label' => '2024', 'value' => 2],
        ], $result);
    }

    public function testChurnRateUsesStockAtTheBeginningOfTheYear(): void
    {
        $today = new \DateTimeImmutable('2024-06-15');
        $members = [
            ['startDate' => new \DateTimeImmutable('2020-01-01'), 'endDate' => null],
            ['startDate' => new \DateTimeImmutable('2020-01-01'), 'endDate' => new \DateTimeImmutable('2024-05-01')],
            ['startDate' => new \DateTimeImmutable('2024-03-01'), 'endDate' => null],
        ];

        $rates = $this->calculator->getChurnRates($members, 2024, 2024, $today);

        self::assertCount(1, $rates);
        self::assertSame(2024, $rates[0]['year']);
        self::assertSame(1, $rates[0]['exits']);
        self::assertSame(2, $rates[0]['stock']);
        self::assertSame(50.0, $rates[0]['rate']);
        self::assertTrue($rates[0]['provisional']);
    }

    public function testChurnRateIsNullWhenStockWasEmpty(): void
    {
        $today = new \DateTimeImmutable('2024-06-15');
        $members = [
            ['startDate' => new \DateTimeImmutable('2024-03-01'), 'endDate' => null],
        ];

        $rates = $this->calculator->getChurnRates($members, 2024, 2024, $today);

        self::assertSame(0, $rates[0]['stock']);
        self::assertNull($rates[0]['rate']);
    }

    public function testPastYearsAreNotProvisional(): void
    {
        $today = new \DateTimeImmutable('2024-06-15');
        $members = [
            ['startDate' => new \DateTimeImmutable('2020-01-01'), 'endDate' => new \DateTimeImmutable('2023-05-01')],
        ];

        $rates = $this->calculator->getChurnRates($members, 2023, 2023, $today);

        self::assertFalse($rates[0]['provisional']);
        self::assertSame(1, $rates[0]['exits']);
        self::assertSame(100.0, $rates[0]['rate']);
    }
}
