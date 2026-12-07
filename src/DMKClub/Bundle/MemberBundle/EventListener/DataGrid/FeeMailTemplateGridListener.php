<?php

namespace DMKClub\Bundle\MemberBundle\EventListener\DataGrid;

use Doctrine\Persistence\ManagerRegistry;
use Oro\Bundle\DataGridBundle\Event\BuildBefore;
use Oro\Bundle\EmailBundle\Entity\EmailTemplate;
use Oro\Bundle\EmailBundle\Provider\EmailTemplateOrganizationProvider;
use Oro\Bundle\OrganizationBundle\Entity\Organization;

use DMKClub\Bundle\MemberBundle\Entity\MemberFee;

/**
 * Provides the available email templates for the fee mailing mass action.
 */
class FeeMailTemplateGridListener
{
    private const MASS_ACTION_NAME = 'dmksendmemberfee';
    private const GRID_PREFIX = 'dmkclub-memberfees-grid-';

    /** @var ManagerRegistry */
    private $doctrine;

    /** @var EmailTemplateOrganizationProvider */
    private $organizationProvider;

    public function __construct(
        ManagerRegistry $doctrine,
        EmailTemplateOrganizationProvider $organizationProvider
    ) {
        $this->doctrine = $doctrine;
        $this->organizationProvider = $organizationProvider;
    }

    public function onBuildBefore(BuildBefore $event): void
    {
        $gridName = $event->getDatagrid()->getName();
        if (!str_starts_with($gridName, self::GRID_PREFIX)) {
            return;
        }

        $config = $event->getConfig();
        $massActions = $config->offsetGetOr('mass_actions', []);
        if (!isset($massActions[self::MASS_ACTION_NAME])) {
            return;
        }

        $organization = $this->organizationProvider->getOrganization();
        if (!$organization) {
            return;
        }

        $templates = $this->getTemplates($organization);

        $choices = [];
        foreach ($templates as $template) {
            $choices[] = [
                'id' => $template->getId(),
                'name' => $template->getName(),
            ];
        }

        $massActions[self::MASS_ACTION_NAME]['template_choices'] = $choices;
        $config->offsetSet('mass_actions', $massActions);
    }

    /**
     * The mass action itself is protected by the member fee grid ACL. The
     * email template ACL is not applied here because users who are allowed to
     * send fees must be able to select every visible fee template.
     *
     * @return EmailTemplate[]
     */
    protected function getTemplates(Organization $organization): array
    {
        return $this->doctrine
            ->getRepository(EmailTemplate::class)
            ->getEntityTemplatesQueryBuilder(MemberFee::class, $organization)
            ->getQuery()
            ->getResult();
    }
}
