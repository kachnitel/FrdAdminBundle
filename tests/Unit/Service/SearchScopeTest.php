<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Service;

use Kachnitel\AdminBundle\Service\SearchScope;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

#[PHPUnit\CoversClass(SearchScope::class)]
#[PHPUnit\Group('global-search')]
final class SearchScopeTest extends TestCase
{
    #[PHPUnit\Test]
    public function allFieldsFlattensCollectionsAfterThePaths(): void
    {
        $scope = new SearchScope(['name', 'owner.name'], ['tags' => ['label', 'code']]);

        self::assertSame(['name', 'owner.name', 'tags.label', 'tags.code'], $scope->allFields());
    }

    #[PHPUnit\Test]
    public function isEmptyOnlyWithoutPathsAndCollections(): void
    {
        self::assertTrue((new SearchScope())->isEmpty());
        self::assertFalse((new SearchScope(['name']))->isEmpty());
        self::assertFalse((new SearchScope([], ['tags' => ['label']]))->isEmpty());
    }
}
