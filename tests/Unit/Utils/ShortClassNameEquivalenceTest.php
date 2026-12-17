<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Utils;

use Kachnitel\AdminBundle\Tests\Fixtures\BasicAdminEntity;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

/**
 * Proves that the legacy `end(explode('\\', $class))` technique and
 * `ReflectionClass::getShortName()` agree for every class-name shape the
 * bundle sees, so the former can be replaced by the latter safely.
 *
 * Intentionally uses ReflectionClass directly (not ObjectHelper) so it passes
 * before any production code changes.
 */
#[PHPUnit\Group('short-class-name')]
final class ShortClassNameEquivalenceTest extends TestCase
{
    /**
     * @param class-string $class
     */
    #[PHPUnit\Test]
    #[PHPUnit\DataProvider('classNames')]
    public function reflectionShortNameMatchesLegacyExplodeTechnique(string $class, string $expected): void
    {
        $parts = explode('\\', ltrim($class, '\\'));

        $this->assertSame($expected, end($parts));
        $this->assertSame($expected, (new \ReflectionClass($class))->getShortName());
    }

    /**
     * @return iterable<string, array{class-string, string}>
     */
    public static function classNames(): iterable
    {
        yield 'no namespace' => [\stdClass::class, 'stdClass'];
        yield 'no namespace (second case)' => [\ArrayObject::class, 'ArrayObject'];
        yield 'namespaced' => [BasicAdminEntity::class, 'BasicAdminEntity'];
        yield 'deeply namespaced' => [\Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface::class, 'AuthorizationCheckerInterface'];
        yield 'leading backslash, no namespace' => ['\stdClass', 'stdClass'];
        yield 'leading backslash, namespaced' => ['\\' . BasicAdminEntity::class, 'BasicAdminEntity'];
    }
}
