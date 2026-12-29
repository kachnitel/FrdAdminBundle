<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Twig\Extension;

use Kachnitel\AdminBundle\Twig\Runtime\AdminEntityUrlRuntime;
use Kachnitel\AdminBundle\Twig\Runtime\AdminRouteRuntime;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * Twig extension for entity routing functions.
 *
 * @internal
 */
class AdminRouteExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('admin_get_route', [AdminRouteRuntime::class, 'getRoute']),
            new TwigFilter('admin_has_route', [AdminRouteRuntime::class, 'hasRoute']),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('admin_object_path', [AdminRouteRuntime::class, 'getPath']),
            new TwigFunction('admin_route_accessible', [AdminRouteRuntime::class, 'isRouteAccessible']),
            new TwigFunction('admin_action_accessible', [AdminRouteRuntime::class, 'isActionAccessible']),
            new TwigFunction('admin_can_perform_action', [AdminRouteRuntime::class, 'canPerformAction']),
            new TwigFunction('admin_collection_url', [AdminEntityUrlRuntime::class, 'getCollectionAdminUrl']),
            new TwigFunction('admin_entity_url', [AdminEntityUrlRuntime::class, 'getEntityAdminUrl']),
        ];
    }
}
