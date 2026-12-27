<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Support;

use Doctrine\ORM\EntityManagerInterface;
use Kachnitel\AdminBundle\Service\ColumnPathQuery;
use Kachnitel\AdminBundle\Service\ColumnPathResolver;
use Kachnitel\AdminBundle\Service\ColumnPermissionService;
use Kachnitel\AdminBundle\Service\EntityListQueryService;
use Kachnitel\AdminBundle\Service\ListQueryColumnGuard;
use Kachnitel\AdminBundle\Service\SearchableFields;

/** Wires EntityListQueryService the way the container does, so tests do not repeat it. */
final class ListQueryServiceFactory
{
    public static function create(EntityManagerInterface $em, ColumnPermissionService $permissions): EntityListQueryService
    {
        $guard = new ListQueryColumnGuard($em, $permissions);
        $resolver = new ColumnPathResolver($em);

        return new EntityListQueryService(
            $em,
            $guard,
            new ColumnPathQuery($em, $guard, $resolver),
            new SearchableFields($em, $guard, $resolver),
        );
    }
}
