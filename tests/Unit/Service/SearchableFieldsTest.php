<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Service;

use Doctrine\ORM\EntityManager;
use Kachnitel\AdminBundle\Service\AttributeHelper;
use Kachnitel\AdminBundle\Service\ColumnPathResolver;
use Kachnitel\AdminBundle\Service\ColumnPermissionService;
use Kachnitel\AdminBundle\Service\ListQueryColumnGuard;
use Kachnitel\AdminBundle\Service\SearchableFields;
use Kachnitel\AdminBundle\Service\SearchScope;
use Kachnitel\AdminBundle\Tests\Unit\Support\CastText\EntityManagerFactory;
use Kachnitel\AdminBundle\Tests\Unit\Support\Search\SearchCustomer;
use Kachnitel\AdminBundle\Tests\Unit\Support\Search\SearchOrder;
use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\Attribute\ColumnFilter;
use Kachnitel\AdminBundle\ColumnPath\ColumnPath;
use Kachnitel\AdminBundle\Utils\ObjectHelper;
use Kachnitel\AdminBundle\Utils\PropertyReflection;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

#[PHPUnit\CoversClass(SearchableFields::class)]
#[PHPUnit\UsesClass(Admin::class)]
#[PHPUnit\UsesClass(ColumnFilter::class)]
#[PHPUnit\UsesClass(ColumnPath::class)]
#[PHPUnit\UsesClass(PropertyReflection::class)]
#[PHPUnit\UsesClass(ColumnPathResolver::class)]
#[PHPUnit\UsesClass(ListQueryColumnGuard::class)]
#[PHPUnit\UsesClass(SearchScope::class)]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'getAdminAttribute')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'getAttribute')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'getAttributes')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'getColumnFilterAttribute')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'getPropertyAttribute')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'resolveRealClass')]
#[PHPUnit\UsesMethod(ObjectHelper::class, 'getClassName')]
#[PHPUnit\UsesMethod(ObjectHelper::class, 'getRealClass')]
#[PHPUnit\Group('global-search')]
final class SearchableFieldsTest extends TestCase
{
    private EntityManager $em;

    protected function setUp(): void
    {
        $this->em = EntityManagerFactory::create(__DIR__ . '/../Support/Search');
    }

    #[PHPUnit\Test]
    public function coversListedTextFieldsRelationsColumnPathsAndOptedInCollections(): void
    {
        $scope = $this->scope();

        // Left out: unlisted "secret" and "unlisted", the undeclared identifier of "bare",
        // the number "customer.age", the association "customer.country", and "ignored"
        self::assertEqualsCanonicalizing(['title', 'customer.name', 'customer.email', 'bareById.id'], $scope->paths);
        self::assertSame(['labels' => ['name']], $scope->collections);
    }

    #[PHPUnit\Test]
    public function leavesOutDeniedColumnsAndEverythingBehindADeniedRelation(): void
    {
        $scope = $this->scope(deniedColumns: ['title', 'customer', 'labels']);

        self::assertSame(['bareById.id'], $scope->paths);
        self::assertSame([], $scope->collections);
    }

    #[PHPUnit\Test]
    public function leavesOutAFieldDeniedOnTheRelatedClass(): void
    {
        $scope = $this->scope(deniedProperties: [SearchCustomer::class . '::email']);

        self::assertNotContains('customer.email', $scope->paths);
        self::assertContains('customer.name', $scope->paths);
    }

    /**
     * @param list<string> $deniedColumns    Denied on SearchOrder
     * @param list<string> $deniedProperties "Class::property" denied anywhere
     */
    private function scope(array $deniedColumns = [], array $deniedProperties = []): SearchScope
    {
        $permissions = $this->createStub(ColumnPermissionService::class);
        $permissions->method('getDeniedColumnsForAction')->willReturn($deniedColumns);
        $permissions->method('canPerformAction')->willReturnCallback(
            fn (string $class, string $property): bool => !in_array($class . '::' . $property, $deniedProperties, true),
        );

        $fields = new SearchableFields($this->em, new ListQueryColumnGuard($this->em, $permissions), new ColumnPathResolver($this->em));

        return $fields->forClass(SearchOrder::class);
    }
}
