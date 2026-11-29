<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Functional;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Kachnitel\AdminBundle\Tests\Fixtures\BasicAdminEntity;
use PHPUnit\Framework\Attributes as PHPUnit;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;

/**
 * End-to-end check that convention-path page templates
 * (@KachnitelAdmin/admin/{FQCN}/views/{action}.html.twig) are picked up by the
 * generic controller, and that overriding only `content` keeps the parent's chrome.
 *
 * The override is injected through an ArrayLoader chained in front of the real loader,
 * so no files are written under templates/.
 */
#[PHPUnit\Group('template-overrides')]
final class PageTemplateOverrideTest extends WebTestCase
{
    private KernelBrowser $client;

    private EntityManagerInterface $em;

    protected static function getKernelClass(): string
    {
        return NoAuthTestKernel::class;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = static::createClient();
        $this->client->disableReboot(); // keep the container (and the patched Twig loader) across requests

        $entityManager = $this->client->getContainer()->get('doctrine')->getManager();
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $this->em = $entityManager;

        $schemaTool = new SchemaTool($this->em);
        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    /**
     * @param array<string, string> $templates
     */
    private function registerTemplates(array $templates): void
    {
        $twig = static::getContainer()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        $twig->setLoader(new ChainLoader([new ArrayLoader($templates), $twig->getLoader()]));
    }

    private function viewTemplate(string $action): string
    {
        return '@KachnitelAdmin/admin/' . str_replace('\\', '/', BasicAdminEntity::class) . '/views/' . $action . '.html.twig';
    }

    private function persistEntity(): BasicAdminEntity
    {
        $entity = new BasicAdminEntity();
        $entity->setName('Override me');
        $this->em->persist($entity);
        $this->em->flush();

        return $entity;
    }

    #[PHPUnit\Test]
    public function showPageUsesEntitySpecificTemplateAndKeepsParentChrome(): void
    {
        $this->registerTemplates([
            $this->viewTemplate('show') => '{% extends "@KachnitelAdmin/admin/show.html.twig" %}'
                . '{% block content %}<p id="custom-show">CUSTOM</p>{% endblock %}',
        ]);
        $entity = $this->persistEntity();

        $this->client->request('GET', '/admin/basic-admin-entity/' . $entity->getId());

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('#custom-show');
        $this->assertSelectorNotExists('table');
        // headerTitle block still comes from the bundle's show.html.twig
        $this->assertStringContainsString('·', (string) $this->client->getResponse()->getContent());
    }

    #[PHPUnit\Test]
    public function editPageUsesEntitySpecificTemplate(): void
    {
        $this->registerTemplates([
            $this->viewTemplate('edit') => '{% extends "@KachnitelAdmin/admin/edit.html.twig" %}'
                . '{% block content %}<p id="custom-edit">CUSTOM</p>{% endblock %}',
        ]);
        $entity = $this->persistEntity();

        $this->client->request('GET', '/admin/basic-admin-entity/' . $entity->getId() . '/edit');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('#custom-edit');
    }

    #[PHPUnit\Test]
    public function newPageUsesEntitySpecificTemplate(): void
    {
        $this->registerTemplates([
            $this->viewTemplate('new') => '{% extends "@KachnitelAdmin/admin/new.html.twig" %}'
                . '{% block content %}<p id="custom-new">CUSTOM</p>{% endblock %}',
        ]);

        $this->client->request('GET', '/admin/basic-admin-entity/new');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('#custom-new');
    }

    #[PHPUnit\Test]
    public function indexPageUsesEntitySpecificTemplate(): void
    {
        $this->registerTemplates([
            $this->viewTemplate('index') => '{% extends "@!KachnitelAdmin/admin/index_live.html.twig" %}'
                . '{% block content %}<p id="custom-index">CUSTOM</p>{% endblock %}',
        ]);

        $this->client->request('GET', '/admin/basic-admin-entity');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('#custom-index');
    }

    #[PHPUnit\Test]
    public function withoutOverrideTheBundleDefaultStillRenders(): void
    {
        $entity = $this->persistEntity();

        $this->client->request('GET', '/admin/basic-admin-entity/' . $entity->getId());

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('table');
    }
}
