<?php

namespace DMKClub\Bundle\MemberBundle\Tests\Unit\Dashboard;

use DMKClub\Bundle\MemberBundle\Dashboard\Calculator\OutstandingFeeCalculator;
use PHPUnit\Framework\TestCase;

class OutstandingFeeCalculatorTest extends TestCase
{
    private OutstandingFeeCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new OutstandingFeeCalculator();
    }

    public function testSummaryIgnoresPaidAndOverpaidFees(): void
    {
        $fees = [
            ['memberId' => 1, 'priceTotal' => 1000, 'payedTotal' => 400],
            ['memberId' => 1, 'priceTotal' => 500, 'payedTotal' => 500],
            ['memberId' => 2, 'priceTotal' => 300, 'payedTotal' => 800],
            ['memberId' => 3, 'priceTotal' => 200, 'payedTotal' => 0, 'writtenOffTotal' => 0],
            ['memberId' => 4, 'priceTotal' => 1000, 'payedTotal' => 200, 'writtenOffTotal' => 800],
            ['memberId' => 5, 'priceTotal' => 500, 'payedTotal' => 100, 'writtenOffTotal' => 100],
        ];

        self::assertSame(
            ['totalOpen' => 1100, 'count' => 3, 'members' => 3],
            $this->calculator->getSummary($fees)
        );
    }

    public function testAgingBucketsUseDueDateOrFallBackToBillDate(): void
    {
        $today = new \DateTimeImmutable('2024-06-15');
        $fees = [
            ['priceTotal' => 100, 'payedTotal' => 0, 'dueDate' => new \DateTimeImmutable('2024-06-20')],
            ['priceTotal' => 200, 'payedTotal' => 0, 'dueDate' => new \DateTimeImmutable('2024-06-15')],
            ['priceTotal' => 300, 'payedTotal' => 0, 'dueDate' => new \DateTimeImmutable('2024-06-10')],
            ['priceTotal' => 400, 'payedTotal' => 0, 'writtenOffTotal' => 100, 'dueDate' => new \DateTimeImmutable('2024-05-01')],
            ['priceTotal' => 500, 'payedTotal' => 0, 'dueDate' => new \DateTimeImmutable('2024-04-10')],
            ['priceTotal' => 600, 'payedTotal' => 0, 'dueDate' => new \DateTimeImmutable('2024-01-01')],
            ['priceTotal' => 700, 'payedTotal' => 0, 'dueDate' => null, 'billDate' => new \DateTimeImmutable('2024-06-01')],
            ['priceTotal' => 800, 'payedTotal' => 0, 'dueDate' => null, 'billDate' => null],
        ];

        self::assertSame([
            OutstandingFeeCalculator::BUCKET_NOT_DUE => 300,
            OutstandingFeeCalculator::BUCKET_DAYS_1_30 => 1000,
            OutstandingFeeCalculator::BUCKET_DAYS_31_60 => 300,
            OutstandingFeeCalculator::BUCKET_DAYS_61_90 => 500,
            OutstandingFeeCalculator::BUCKET_OVER_90 => 600,
            OutstandingFeeCalculator::BUCKET_NO_DUE_DATE => 800,
        ], $this->calculator->getAgingBuckets($fees, $today));
    }

    public function testOldestOpenSortsByReferenceDateAndUsesContactNameAsFallback(): void
    {
        $today = new \DateTimeImmutable('2024-06-15');
        $fees = [
            [
                'memberId' => 1,
                'memberName' => 'Mitglied Eins',
                'priceTotal' => 100,
                'payedTotal' => 0,
                'dueDate' => new \DateTimeImmutable('2024-06-10'),
            ],
            [
                'memberId' => 2,
                'memberName' => '',
                'firstName' => 'Erika',
                'lastName' => 'Musterfrau',
                'priceTotal' => 200,
                'payedTotal' => 0,
                'dueDate' => new \DateTimeImmutable('2024-04-10'),
            ],
            [
                'memberId' => 3,
                'memberName' => 'Mitglied Drei',
                'priceTotal' => 300,
                'payedTotal' => 0,
                'dueDate' => null,
                'billDate' => new \DateTimeImmutable('2024-05-01'),
            ],
            [
                'memberId' => 4,
                'memberName' => 'Mitglied Vier',
                'priceTotal' => 400,
                'payedTotal' => 0,
                'dueDate' => null,
                'billDate' => null,
            ],
        ];

        $result = $this->calculator->getOldestOpen($fees, $today, 4);

        self::assertSame([2, 3, 1, 4], array_column($result, 'memberId'));
        self::assertSame('Erika Musterfrau', $result[0]['memberName']);
        self::assertSame(66, $result[0]['daysOverdue']);
        self::assertSame(45, $result[1]['daysOverdue']);
        self::assertSame(5, $result[2]['daysOverdue']);
        self::assertNull($result[3]['daysOverdue']);
    }

    public function testOldestOpenRespectsTheLimit(): void
    {
        $today = new \DateTimeImmutable('2024-06-15');
        $fees = [];
        for ($i = 1; $i <= 5; $i++) {
            $fees[] = [
                'memberId' => $i,
                'priceTotal' => 100,
                'payedTotal' => 0,
                'dueDate' => new \DateTimeImmutable(sprintf('2024-06-%02d', $i)),
            ];
        }

        self::assertCount(3, $this->calculator->getOldestOpen($fees, $today, 3));
    }
}
