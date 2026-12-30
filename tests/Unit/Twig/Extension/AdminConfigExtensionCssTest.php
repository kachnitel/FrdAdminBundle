<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Twig\Extension;

use Kachnitel\AdminBundle\Twig\Extension\AdminConfigExtension;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

#[PHPUnit\CoversClass(AdminConfigExtension::class)]
#[PHPUnit\Group('theme')]
final class AdminConfigExtensionCssTest extends TestCase
{
    private const DEFAULT_THEME = '@KachnitelAdmin/theme/bootstrap.html.twig';

    public function testUsesMacroFromConfiguredTheme(): void
    {
        $this->assertSame('mine-old', $this->render('scratch', 'old'));
    }

    public function testFallsBackToDefaultThemeForMissingMacro(): void
    {
        $this->assertSame('default-new', $this->render('scratch', 'new'));
    }

    public function testMacroInheritedThroughExtendsIsUsed(): void
    {
        $this->assertSame('child-old', $this->render('child', 'old'));
        $this->assertSame('default-new', $this->render('child', 'new'));
    }

    public function testMacroUnknownToBothThemesRendersEmpty(): void
    {
        $this->assertSame('', $this->render('scratch', 'nope'));
    }

    public function testMacroMarkupIsNotEscaped(): void
    {
        $this->assertSame('<b>x</b>', $this->render('scratch', 'marker'));
    }

    public function testRepeatedCallsReturnTheSameResult(): void
    {
        $this->assertSame('mine-old|mine-old', $this->renderSource('scratch', "{{ admin_css('old') }}|{{ admin_css('old') }}"));
    }

    public function testRejectsInvalidMacroName(): void
    {
        $this->expectExceptionMessage('Invalid theme macro name');

        $this->render('scratch', 'old() }}{{ 1');
    }

    private function render(string $theme, string $macro): string
    {
        return $this->renderSource($theme, '{{ admin_css(macro) }}', ['macro' => $macro]);
    }

    /**
     * @param array<string, string> $context
     */
    private function renderSource(string $theme, string $source, array $context = []): string
    {
        $twig = new Environment(new ArrayLoader([
            self::DEFAULT_THEME => '{% macro old() %}default-old{% endmacro %}{% macro new() %}default-new{% endmacro %}',
            'scratch' => '{% macro old() %}mine-old{% endmacro %}{% macro marker() %}<b>x</b>{% endmacro %}',
            'child' => "{% extends '" . self::DEFAULT_THEME . "' %}{% macro old() %}child-old{% endmacro %}",
            'page' => $source,
        ]));
        $twig->addExtension(new AdminConfigExtension(null, $theme));

        return $twig->render('page', $context);
    }
}
