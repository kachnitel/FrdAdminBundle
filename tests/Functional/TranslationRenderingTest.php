<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Functional;

use Kachnitel\AdminBundle\Tests\Fixtures\TestEntity;
use PHPUnit\Framework\Attributes as PHPUnit;
use Symfony\Component\Translation\Translator;
use Twig\Environment;

#[PHPUnit\Group('translations')]
final class TranslationRenderingTest extends ComponentTestCase
{
    private function translator(string $locale): Translator
    {
        /** @var Translator $translator */
        $translator = static::getContainer()->get('translator');
        $translator->setLocale($locale);

        return $translator;
    }

    #[PHPUnit\Test]
    public function chromeIsTranslatedFromTheBundleCatalog(): void
    {
        $entity = new TestEntity();
        $entity->setName('Row');
        $this->em->persist($entity);
        $this->em->flush();
        $this->translator('cs');

        $html = (string) $this->createLiveComponent(
            name: 'K:Admin:EntityList',
            data: ['entityClass' => TestEntity::class, 'entityShortClass' => 'TestEntity'],
        )->render();

        $this->assertStringContainsString('Další', $html);
        $this->assertStringNotContainsString('Next', $html);
    }

    #[PHPUnit\Test]
    public function developerLabelsAreTranslatedFromTheConfiguredAppDomain(): void
    {
        $this->translator('cs')->addResource('array', ['Name' => 'Jméno'], 'cs', 'messages');
        /** @var Environment $twig */
        $twig = static::getContainer()->get('twig');

        $html = $twig->render('@KachnitelAdmin/components/EntityList/_SortableHeader.html.twig', [
            'column' => 'name',
            'columnLabel' => 'Name',
            'sortable' => false,
            'sortBy' => '',
            'sortDirection' => 'ASC',
            'component' => null,
        ]);

        $this->assertStringContainsString('Jméno', $html);
    }

    #[PHPUnit\Test]
    public function untranslatedDeveloperLabelsFallBackToTheLiteral(): void
    {
        $this->translator('cs');
        /** @var Environment $twig */
        $twig = static::getContainer()->get('twig');

        $html = $twig->render('@KachnitelAdmin/components/EntityList/_SortableHeader.html.twig', [
            'column' => 'name', 'columnLabel' => 'Unmapped', 'sortable' => false,
            'sortBy' => '', 'sortDirection' => 'ASC', 'component' => null,
        ]);

        $this->assertStringContainsString('Unmapped', $html);
    }
}
