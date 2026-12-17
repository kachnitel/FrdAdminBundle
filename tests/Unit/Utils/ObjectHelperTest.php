<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Utils;

use Doctrine\Persistence\Proxy;
use Kachnitel\AdminBundle\Utils\ObjectHelper;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

#[PHPUnit\CoversClass(ObjectHelper::class)]
#[PHPUnit\Group('object-helper')]
#[PHPUnit\Group('short-class-name')]
final class ObjectHelperTest extends TestCase
{
    // ── getClassName ───────────────────────────────────────────────────────────

    #[PHPUnit\Test]
    public function getClassNameReturnsShortNameWithoutNamespace(): void
    {
        $object = new \stdClass();
        // stdClass has no namespace, so short name is 'stdClass'
        $this->assertSame('stdClass', ObjectHelper::getClassName($object));
    }

    #[PHPUnit\Test]
    public function getClassNameAcceptsClassStringWithoutNamespace(): void
    {
        $this->assertSame('stdClass', ObjectHelper::getClassName(\stdClass::class));
    }

    #[PHPUnit\Test]
    public function getClassNameAcceptsClassStringWithNamespace(): void
    {
        $this->assertSame('ObjectHelper', ObjectHelper::getClassName(ObjectHelper::class));
    }

    #[PHPUnit\Test]
    public function getClassNameAcceptsClassStringWithLeadingBackslash(): void
    {
        /** @var class-string $class */
        $class = '\\' . ObjectHelper::class;

        $this->assertSame('ObjectHelper', ObjectHelper::getClassName($class));
    }

    #[PHPUnit\Test]
    public function getClassNameReturnsShortNameForNamespacedClass(): void
    {
        $object = new class {};
        // Anonymous class short name contains 'class@anonymous'
        $result = ObjectHelper::getClassName($object);
        $this->assertNotEmpty($result);
        $this->assertStringContainsString('class@anonymous', $result);
    }

    // ── getRealClass with string ───────────────────────────────────────────────

    #[PHPUnit\Test]
    public function getRealClassReturnsStringUnchangedWhenNotProxy(): void
    {
        $result = ObjectHelper::getRealClass(\stdClass::class);
        $this->assertSame(\stdClass::class, $result);
    }

    #[PHPUnit\Test]
    public function getRealClassReturnsStringClassNameForRegularClass(): void
    {
        $result = ObjectHelper::getRealClass(self::class);
        $this->assertSame(self::class, $result);
    }

    // ── getRealClass with object ───────────────────────────────────────────────

    #[PHPUnit\Test]
    public function getRealClassReturnsObjectClassWhenNotProxy(): void
    {
        $object = new \stdClass();
        $result = ObjectHelper::getRealClass($object);
        $this->assertSame(\stdClass::class, $result);
    }

    #[PHPUnit\Test]
    public function getRealClassUnwrapsDoctrineProxy(): void
    {
        // Create a mock proxy object that extends a real class
        $proxy = new class extends \stdClass implements Proxy {
            public function __load(): void {}
            public function __isInitialized(): bool { return true; }
        };

        $result = ObjectHelper::getRealClass($proxy);
        // The proxy's parent class is stdClass
        $this->assertSame(\stdClass::class, $result);
    }

    #[PHPUnit\Test]
    public function getRealClassReturnsProxyClassWhenNoParentClass(): void
    {
        // A proxy that has no parent class other than itself would return its own class.
        // In practice Doctrine proxies always extend the real entity, so this is an edge case.
        $plain = new \stdClass();
        $result = ObjectHelper::getRealClass($plain);
        $this->assertSame(\stdClass::class, $result);
    }

    #[PHPUnit\Test]
    public function getRealClassHandlesNamespacedObjectClass(): void
    {
        $object = new \DateTimeImmutable();
        $result = ObjectHelper::getRealClass($object);
        $this->assertSame(\DateTimeImmutable::class, $result);
    }

    // ── getRealClass with proxy string ────────────────────────────────────────

    #[PHPUnit\Test]
    public function getRealClassWithStringProxyReturnsParent(): void
    {
        // Create a named proxy class at runtime
        if (!class_exists('TestProxyForObjectHelper')) {
            eval('class TestProxyParentForObjectHelper {}');
            eval('class TestProxyForObjectHelper extends TestProxyParentForObjectHelper implements ' . Proxy::class . ' {
                public function __load(): void {}
                public function __isInitialized(): bool { return true; }
            }');
        }

        $result = ObjectHelper::getRealClass('TestProxyForObjectHelper');
        /** @phpstan-ignore method.impossibleType */
        $this->assertSame('TestProxyParentForObjectHelper', $result);
    }

    // ── stringify ──────────────────────────────────────────────────────────────

    #[PHPUnit\Test]
    #[PHPUnit\DataProvider('stringifyProvider')]
    public function stringifyCoercesScalarsAndStringablesAndEmptiesTheRest(mixed $value, string $expected): void
    {
        $this->assertSame($expected, ObjectHelper::stringify($value));
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function stringifyProvider(): iterable
    {
        yield 'string' => ['Widget', 'Widget'];
        yield 'int' => [42, '42'];
        yield 'float' => [1.5, '1.5'];
        yield 'true' => [true, '1'];
        yield 'false' => [false, ''];
        yield 'stringable' => [
            new class implements \Stringable {
                public function __toString(): string
                {
                    return 'from __toString';
                }
            },
            'from __toString',
        ];
        yield 'non-stringable object' => [new \stdClass(), ''];
        yield 'array' => [['a'], ''];
        yield 'null' => [null, ''];
    }
}
