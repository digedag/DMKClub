<?php

namespace DMKClub\Bundle\MemberBundle\Tests\Unit\Dashboard;

use DMKClub\Bundle\MemberBundle\Dashboard\UpcomingBirthdayCalculator;
use PHPUnit\Framework\TestCase;

class UpcomingBirthdayCalculatorTest extends TestCase
{
    private UpcomingBirthdayCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new UpcomingBirthdayCalculator();
    }

    public function testFindsBirthdaysWithinConfiguredPeriodAndCalculatesAge(): void
    {
        $today = new \DateTimeImmutable('2026-11-29 15:30:00');

        $result = $this->calculator->getUpcomingBirthdays([
            ['id' => 1, 'firstName' => 'Max', 'lastName' => 'Mustermann', 'birthday' => new \DateTimeImmutable('1990-12-01')],
            ['id' => 2, 'firstName' => 'Erika', 'lastName' => 'Musterfrau', 'birthday' => new \DateTimeImmutable('1985-11-29')],
            ['id' => 3, 'firstName' => 'Später', 'lastName' => 'Geburtstag', 'birthday' => new \DateTimeImmutable('1995-01-15')],
        ], $today, 30);

        self::assertCount(2, $result);
        self::assertSame(2, $result[0]['id']);
        self::assertSame(0, $result[0]['daysLeft']);
        self::assertSame(1, $result[1]['id']);
        self::assertSame('2026-12-01', $result[1]['nextBirthday']->format('Y-m-d'));
        self::assertSame(36, $result[1]['age']);
        self::assertSame(2, $result[1]['daysLeft']);
    }

    public function testWrapsAroundIntoNextYear(): void
    {
        $today = new \DateTimeImmutable('2026-12-20');

        $result = $this->calculator->getUpcomingBirthdays([
            ['id' => 1, 'firstName' => 'Alt', 'lastName' => 'Geburtstag', 'birthday' => new \DateTimeImmutable('1990-01-05')],
        ], $today, 30);

        self::assertCount(1, $result);
        self::assertSame('2027-01-05', $result[0]['nextBirthday']->format('Y-m-d'));
        self::assertSame(37, $result[0]['age']);
        self::assertSame(16, $result[0]['daysLeft']);
    }

    public function testFebruary29IsCelebratedOnFebruary28InNonLeapYears(): void
    {
        $today = new \DateTimeImmutable('2026-02-01');

        $result = $this->calculator->getUpcomingBirthdays([
            ['id' => 1, 'firstName' => 'Schalt', 'lastName' => 'Tag', 'birthday' => new \DateTimeImmutable('1988-02-29')],
        ], $today, 30);

        self::assertCount(1, $result);
        self::assertSame('2026-02-28', $result[0]['nextBirthday']->format('Y-m-d'));
        self::assertSame(38, $result[0]['age']);
    }

    public function testSortsByDateAndThenByName(): void
    {
        $today = new \DateTimeImmutable('2026-06-01');

        $result = $this->calculator->getUpcomingBirthdays([
            ['id' => 1, 'firstName' => 'Zoe', 'lastName' => 'Zeta', 'birthday' => new \DateTimeImmutable('1990-06-10')],
            ['id' => 2, 'firstName' => 'Anna', 'lastName' => 'Alpha', 'birthday' => new \DateTimeImmutable('1990-06-10')],
            ['id' => 3, 'firstName' => 'Bert', 'lastName' => 'Beta', 'birthday' => new \DateTimeImmutable('1990-06-05')],
        ], $today, 30);

        self::assertSame([3, 2, 1], array_column($result, 'id'));
    }

    public function testIncludesBoundariesAndSkipsMissingBirthdays(): void
    {
        $today = new \DateTimeImmutable('2026-06-01');

        $result = $this->calculator->getUpcomingBirthdays([
            ['id' => 1, 'firstName' => 'Heute', 'lastName' => 'Geburtstag', 'birthday' => new \DateTimeImmutable('1990-06-01')],
            ['id' => 2, 'firstName' => 'Letzter', 'lastName' => 'Tag', 'birthday' => new \DateTimeImmutable('1990-07-01')],
            ['id' => 3, 'firstName' => 'Zu', 'lastName' => 'Spät', 'birthday' => new \DateTimeImmutable('1990-07-02')],
            ['id' => 4, 'firstName' => 'Ohne', 'lastName' => 'Datum', 'birthday' => null],
        ], $today, 30);

        self::assertSame([1, 2], array_column($result, 'id'));
    }
}
