<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\DataSource;

/**
 * Optional capability for data sources that can stay off the dashboard.
 *
 * Affects the dashboard card only; it is not access control.
 */
interface DashboardAwareDataSourceInterface
{
    public function isShownOnDashboard(): bool;
}
