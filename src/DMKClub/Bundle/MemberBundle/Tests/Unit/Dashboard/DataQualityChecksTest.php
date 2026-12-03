<?php

namespace DMKClub\Bundle\MemberBundle\Tests\Unit\Dashboard;

use DMKClub\Bundle\MemberBundle\Dashboard\DataQualityChecks;
use PHPUnit\Framework\TestCase;

class DataQualityChecksTest extends TestCase
{
    public function testAllReturnsStableOrderAndTranslationKeys(): void
    {
        $checks = DataQualityChecks::all();

        self::assertSame([
            'birthday',
            'email',
            'address',
            'privacy',
            'bank_account',
        ], array_keys($checks));
        self::assertSame(
            'dmkclub.member.dashboard.data_quality.check.birthday',
            $checks[DataQualityChecks::BIRTHDAY]
        );
    }

    public function testIsValidAcceptsOnlyKnownChecks(): void
    {
        foreach (array_keys(DataQualityChecks::all()) as $check) {
            self::assertTrue(DataQualityChecks::isValid($check));
        }

        self::assertFalse(DataQualityChecks::isValid('unknown'));
    }
}
