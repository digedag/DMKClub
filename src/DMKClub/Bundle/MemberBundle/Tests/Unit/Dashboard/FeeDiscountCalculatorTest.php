<?php

namespace DMKClub\Bundle\MemberBundle\Tests\Unit\Dashboard;

use DMKClub\Bundle\MemberBundle\Dashboard\Calculator\FeeDiscountCalculator;
use PHPUnit\Framework\TestCase;

class FeeDiscountCalculatorTest extends TestCase
{
    private FeeDiscountCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new FeeDiscountCalculator();
    }

    public function testActiveDiscountsUseInclusivePeriodBounds(): void
    {
        $today = new \DateTimeImmutable('2024-06-15');
        $discounts = [
            ['memberId' => 1, 'memberName' => 'A', 'startDate' => new \DateTimeImmutable('2020-01-01'), 'endDate' => null],
            ['memberId' => 2, 'memberName' => 'B', 'startDate' => new \DateTimeImmutable('2024-06-15'), 'endDate' => new \DateTimeImmutable('2024-06-15')],
            ['memberId' => 3, 'memberName' => 'C', 'startDate' => new \DateTimeImmutable('2024-06-16'), 'endDate' => null],
            ['memberId' => 4, 'memberName' => 'D', 'startDate' => new \DateTimeImmutable('2020-01-01'), 'endDate' => new \DateTimeImmutable('2024-06-14')],
        ];

        $active = $this->calculator->getActiveDiscounts($discounts, $today);

        self::assertSame([2, 1], array_column($active, 'memberId'));
    }

    public function testExpiringDiscountsAreWithinTheConfiguredPeriod(): void
    {
        $today = new \DateTimeImmutable('2024-06-15');
        $discounts = [
            ['memberId' => 1, 'memberName' => 'A', 'startDate' => new \DateTimeImmutable('2024-01-01'), 'endDate' => new \DateTimeImmutable('2024-06-20')],
            ['memberId' => 2, 'memberName' => 'B', 'startDate' => new \DateTimeImmutable('2024-01-01'), 'endDate' => new \DateTimeImmutable('2024-08-15')],
            ['memberId' => 3, 'memberName' => 'C', 'startDate' => new \DateTimeImmutable('2024-01-01'), 'endDate' => null],
            ['memberId' => 4, 'memberName' => 'D', 'startDate' => new \DateTimeImmutable('2024-01-01'), 'endDate' => new \DateTimeImmutable('2024-06-01')],
        ];

        $expiring = $this->calculator->getExpiringDiscounts($discounts, $today, 60);

        self::assertSame([1], array_column($expiring, 'memberId'));
        self::assertSame(5, $expiring[0]['daysLeft']);
    }

    public function testExpiringDiscountsIncludeTheLastDayOfThePeriod(): void
    {
        $today = new \DateTimeImmutable('2024-06-15');
        $discounts = [
            ['memberId' => 1, 'memberName' => 'A', 'startDate' => new \DateTimeImmutable('2024-01-01'), 'endDate' => new \DateTimeImmutable('2024-08-14')],
        ];

        $expiring = $this->calculator->getExpiringDiscounts($discounts, $today, 60);

        self::assertCount(1, $expiring);
        self::assertSame(60, $expiring[0]['daysLeft']);
    }

    public function testExpiringDiscountsAreSortedByEndDate(): void
    {
        $today = new \DateTimeImmutable('2024-06-15');
        $discounts = [
            ['memberId' => 1, 'memberName' => 'Spät', 'startDate' => new \DateTimeImmutable('2024-01-01'), 'endDate' => new \DateTimeImmutable('2024-07-15')],
            ['memberId' => 2, 'memberName' => 'Früh', 'startDate' => new \DateTimeImmutable('2024-01-01'), 'endDate' => new \DateTimeImmutable('2024-06-20')],
        ];

        $expiring = $this->calculator->getExpiringDiscounts($discounts, $today, 60);

        self::assertSame([2, 1], array_column($expiring, 'memberId'));
    }

    public function testSummaryCountsDistinctMembersAndPeriods(): void
    {
        $today = new \DateTimeImmutable('2024-06-15');
        $discounts = [
            ['memberId' => 1, 'memberName' => 'A', 'startDate' => new \DateTimeImmutable('2024-01-01'), 'endDate' => new \DateTimeImmutable('2024-06-20')],
            ['memberId' => 1, 'memberName' => 'A', 'startDate' => new \DateTimeImmutable('2024-01-01'), 'endDate' => new \DateTimeImmutable('2024-12-31')],
            ['memberId' => 2, 'memberName' => 'B', 'startDate' => new \DateTimeImmutable('2024-01-01'), 'endDate' => null],
        ];

        self::assertSame(
            ['activeMembers' => 2, 'activePeriods' => 3, 'expiring' => 1, 'unlimitedMembers' => 1],
            $this->calculator->getSummary($discounts, $today, 30)
        );
    }

    public function testUnlimitedDiscountsAreCountedPerMember(): void
    {
        $today = new \DateTimeImmutable('2024-06-15');
        $discounts = [
            ['memberId' => 1, 'memberName' => 'A', 'startDate' => new \DateTimeImmutable('2024-01-01'), 'endDate' => null],
            ['memberId' => 1, 'memberName' => 'A', 'startDate' => new \DateTimeImmutable('2024-02-01'), 'endDate' => null],
            ['memberId' => 2, 'memberName' => 'B', 'startDate' => new \DateTimeImmutable('2024-01-01'), 'endDate' => null],
            ['memberId' => 3, 'memberName' => 'C', 'startDate' => new \DateTimeImmutable('2024-01-01'), 'endDate' => new \DateTimeImmutable('2024-12-31')],
            ['memberId' => 4, 'memberName' => 'D', 'startDate' => new \DateTimeImmutable('2024-01-01'), 'endDate' => new \DateTimeImmutable('2024-06-30')],
        ];

        $summary = $this->calculator->getSummary($discounts, $today, 30);

        self::assertSame(2, $summary['unlimitedMembers']);
        self::assertSame(1, $summary['expiring']);
    }

    public function testNameFallbackAndReasonIsTrimmed(): void
    {
        $today = new \DateTimeImmutable('2024-06-15');
        $discounts = [
            [
                'memberId' => 1,
                'memberName' => '',
                'firstName' => 'Erika',
                'lastName' => 'Musterfrau',
                'startDate' => new \DateTimeImmutable('2024-01-01'),
                'endDate' => null,
                'reason' => '  Studentin  ',
            ],
        ];

        $active = $this->calculator->getActiveDiscounts($discounts, $today);

        self::assertSame('Erika Musterfrau', $active[0]['memberName']);
        self::assertSame('Studentin', $active[0]['reason']);
    }
}
