<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit;

use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

/**
 * Every type under src/ is either listed here as public API (docs/PUBLIC_API.md)
 * or marked "@internal" in its class docblock.
 *
 * A failure means a new type needs a decision: mark it "@internal", or add it to
 * PUBLIC_TYPES. Removing an entry from PUBLIC_TYPES is a breaking change.
 */
#[PHPUnit\CoversNothing]
#[PHPUnit\Group('public-api')]
final class PublicApiTest extends TestCase
{
    /** Paths relative to src/, without ".php", sorted. */
    private const array PUBLIC_TYPES = [
        'Attribute/Admin',
        'Attribute/AdminAction',
        'Attribute/AdminActionsConfig',
        'Attribute/AdminColumn',
        'Attribute/AdminColumnGroup',
        'Attribute/AdminCustomColumn',
        'Attribute/AdminRoutes',
        'Attribute/ColumnFilter',
        'Attribute/ColumnPermission',
        'BatchAction/BatchActionComponentInterface',
        'BatchAction/BatchActionProviderInterface',
        'Controller/AbstractAdminController',
        'DataSource/BatchActionDataSourceInterface',
        'DataSource/BatchDeleteActionTrait',
        'DataSource/DashboardAwareDataSourceInterface',
        'DataSource/PermissionAwareDataSourceInterface',
        'DataSource/TemplateAwareDataSourceInterface',
        'KachnitelAdminBundle',
        'RowAction/RowActionComponentInterface',
        'RowAction/RowActionConditionInterface',
        'RowAction/RowActionProviderInterface',
        'Security/AdminEntityVoter',
        'Security/ObjectAuthorizationChecker',
        'Security/SkipsUnauthorizedEntitiesTrait',
        'Service/AdminTemplateResolver',
        'Service/ColumnPermissionService',
        'Service/EntityDiscoveryService',
        'Service/EntityListBatchService',
        'Service/Preferences/AdminPreferencesStorageInterface',
        'Service/Preferences/PreferenceKeys',
        'Twig/Components/AdminAction/BatchActionTrait',
        'Twig/Components/AdminEntityForm',
        'Twig/Components/AdminFormComponentInterface',
        'Twig/Components/AdminFormComponentTrait',
        'Twig/Components/AdminFormSaveTrait',
        'Twig/Components/EmitsToListTrait',
        'Twig/Components/ObjectAuthorizedFormInterface',
        'ValueObject/BatchAction',
        'ValueObject/RowAction',
    ];

    public function testUnmarkedTypesAreExactlyThePublicOnes(): void
    {
        self::assertSame(self::PUBLIC_TYPES, $this->unmarkedTypes());
    }

    /**
     * @return list<string>
     */
    private function unmarkedTypes(): array
    {
        $source = \dirname(__DIR__, 2) . '/src/';
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS),
        );
        $types = [];

        /** @var \SplFileInfo $file */
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $code = (string) file_get_contents($file->getPathname());

            // Unindented matches only: members' docblocks do not count.
            if (preg_match('/^(?:(?:final|abstract|readonly) )*(?:class|interface|trait|enum) /m', $code) !== 1
                || preg_match('#^(?: \*|/\*\*) @internal\b#m', $code) === 1
            ) {
                continue;
            }

            $types[] = substr($file->getPathname(), \strlen($source), -4);
        }

        sort($types);

        return $types;
    }
}
