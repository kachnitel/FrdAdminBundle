<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Functional;

use Kachnitel\AdminBundle\Translation\AdminTranslator;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;
use Twig\Environment;

/**
 * Step 0 spike: Twig's `trans` filter must work with no translator installed.
 * If this fails, implement the fallback specified in tests/Unit/Translation.
 */
#[PHPUnit\Group('translations')]
final class NoTranslatorSpikeTest extends TestCase
{
    #[PHPUnit\Test]
    public function transFilterAndDomainTagWorkWithoutTranslator(): void
    {
        $kernel = new NoTranslatorTestKernel('test', true);
        $kernel->boot();

        try {
            $container = $kernel->getContainer();
            /** @var Environment $twig */
            $twig = $container->get('test.service_container')->get('twig');

            $template = $twig->createTemplate("{% trans_default_domain 'KachnitelAdminBundle' %}{{ 'Hello %n%'|trans({'%n%': 5}) }}");
            $this->assertSame('Hello 5', $template->render());
            $translator = $container->get('test.service_container')->get(AdminTranslator::class);
            $this->assertInstanceOf(AdminTranslator::class, $translator);
            $this->assertSame('Hello 5', $translator->trans('Hello %n%', ['%n%' => 5]));
        } finally {
            $kernel->shutdown();
        }
    }
}
