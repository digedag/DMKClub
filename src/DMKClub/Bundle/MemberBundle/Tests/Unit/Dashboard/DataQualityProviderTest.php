<?php

namespace DMKClub\Bundle\MemberBundle\Tests\Unit\Dashboard;

use Doctrine\Persistence\ManagerRegistry;
use DMKClub\Bundle\MemberBundle\Dashboard\DataQualityProvider;
use PHPUnit\Framework\TestCase;

class DataQualityProviderTest extends TestCase
{
    public function testUnknownCheckReturnsEmptyListWithoutDatabaseAccess(): void
    {
        $registry = $this->createMock(ManagerRegistry::class);
        $registry->expects(self::never())->method('getRepository');

        $provider = new DataQualityProvider($registry);

        self::assertSame([], $provider->getMembers('unknown'));
    }
}
