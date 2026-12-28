<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Service;

use Doctrine\ORM\EntityManagerInterface;
use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\Attribute\AdminCustomColumn;
use Kachnitel\AdminBundle\Service\AttributeHelper;
use Kachnitel\AdminBundle\Service\ColumnPathResolver;
use Kachnitel\AdminBundle\Utils\ObjectHelper;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

#[PHPUnit\CoversClass(ColumnPathResolver::class)]
#[PHPUnit\UsesMethod(Admin::class, '__construct')]
#[PHPUnit\UsesMethod(Admin::class, 'getColumns')]
#[PHPUnit\UsesMethod(Admin::class, 'getExcludeColumns')]
#[PHPUnit\UsesMethod(AdminCustomColumn::class, '__construct')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'getAdminAttribute')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'getAttribute')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'getAttributes')]
#[PHPUnit\UsesMethod(AttributeHelper::class, 'resolveRealClass')]
#[PHPUnit\UsesMethod(ObjectHelper::class, 'getRealClass')]
#[PHPUnit\Group('global-search')]
final class ColumnPathResolverListedTest extends TestCase
{
    /** @param class-string $class */
    #[PHPUnit\Test]
    #[PHPUnit\TestWith([ListedColumnsFixture::class, 'name', true])]
    #[PHPUnit\TestWith([ListedColumnsFixture::class, 'secret', false])]
    #[PHPUnit\TestWith([ListedColumnsFixture::class, 'sku', true])]
    #[PHPUnit\TestWith([ExcludedColumnsFixture::class, 'name', true])]
    #[PHPUnit\TestWith([ExcludedColumnsFixture::class, 'secret', false])]
    #[PHPUnit\TestWith([UnconfiguredFixture::class, 'secret', true])]
    public function reportsWhetherAFieldIsListed(string $class, string $field, bool $expected): void
    {
        $resolver = new ColumnPathResolver($this->createStub(EntityManagerInterface::class));

        self::assertSame($expected, $resolver->isListed($class, $field));
    }

    #[PHPUnit\Test]
    public function keepsTheAnswersOfEachClassApart(): void
    {
        $resolver = new ColumnPathResolver($this->createStub(EntityManagerInterface::class));

        self::assertFalse($resolver->isListed(ExcludedColumnsFixture::class, 'secret'));
        self::assertTrue($resolver->isListed(UnconfiguredFixture::class, 'secret'));
        self::assertFalse($resolver->isListed(ExcludedColumnsFixture::class, 'secret'));
    }
}

#[Admin(columns: ['name', 'code'])]
#[AdminCustomColumn(name: 'code', template: 'code.html.twig', sortField: 'sku')]
final class ListedColumnsFixture {}

#[Admin(excludeColumns: ['secret'])]
final class ExcludedColumnsFixture {}

final class UnconfiguredFixture {}
