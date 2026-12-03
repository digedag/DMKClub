<?php
namespace DMKClub\Bundle\MemberBundle\Controller\Dashboard;

use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Translation\TranslatorInterface;

use Symfony\Component\Routing\Attribute\Route;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Template;

use DMKClub\Bundle\MemberBundle\Dashboard\MemberChurnProvider;
use DMKClub\Bundle\MemberBundle\Dashboard\MemberGrowthProvider;
use DMKClub\Bundle\MemberBundle\Dashboard\MemberStockProvider;
use DMKClub\Bundle\MemberBundle\Dashboard\OutstandingFeeProvider;
use DMKClub\Bundle\MemberBundle\Dashboard\Calculator\OutstandingFeeCalculator;
use DMKClub\Bundle\MemberBundle\Dashboard\UpcomingBirthdayCalculator;
use DMKClub\Bundle\MemberBundle\Entity\Member;
use DMKClub\Bundle\MemberBundle\Entity\Repository\MemberRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Oro\Bundle\DashboardBundle\Model\WidgetConfigs;
use Oro\Bundle\DashboardBundle\Model\WidgetOptionBag;
use Oro\Bundle\ChartBundle\Model\ChartViewBuilder;

class DashboardController extends AbstractController
{

    /**
     * {@inheritdoc}
     */
    public static function getSubscribedServices(): array
    {
        return array_merge(parent::getSubscribedServices(), [
            'doctrine' => ManagerRegistry::class,
            WidgetConfigs::class,
            TranslatorInterface::class,
            ChartViewBuilder::class,
            UpcomingBirthdayCalculator::class,
            MemberStockProvider::class,
            MemberChurnProvider::class,
            MemberGrowthProvider::class,
            OutstandingFeeProvider::class
        ]);
    }

    /**
     * @param Request $request
     * @param mixed $widget
     * @return array
     */
    #[Route('/dmkclub_member_dashboard_members_in_active_chart/chart/{widget}', name: 'dmkclub_member_dashboard_members_in_active_chart', requirements: ['widget' => '[\w-]+'])]
    #[Template('@DMKClubMember/Dashboard/membersActivePassiveChart.html.twig')]
    public function membersActivePassiveAction(Request $request, $widget)
    {
        /** @var TranslatorInterface $translator */
        $translator = $this->container->get(TranslatorInterface::class);

        $data = $this->getMemberRepository()->getMembersActivePassive();

        $chartData = [
            [
                'label' => $translator->trans('dmkclub.member.dashboard.members_in_active_chart.active') . ': ' . $data['active'],
                'value' => $data['active']
            ],
            [
                'label' => $translator->trans('dmkclub.member.dashboard.members_in_active_chart.passive') . ': ' . $data['passive'],
                'value' => $data['passive']
            ]
        ];

        $widgetAttr = $this->container->get(WidgetConfigs::class)->getWidgetAttributesForTwig($widget);
        $widgetAttr['chartView'] = $this->container->get(ChartViewBuilder::class)
            ->setArrayData($chartData)
            ->setOptions([
            'name' => 'pie_chart',
            'data_schema' => [
                'label' => [
                    'field_name' => 'label'
                ],
                'value' => [
                    'field_name' => 'value'
                ]
            ]
        ])
            ->getView();

        return $widgetAttr;
    }

    /**
     * @param Request $request
     * @param mixed $widget
     * @return array
     */
    #[Route('/dmkclub_member_dashboard_members_gender_chart/chart/{widget}', name: 'dmkclub_member_dashboard_members_gender_chart', requirements: ['widget' => '[\w-]+'])]
    #[Template('@DMKClubMember/Dashboard/membersGenderChart.html.twig')]
    public function membersByGenderAction(Request $request, $widget)
    {
        /** @var TranslatorInterface $translator */
        $translator = $this->container->get(TranslatorInterface::class);

        $chartData = [];
        $data = $this->getMemberRepository()->getMembersGender($this->container->get(WidgetConfigs::class)
            ->getWidgetOptions($request->query->get('_widgetId', null))
            ->get('memberType'));
        foreach ($data as $key => $value) {
            $chartData[] = [
                'label' => $translator->trans('dmkclub.member.dashboard.members_gender_chart.' . $key) . ': ' . $value,
                'value' => $value
            ];
        }

        $widgetAttr = $this->container->get(WidgetConfigs::class)->getWidgetAttributesForTwig($widget);
        $widgetAttr['chartView'] = $this->container->get(ChartViewBuilder::class)
            ->setArrayData($chartData)
            ->setOptions([
            'name' => 'pie_chart',
            'data_schema' => [
                'label' => [
                    'field_name' => 'label'
                ],
                'value' => [
                    'field_name' => 'value'
                ]
            ]
        ])
            ->getView();

        return $widgetAttr;
    }

    #[Route('/dmkclub_member_dashboard_members_new_by_year_chart/chart/{widget}', name: 'dmkclub_member_dashboard_members_new_by_year_chart', requirements: ['widget' => '[\w-]+'])]
    #[Template('@DMKClubMember/Dashboard/membersNewByYearChart.html.twig')]
    public function membersNewByYearAction(Request $request, $widget)
    {
        $today = new \DateTimeImmutable('today');
        $years = $this->getIntOption($this->getWidgetOptions(), 'years', 5, 1, 20);

        $toYear = (int) $today->format('Y');
        $fromYear = $toYear - $years + 1;

        /** @var MemberGrowthProvider $provider */
        $provider = $this->container->get(MemberGrowthProvider::class);

        $widgetAttr = $this->container->get(WidgetConfigs::class)->getWidgetAttributesForTwig($widget);
        $widgetAttr['chartView'] = $this->getChartView(
            $provider->getNewMembersPerYear($fromYear, $toYear),
            'bar_chart',
            [
                'label' => ['type' => 'string'],
                'value' => ['type' => 'integer'],
            ]
        );
        $widgetAttr['acquisitionRates'] = array_reverse(
            $provider->getAcquisitionRates($fromYear, $toYear, $today)
        );

        return $widgetAttr;
    }

    #[Route('/dmkclub_member_dashboard_members_age_chart/chart/{widget}', name: 'dmkclub_member_dashboard_members_age_chart', requirements: ['widget' => '[\w-]+'])]
    #[Template('@DMKClubMember/Dashboard/flowChart.html.twig')]
    public function memberByAge(Request $request, $widget)
    {
        $chartData = $this->getMemberRepository()->getMemberByAge($this->container->get(WidgetConfigs::class)
            ->getWidgetOptions($request->query->get('_widgetId', null))
            ->get('memberType'));

        $widgetAttr = $this->container->get(WidgetConfigs::class)->getWidgetAttributesForTwig($widget);
        $widgetAttr['chartView'] = $this->container->get(ChartViewBuilder::class)
            ->setArrayData($chartData)
            ->setOptions([
            'name' => 'pie_chart',
            'data_schema' => [
                'label' => [
                    'field_name' => 'label'
                ],
                'value' => [
                    'field_name' => 'value'
                ]
            ],
            'settings' => [
                'pie' => [
                    'explode' => 6
                ]
            ]
        ])
            ->getView();

        return $widgetAttr;
    }

    #[Route('/dmkclub_member_dashboard_upcoming_birthdays/{widget}', name: 'dmkclub_member_dashboard_upcoming_birthdays', requirements: ['widget' => '[\w-]+'])]
    #[Template('@DMKClubMember/Dashboard/upcomingBirthdays.html.twig')]
    public function upcomingBirthdaysAction(Request $request, $widget)
    {
        /** @var WidgetConfigs $widgetConfigs */
        $widgetConfigs = $this->container->get(WidgetConfigs::class);
        $widgetId = $request->query->get('_widgetId');
        $options = $widgetConfigs->getWidgetOptions(null !== $widgetId ? (int) $widgetId : null);

        $days = max(1, min(366, (int) ($options->get('days') ?: 30)));
        $memberType = (string) ($options->get('memberType') ?: MemberRepository::MEMBER_TYPE_ALL);

        $people = $this->getMemberRepository()->getMembersWithBirthday($memberType);
        $birthdays = $this->container->get(UpcomingBirthdayCalculator::class)
            ->getUpcomingBirthdays($people, new \DateTimeImmutable('today'), $days);

        $widgetAttr = $widgetConfigs->getWidgetAttributesForTwig($widget);
        $widgetAttr['birthdays'] = $birthdays;

        return $widgetAttr;
    }

    #[Route('/dmkclub_member_dashboard_members_stock_chart/chart/{widget}', name: 'dmkclub_member_dashboard_members_stock_chart', requirements: ['widget' => '[\w-]+'])]
    #[Template('@DMKClubMember/Dashboard/memberStockChart.html.twig')]
    public function membersStockAction(Request $request, $widget)
    {
        $today = new \DateTimeImmutable('today');
        $years = $this->getIntOption($this->getWidgetOptions(), 'years', 5, 1, 20);

        $from = $today->modify(sprintf('-%d years', $years))->modify('first day of this month');
        $to = $today->modify('last day of this month');

        /** @var MemberStockProvider $provider */
        $provider = $this->container->get(MemberStockProvider::class);

        $seriesLabel = $this->container->get(TranslatorInterface::class)
            ->trans('dmkclub.member.dashboard.members_stock_chart.series');

        $widgetAttr = $this->container->get(WidgetConfigs::class)->getWidgetAttributesForTwig($widget);
        $widgetAttr['chartView'] = $this->getChartView(
            [$seriesLabel => $provider->getMonthlyStock($from, $to)],
            'multiline_chart',
            [
                'label' => [
                    'type' => 'month',
                    'label' => 'dmkclub.member.dashboard.members_stock_chart.axis_month',
                ],
                'value' => [
                    'type' => 'integer',
                    'label' => 'dmkclub.member.dashboard.members_stock_chart.axis_members',
                ],
            ],
            [
                'xaxis' => [
                    'mode' => 'time',
                    'noTicks' => 12,
                ],
            ]
        );
        $widgetAttr['currentTotal'] = $provider->getCurrentTotal($today);
        $widgetAttr['growth'] = $provider->getGrowthLast12Months($today);

        return $widgetAttr;
    }

    #[Route('/dmkclub_member_dashboard_members_churn_chart/chart/{widget}', name: 'dmkclub_member_dashboard_members_churn_chart', requirements: ['widget' => '[\w-]+'])]
    #[Template('@DMKClubMember/Dashboard/memberChurnChart.html.twig')]
    public function membersChurnAction(Request $request, $widget)
    {
        $today = new \DateTimeImmutable('today');
        $years = $this->getIntOption($this->getWidgetOptions(), 'years', 5, 1, 20);

        $toYear = (int) $today->format('Y');
        $fromYear = $toYear - $years + 1;

        /** @var MemberChurnProvider $provider */
        $provider = $this->container->get(MemberChurnProvider::class);

        $widgetAttr = $this->container->get(WidgetConfigs::class)->getWidgetAttributesForTwig($widget);
        $widgetAttr['chartView'] = $this->getChartView(
            $provider->getExitsPerYear($fromYear, $toYear),
            'bar_chart',
            [
                'label' => ['type' => 'string'],
                'value' => ['type' => 'integer'],
            ]
        );
        $widgetAttr['churnRates'] = array_reverse(
            $provider->getChurnRates($fromYear, $toYear, $today)
        );

        return $widgetAttr;
    }

    #[Route('/dmkclub_member_dashboard_open_fees/{widget}', name: 'dmkclub_member_dashboard_open_fees', requirements: ['widget' => '[\w-]+'])]
    #[Template('@DMKClubMember/Dashboard/outstandingFees.html.twig')]
    public function openFeesAction(Request $request, $widget)
    {
        $today = new \DateTimeImmutable('today');

        /** @var OutstandingFeeProvider $provider */
        $provider = $this->container->get(OutstandingFeeProvider::class);
        $summary = $provider->getSummary();
        $buckets = $provider->getAgingBuckets($today);

        $translator = $this->container->get(TranslatorInterface::class);
        $bucketLabels = [
            OutstandingFeeCalculator::BUCKET_NOT_DUE => 'dmkclub.member.dashboard.outstanding_fees.bucket.not_due',
            OutstandingFeeCalculator::BUCKET_DAYS_1_30 => 'dmkclub.member.dashboard.outstanding_fees.bucket.days_1_30',
            OutstandingFeeCalculator::BUCKET_DAYS_31_60 => 'dmkclub.member.dashboard.outstanding_fees.bucket.days_31_60',
            OutstandingFeeCalculator::BUCKET_DAYS_61_90 => 'dmkclub.member.dashboard.outstanding_fees.bucket.days_61_90',
            OutstandingFeeCalculator::BUCKET_OVER_90 => 'dmkclub.member.dashboard.outstanding_fees.bucket.over_90',
            OutstandingFeeCalculator::BUCKET_NO_DUE_DATE => 'dmkclub.member.dashboard.outstanding_fees.bucket.no_due_date',
        ];

        $chartData = [];
        foreach ($buckets as $key => $amount) {
            $chartData[] = [
                'label' => $translator->trans($bucketLabels[$key]),
                'value' => round($amount / 100, 2),
            ];
        }

        $widgetAttr = $this->container->get(WidgetConfigs::class)->getWidgetAttributesForTwig($widget);
        $widgetAttr['chartView'] = $this->getChartView($chartData, 'bar_chart');
        $widgetAttr['summary'] = $summary;
        $widgetAttr['buckets'] = $buckets;
        $widgetAttr['oldestFees'] = $provider->getOldestOpen($today, 10);

        return $widgetAttr;
    }

    private function getWidgetOptions(): WidgetOptionBag
    {
        return $this->container->get(WidgetConfigs::class)->getWidgetOptions();
    }

    private function getIntOption(WidgetOptionBag $options, string $name, int $default, int $min, int $max): int
    {
        return max($min, min($max, (int) ($options->get($name) ?: $default)));
    }

    private function getChartView(
        array $chartData,
        string $chartName,
        array $dataSchema = [],
        array $extraOptions = []
    ): \Oro\Bundle\ChartBundle\Model\ChartView {
        $schema = [
            'label' => [
                'field_name' => 'label'
            ],
            'value' => [
                'field_name' => 'value'
            ]
        ];
        foreach ($dataSchema as $key => $overrides) {
            $schema[$key] = array_merge($schema[$key] ?? [], $overrides);
        }

        return $this->container->get(ChartViewBuilder::class)
            ->setArrayData($chartData)
            ->setOptions(array_merge([
                'name' => $chartName,
                'data_schema' => $schema
            ], $extraOptions))
            ->getView();
    }

    /**
     *
     * @return MemberRepository
     */
    protected function getMemberRepository()
    {
        return $this->container->get('doctrine')->getRepository(Member::class);
    }
}
