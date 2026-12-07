<?php

namespace DMKClub\Bundle\MemberBundle\Tests\Unit\EventListener\DataGrid;

use Doctrine\Persistence\ManagerRegistry;
use Oro\Bundle\DataGridBundle\Datagrid\Common\DatagridConfiguration;
use Oro\Bundle\DataGridBundle\Datagrid\DatagridInterface;
use Oro\Bundle\DataGridBundle\Event\BuildBefore;
use Oro\Bundle\EmailBundle\Entity\EmailTemplate;
use Oro\Bundle\EmailBundle\Provider\EmailTemplateOrganizationProvider;
use Oro\Bundle\OrganizationBundle\Entity\Organization;
use PHPUnit\Framework\TestCase;

use DMKClub\Bundle\MemberBundle\EventListener\DataGrid\FeeMailTemplateGridListener;

class FeeMailTemplateGridListenerTest extends TestCase
{
    public function testAddsTemplateChoicesToFeeGrid(): void
    {
        $organization = $this->createMock(Organization::class);
        $template = $this->createMock(EmailTemplate::class);
        $template->method('getId')->willReturn(15);
        $template->method('getName')->willReturn('Rechnung');

        $organizationProvider = $this->createMock(EmailTemplateOrganizationProvider::class);
        $organizationProvider->method('getOrganization')->willReturn($organization);

        $listener = new class(
            $this->createMock(ManagerRegistry::class),
            $organizationProvider,
            [$template]
        ) extends FeeMailTemplateGridListener {
            private array $templates;

            public function __construct(
                ManagerRegistry $doctrine,
                EmailTemplateOrganizationProvider $organizationProvider,
                array $templates
            ) {
                parent::__construct($doctrine, $organizationProvider);
                $this->templates = $templates;
            }

            protected function getTemplates(Organization $organization): array
            {
                return $this->templates;
            }
        };

        $config = DatagridConfiguration::create([
            'mass_actions' => [
                'dmksendmemberfee' => [
                    'type' => 'dmksendmemberfee',
                ],
            ],
        ]);

        $listener->onBuildBefore($this->createEvent('dmkclub-memberfees-grid-base', $config));

        self::assertSame(
            [['id' => 15, 'name' => 'Rechnung']],
            $config->offsetGetByPath('[mass_actions][dmksendmemberfee][template_choices]')
        );
    }

    public function testIgnoresNonFeeGrids(): void
    {
        $registry = $this->createMock(ManagerRegistry::class);
        $registry->expects(self::never())->method('getRepository');

        $listener = new FeeMailTemplateGridListener(
            $registry,
            $this->createMock(EmailTemplateOrganizationProvider::class)
        );

        $config = DatagridConfiguration::create([
            'mass_actions' => [
                'dmksendmemberfee' => [],
            ],
        ]);

        $listener->onBuildBefore($this->createEvent('some-other-grid', $config));

        self::assertNull($config->offsetGetByPath('[mass_actions][dmksendmemberfee][template_choices]'));
    }

    public function testIgnoresGridsWithoutFeeMassAction(): void
    {
        $registry = $this->createMock(ManagerRegistry::class);
        $registry->expects(self::never())->method('getRepository');

        $listener = new FeeMailTemplateGridListener(
            $registry,
            $this->createMock(EmailTemplateOrganizationProvider::class)
        );

        $config = DatagridConfiguration::create([]);

        $listener->onBuildBefore($this->createEvent('dmkclub-memberfees-grid-base', $config));

        self::assertNull($config->offsetGetByPath('[mass_actions][dmksendmemberfee][template_choices]'));
    }

    private function createEvent(string $gridName, DatagridConfiguration $config): BuildBefore
    {
        $datagrid = $this->createMock(DatagridInterface::class);
        $datagrid->method('getName')->willReturn($gridName);

        return new BuildBefore($datagrid, $config);
    }
}
