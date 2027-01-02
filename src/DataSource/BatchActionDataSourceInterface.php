<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\DataSource;

use Kachnitel\AdminBundle\ValueObject\BatchAction;
use Kachnitel\DataSourceContracts\DataSourceInterface;

/**
 * A data source that executes batch actions on its own items.
 *
 * The bundle checks permission, loads the selected items with find() and applies
 * object authorization before calling executeBatchAction().
 *
 * An action named "delete" renders the built-in Delete button, and is the only way
 * to offer batch delete. It always requires ADMIN_DELETE, per item too, in addition
 * to its own permission and voterAttribute. Other actions use name, label, icon,
 * cssClass, confirmMessage, permission, voterAttribute and priority; route, url and
 * liveComponent are ignored.
 *
 * @api
 */
interface BatchActionDataSourceInterface extends DataSourceInterface
{
    /** @return list<BatchAction> */
    public function getBatchActions(): array;

    /**
     * @param array<int|string, object> $items existing, authorized items keyed by ID
     * @return list<int|string> IDs actually affected; the others stay selected
     */
    public function executeBatchAction(string $name, array $items): array;
}
