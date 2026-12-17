<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Utils;

use Kachnitel\AdminBundle\Utils\Text;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Text::class)]
#[Group('slugify')]
final class TextTest extends TestCase
{
    #[Test]
    #[DataProvider('slugProvider')]
    public function testSlugify(string $shortClassName, string $expected): void
    {
        $this->assertSame($expected, Text::slugify($shortClassName));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function slugProvider(): iterable
    {
        yield 'single word' => ['Product', 'product'];
        yield 'two words' => ['WorkStation', 'work-station'];
        yield 'three words' => ['MyComplexEntity', 'my-complex-entity'];
        // Acronyms are split per letter. This locks in the existing URL format.
        yield 'acronym' => ['APIKey', 'a-p-i-key'];
        yield 'empty string' => ['', ''];
    }
}
