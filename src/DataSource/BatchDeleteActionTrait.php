<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\DataSource;

use Kachnitel\AdminBundle\Security\AdminEntityVoter;
use Kachnitel\AdminBundle\ValueObject\BatchAction;

/**
 * Default getBatchActions() for a data source that only deletes.
 *
 * @api
 */
trait BatchDeleteActionTrait
{
    /** @return list<BatchAction> */
    public function getBatchActions(): array
    {
        return [new BatchAction(name: 'delete', label: 'Delete Selected', voterAttribute: AdminEntityVoter::ADMIN_DELETE)];
    }
}
