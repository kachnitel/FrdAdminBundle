<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Translation;

use Kachnitel\AdminBundle\Translation\AdminTranslator;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

#[PHPUnit\CoversClass(AdminTranslator::class)]
#[PHPUnit\Group('translations')]
final class AdminTranslatorTest extends TestCase
{
    #[PHPUnit\Test]
    public function withoutTranslatorItReplacesPlaceholdersInTheId(): void
    {
        $this->assertSame('Page 2 of 5', (new AdminTranslator())->trans('Page %page% of %total%', ['%page%' => 2, '%total%' => 5]));
    }

    #[PHPUnit\Test]
    public function withTranslatorItDelegatesUsingTheBundleDomain(): void
    {
        /** @var TranslatorInterface&MockObject $inner */
        $inner = $this->createMock(TranslatorInterface::class);
        $inner->expects($this->once())
            ->method('trans')
            ->with('Next', ['%a%' => 1], AdminTranslator::DOMAIN)
            ->willReturn('Další');

        $this->assertSame('Další', (new AdminTranslator($inner))->trans('Next', ['%a%' => 1]));
    }
}
