<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Service;

use Kachnitel\DataSourceContracts\DataSourceInterface;
use Kachnitel\AdminBundle\DataSource\TemplateAwareDataSourceInterface;
use Twig\Environment;

/**
 * Resolves the Twig template used to render an admin page (index/show/edit/new).
 *
 * Resolution order, first hit wins:
 *   1. Explicit mapping: #[Admin(templates: [...])] for entities,
 *      TemplateAwareDataSourceInterface::getTemplates() for data sources.
 *      A configured template that does not exist is a misconfiguration and throws.
 *   2. Convention path:
 *        entity:      @KachnitelAdmin/admin/{FQCN/as/path}/views/{action}.html.twig
 *        data source: @KachnitelAdmin/admin/data/{id}/views/{action}.html.twig
 *   3. Bundle default.
 *
 * The `views/` subfolder keeps page overrides apart from partials and from any
 * property-named files, so an entity with a `show` property cannot collide.
 *
 * @internal
 */
class AdminTemplateResolver
{
    public const ACTION_INDEX = 'index';
    public const ACTION_SHOW = 'show';
    public const ACTION_EDIT = 'edit';
    public const ACTION_NEW = 'new';

    public const VIEWS_DIR = 'views';

    private const ENTITY_DEFAULTS = [
        self::ACTION_INDEX => '@KachnitelAdmin/admin/index_live.html.twig',
        self::ACTION_SHOW  => '@KachnitelAdmin/admin/show.html.twig',
        self::ACTION_EDIT  => '@KachnitelAdmin/admin/edit.html.twig',
        self::ACTION_NEW   => '@KachnitelAdmin/admin/new.html.twig',
    ];

    private const DATASOURCE_DEFAULTS = [
        self::ACTION_INDEX => '@KachnitelAdmin/admin/datasource_index.html.twig',
        self::ACTION_SHOW  => '@KachnitelAdmin/admin/datasource_show.html.twig',
    ];

    public function __construct(
        private readonly Environment $twig,
        private readonly EntityDiscoveryService $entityDiscovery,
    ) {}

    /**
     * @param string $entityClass Fully-qualified entity class name
     * @param string $action      One of the ACTION_* constants
     *
     * @throws \InvalidArgumentException unknown action
     * @throws \LogicException           configured template does not exist
     */
    public function resolveForEntity(string $entityClass, string $action): string
    {
        $default = self::ENTITY_DEFAULTS[$action]
            ?? throw new \InvalidArgumentException(sprintf('Unknown admin page action "%s".', $action));

        $explicit = $this->entityDiscovery->getAdminAttribute($entityClass)?->getTemplateForAction($action);
        $base = 'admin/' . str_replace('\\', '/', ltrim($entityClass, '\\'));

        return $this->pick($explicit, $this->conventionPath($base, $action), $default);
    }

    /**
     * @param string $dataSourceId Data source identifier
     * @param string $action       ACTION_INDEX or ACTION_SHOW
     *
     * @throws \InvalidArgumentException unknown action
     * @throws \LogicException           configured template does not exist
     */
    public function resolveForDataSource(string $dataSourceId, string $action, ?DataSourceInterface $dataSource = null): string
    {
        $default = self::DATASOURCE_DEFAULTS[$action]
            ?? throw new \InvalidArgumentException(sprintf('Unknown data source page action "%s".', $action));

        $explicit = $dataSource instanceof TemplateAwareDataSourceInterface
            ? ($dataSource->getTemplates()[$action] ?? null)
            : null;

        // Ids come from the registry, but they end up in a template path: never trust them blindly.
        $convention = preg_match('/^[\w.-]+$/D', $dataSourceId) === 1
            ? $this->conventionPath('admin/data/' . $dataSourceId, $action)
            : null;

        return $this->pick($explicit, $convention, $default);
    }

    private function conventionPath(string $base, string $action): string
    {
        return sprintf('@KachnitelAdmin/%s/%s/%s.html.twig', $base, self::VIEWS_DIR, $action);
    }

    private function pick(?string $explicit, ?string $convention, string $default): string
    {
        if ($explicit !== null) {
            if (!$this->exists($explicit)) {
                throw new \LogicException(sprintf('Configured admin page template "%s" does not exist.', $explicit));
            }

            return $explicit;
        }

        return $convention !== null && $this->exists($convention) ? $convention : $default;
    }

    private function exists(string $template): bool
    {
        return $this->twig->getLoader()->exists($template);
    }
}
