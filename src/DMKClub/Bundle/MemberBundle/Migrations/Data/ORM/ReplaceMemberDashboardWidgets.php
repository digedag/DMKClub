<?php

namespace DMKClub\Bundle\MemberBundle\Migrations\Data\ORM;

use Doctrine\Common\DataFixtures\AbstractFixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Oro\Bundle\DashboardBundle\Entity\Dashboard;
use Oro\Bundle\DashboardBundle\Entity\Widget;

/**
 * Ersetzt die früheren Widgets "Neue Mitglieder pro Jahr" und
 * "Austritte und Kündigungsquote" durch das gemeinsame Widget
 * "Mitgliederentwicklung".
 */
class ReplaceMemberDashboardWidgets extends AbstractFixture implements DependentFixtureInterface
{
    private const OLD_WIDGETS = [
        'members_new_by_year_chart',
        'members_churn_chart',
    ];
    private const NEW_WIDGET = 'member_development';

    public function getDependencies(): array
    {
        return [LoadDashboardData::class];
    }

    public function load(ObjectManager $manager): void
    {
        $widgets = $manager->getRepository(Widget::class)
            ->createQueryBuilder('w')
            ->where('w.name IN (:names)')
            ->setParameter('names', self::OLD_WIDGETS)
            ->getQuery()
            ->getResult();

        $byDashboard = [];
        foreach ($widgets as $widget) {
            $dashboard = $widget->getDashboard();
            if (null === $dashboard) {
                continue;
            }

            $key = spl_object_id($dashboard);
            $byDashboard[$key]['dashboard'] = $dashboard;
            $byDashboard[$key]['widgets'][] = $widget;
        }

        foreach ($byDashboard as $group) {
            /** @var Dashboard $dashboard */
            $dashboard = $group['dashboard'];
            $hasNewWidget = false;
            foreach ($dashboard->getWidgets() as $dashboardWidget) {
                if (self::NEW_WIDGET === $dashboardWidget->getName()) {
                    $hasNewWidget = true;
                    break;
                }
            }

            foreach ($group['widgets'] as $index => $widget) {
                if (!$hasNewWidget && 0 === $index) {
                    $widget->setName(self::NEW_WIDGET);
                    $hasNewWidget = true;
                    continue;
                }

                $dashboard->removeWidget($widget);
                $manager->remove($widget);
            }
        }

        $manager->flush();
    }
}
