<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Translation;

use Kachnitel\AdminBundle\Translation\Fallback\FallbackTranslationExtension;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

/**
 * Specification for the fallback used only if the step 0 spike fails (Twig `trans`
 * undefined without a translator). Not implemented yet: these tests fail until it is.
 */
#[PHPUnit\Group('translations-fallback')]
final class FallbackTranslationExtensionTest extends TestCase
{
    protected function setUp(): void
    {
        if (!class_exists(FallbackTranslationExtension::class)) {
            $this->markTestSkipped('Fallback not implemented (only needed if the no-translator spike fails).');
        }
    }

    private function render(string $template): string
    {
        $twig = new Environment(new ArrayLoader(['t' => $template]));
        $twig->addExtension(new FallbackTranslationExtension());

        return $twig->render('t');
    }

    #[PHPUnit\Test]
    public function transFilterReplacesPlaceholders(): void
    {
        $this->assertSame('Hello 5', $this->render("{{ 'Hello %n%'|trans({'%n%': 5}) }}"));
    }

    #[PHPUnit\Test]
    public function transFilterIgnoresDomainAndLocale(): void
    {
        $this->assertSame('Next', $this->render("{{ 'Next'|trans({}, 'KachnitelAdminBundle', 'cs') }}"));
    }

    #[PHPUnit\Test]
    public function transDefaultDomainTagIsANoOp(): void
    {
        $this->assertSame('Next', $this->render("{% trans_default_domain 'KachnitelAdminBundle' %}{{ 'Next'|trans }}"));
    }
}
