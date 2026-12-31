<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Twig\Extension;

use Kachnitel\AdminBundle\Twig\Extension\AdminConfigExtension;
use Kachnitel\AdminBundle\Twig\Runtime\AdminCssRuntime;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\RuntimeLoader\FactoryRuntimeLoader;

#[PHPUnit\CoversClass(AdminConfigExtension::class)]
#[PHPUnit\CoversClass(AdminCssRuntime::class)]
#[PHPUnit\Group('theme')]
final class AdminConfigExtensionCssTest extends TestCase
{
    public function testUsesMacroFromConfiguredTheme(): void
    {
        $this->assertSame('mine-old', $this->render('scratch', 'old'));
    }

    public function testMacroMissingFromConfiguredThemeRendersEmpty(): void
    {
        $this->assertSame('', $this->render('scratch', 'new'));
    }

    public function testMacroInheritedThroughExtendsIsUsed(): void
    {
        $this->assertSame('child-old', $this->render('child', 'old'));
        $this->assertSame('base-new', $this->render('child', 'new'));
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
        $this->expectExceptionMessageIsOrContains('Invalid theme macro name');

        $this->render('scratch', 'old() }}{{ 1');
    }

    public function testDebugModeWarnsOnceAboutMissingMacro(): void
    {
        $logger = $this->logger();

        $this->renderSource('scratch', "{{ admin_css('new') }}{{ admin_css('new') }}", logger: $logger, debug: true);

        $this->assertSame(['warning: Theme "scratch" has no macro "new".'], $logger->records);
    }

    public function testDebugModeDoesNotWarnAboutDefinedMacro(): void
    {
        $logger = $this->logger();

        $this->renderSource('scratch', "{{ admin_css('old') }}{{ admin_css('empty') }}", logger: $logger, debug: true);

        $this->assertSame([], $logger->records);
    }

    public function testNoWarningOutsideDebugMode(): void
    {
        $logger = $this->logger();

        $this->renderSource('scratch', "{{ admin_css('new') }}", logger: $logger);

        $this->assertSame([], $logger->records);
    }

    /**
     * @return AbstractLogger&object{records: list<string>}
     */
    private function logger(): AbstractLogger
    {
        return new class extends AbstractLogger {
            /** @var list<string> */
            public array $records = [];

            /**
             * Untyped on purpose: psr/log 1.x declares no parameter types (prefer-lowest).
             *
             * @param mixed $level
             * @param string|\Stringable $message
             * @param array<array-key, mixed> $context
             */
            public function log($level, $message, array $context = []): void
            {
                $replacements = [];
                foreach ($context as $key => $value) {
                    $replacements['{' . $key . '}'] = is_string($value) ? $value : get_debug_type($value);
                }

                $this->records[] = sprintf('%s: %s', is_string($level) ? $level : '', strtr((string) $message, $replacements));
            }
        };
    }

    private function render(string $theme, string $macro): string
    {
        return $this->renderSource($theme, '{{ admin_css(macro) }}', ['macro' => $macro]);
    }

    /**
     * @param array<string, string> $context
     */
    private function renderSource(
        string $theme,
        string $source,
        array $context = [],
        ?AbstractLogger $logger = null,
        bool $debug = false,
    ): string {
        $twig = new Environment(new ArrayLoader([
            'base' => '{% macro old() %}base-old{% endmacro %}{% macro new() %}base-new{% endmacro %}',
            'scratch' => '{% macro old() %}mine-old{% endmacro %}{% macro marker() %}<b>x</b>{% endmacro %}{% macro empty() %}{% endmacro %}',
            'child' => "{% extends 'base' %}{% macro old() %}child-old{% endmacro %}",
            'page' => $source,
        ]));
        $twig->addExtension(new AdminConfigExtension(null, $theme));
        $twig->addRuntimeLoader(new FactoryRuntimeLoader([
            AdminCssRuntime::class => static fn (): AdminCssRuntime => new AdminCssRuntime($theme, $logger, $debug),
        ]));

        return $twig->render('page', $context);
    }
}
