<?php

namespace DMKClub\Bundle\MemberBundle\Controller\Dashboard;

use Sensio\Bundle\FrameworkExtraBundle\Configuration\Template;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;

use Oro\Bundle\DashboardBundle\Model\WidgetConfigs;
use Oro\Bundle\SecurityBundle\Attribute\AclAncestor;

use DMKClub\Bundle\MemberBundle\Dashboard\DataQualityChecks;
use DMKClub\Bundle\MemberBundle\Dashboard\DataQualityProvider;

class DataQualityController extends AbstractController
{
    /**
     * {@inheritdoc}
     */
    public static function getSubscribedServices(): array
    {
        return array_merge(parent::getSubscribedServices(), [
            WidgetConfigs::class,
            DataQualityProvider::class,
        ]);
    }

    #[Route('/dmkclub_member_dashboard_data_quality/{widget}', name: 'dmkclub_member_dashboard_data_quality', requirements: ['widget' => '[\w-]+'])]
    #[Template('@DMKClubMember/Dashboard/dataQuality.html.twig')]
    #[AclAncestor('dmkclub_member_view')]
    public function widgetAction($widget)
    {
        /** @var DataQualityProvider $provider */
        $provider = $this->container->get(DataQualityProvider::class);

        $widgetAttr = $this->container->get(WidgetConfigs::class)->getWidgetAttributesForTwig($widget);
        $widgetAttr['counts'] = $provider->getCounts();
        $widgetAttr['checks'] = DataQualityChecks::all();

        return $widgetAttr;
    }

    #[Route('/member/data-quality/{check}', name: 'dmkclub_member_data_quality_list', requirements: ['check' => '[\w-]+'])]
    #[Template('@DMKClubMember/Dashboard/dataQualityList.html.twig')]
    #[AclAncestor('dmkclub_member_view')]
    public function listAction(string $check)
    {
        $checks = DataQualityChecks::all();
        if (!isset($checks[$check])) {
            throw $this->createNotFoundException(sprintf('Unknown data quality check "%s"', $check));
        }

        /** @var DataQualityProvider $provider */
        $provider = $this->container->get(DataQualityProvider::class);

        return [
            'check' => $check,
            'labelKey' => $checks[$check],
            'members' => $provider->getMembers($check, 200),
        ];
    }
}
