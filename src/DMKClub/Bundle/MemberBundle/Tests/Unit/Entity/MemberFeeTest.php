<?php

namespace DMKClub\Bundle\MemberBundle\Tests\Unit\Entity;

use DMKClub\Bundle\MemberBundle\Entity\MemberFee;
use PHPUnit\Framework\TestCase;

class MemberFeeTest extends TestCase
{
    public function testWriteOffReducesOpenAmountAndCapsAtOpenTotal(): void
    {
        $fee = new MemberFee();
        $fee->setPriceTotal(1000);
        $fee->setPayedTotal(300);

        self::assertSame(700, $fee->getOpenTotal());

        $date = new \DateTimeImmutable('2026-01-01');
        $fee->writeOff(200, $date, 'Test');

        self::assertSame(200, $fee->getWrittenOffTotal());
        self::assertSame(500, $fee->getOpenTotal());
        self::assertSame('Test', $fee->getWrittenOffReason());
        self::assertSame($date, $fee->getWrittenOffAt());

        $fee->writeOff(1000, $date);

        self::assertSame(700, $fee->getWrittenOffTotal());
        self::assertSame(0, $fee->getOpenTotal());

        $fee->writeOff(100, $date);

        self::assertSame(700, $fee->getWrittenOffTotal());
        self::assertSame(0, $fee->getOpenTotal());
    }

    public function testWriteOffDoesNothingForFullyPaidFee(): void
    {
        $fee = new MemberFee();
        $fee->setPriceTotal(1000);
        $fee->setPayedTotal(1000);

        $fee->writeOff(100, new \DateTimeImmutable('2026-01-01'));

        self::assertSame(0, $fee->getWrittenOffTotal());
        self::assertSame(0, $fee->getOpenTotal());
    }
}
