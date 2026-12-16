<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Functional;

use PHPUnit\Framework\Attributes as PHPUnit;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Twig\Environment;

#[PHPUnit\Group('translations')]
final class TranslationRenderingTest extends ComponentTestCase
{
    /** @param array<string, mixed> $vars */
    private function render(string $template, array $vars, string $locale): string
    {
        $container = static::getContainer();
        $translator = $container->get('translator');
        $this->assertInstanceOf(LocaleAwareInterface::class, $translator);
        $translator->setLocale($locale);
        $twig = $container->get('twig');
        $this->assertInstanceOf(Environment::class, $twig);

        // No @KachnitelAdmin prefix: the test app overrides that namespace with untranslated copies;
        // the bundle's real templates are the kernel's default_path.
        return $twig->render('components/EntityList/' . $template, $vars);
    }

    #[PHPUnit\Test]
    public function catalogsAreLoadedByTheTranslator(): void
    {
        $translator = static::getContainer()->get('translator');
        $this->assertInstanceOf(\Symfony\Contracts\Translation\TranslatorInterface::class, $translator);

        $this->assertSame('Další', $translator->trans('Next', [], 'KachnitelAdminBundle', 'cs'), 'bundle catalog (translations/*.xlf)');
        $this->assertSame('Jméno', $translator->trans('Name', [], 'messages', 'cs'), 'app catalog (Fixtures/translations)');
    }

    /** Diagnostic: is Twig's trans filter bound to the same translator, and does the locale stick? */
    #[PHPUnit\Test]
    public function twigFilterUsesTheContainerTranslatorAndItsLocale(): void
    {
        $container = static::getContainer();
        $translator = $container->get('translator');
        $twig = $container->get('twig');
        $this->assertInstanceOf(LocaleAwareInterface::class, $translator);
        $this->assertInstanceOf(Environment::class, $twig);

        $translator->setLocale('cs');
        $this->assertSame('cs', $translator->getLocale());

        $extension = $twig->getExtension(\Symfony\Bridge\Twig\Extension\TranslationExtension::class);
        $this->assertSame($translator, $extension->getTranslator(), 'Twig trans filter is bound to a different translator instance');
        $this->assertSame('Další', $twig->createTemplate("{{ 'Next'|trans({}, 'KachnitelAdminBundle') }}")->render());
    }

    #[PHPUnit\Test]
    public function chromeIsTranslatedFromTheBundleCatalog(): void
    {
        $vars = [
            'paginationInfo' => ['totalPages' => 3, 'totalItems' => 30, 'startItem' => 1, 'endItem' => 10],
            'page' => 1,
            'allowedItemsPerPage' => [10],
            'itemsPerPage' => 10,
        ];

        $cs = $this->render('_Pagination.html.twig', $vars, 'cs');
        $this->assertStringContainsString('Další', $cs);
        $this->assertStringContainsString('Strana 1 z 3', $cs);

        $this->assertStringContainsString('Next', $this->render('_Pagination.html.twig', $vars, 'en'));
    }

    #[PHPUnit\Test]
    public function developerLabelsAreTranslatedFromTheConfiguredAppDomain(): void
    {
        $vars = ['column' => 'name', 'columnLabel' => 'Name', 'sortable' => false, 'sortBy' => '', 'sortDirection' => 'ASC', 'component' => null];

        $this->assertStringContainsString('Jméno', $this->render('_SortableHeader.html.twig', $vars, 'cs'));
        $this->assertStringContainsString('Unmapped', $this->render('_SortableHeader.html.twig', [...$vars, 'columnLabel' => 'Unmapped'], 'cs'));
    }
}
