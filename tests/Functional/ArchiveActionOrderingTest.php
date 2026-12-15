<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Functional;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Kachnitel\AdminBundle\Tests\Fixtures\ArchivableEntity;
use PHPUnit\Framework\Attributes as PHPUnit;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Characterization tests for GenericAdminController::archive() / unarchive(), written
 * BEFORE extracting their shared handleArchiveAction() so the refactor provably keeps
 * the step order (404 before CSRF; CSRF failure is an InvalidArgumentException, not a
 * 403/redirect) and leaves a forged request without any side effect.
 *
 * Both routes are driven through one data provider, so a future divergence between them
 * fails here.
 *
 * Not covered here: the "invalid CSRF vs. object-level denial" split needs a fixture with
 * #[Admin(enableObjectAuth: true)] and a voter; see OBJECT_AUTHORIZATION.md.
 */
#[PHPUnit\Group('archive')]
final class ArchiveActionOrderingTest extends WebTestCase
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
        $entityManager = $this->client->getContainer()->get('doctrine')->getManager();
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $this->em = $entityManager;

        $schemaTool = new SchemaTool($this->em);
        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    /** @return \Iterator<string, array{string}> */
    public static function actions(): \Iterator
    {
        yield 'archive' => ['archive'];
        yield 'unarchive' => ['unarchive'];
    }

    #[PHPUnit\Test]
    #[PHPUnit\DataProvider('actions')]
    public function unknownEntityIs404BeforeCsrfIsEvaluated(string $action): void
    {
        $this->client->request('POST', '/admin/archivable-entity/99999/' . $action);

        $this->assertResponseStatusCodeSame(404);
    }

    #[PHPUnit\Test]
    #[PHPUnit\DataProvider('actions')]
    public function invalidCsrfTokenIsRejectedAndNothingIsMutated(string $action): void
    {
        $entity = new ArchivableEntity();
        $entity->setName('Guarded');
        $this->em->persist($entity);
        $this->em->flush();
        $id = $entity->getId();

        $this->client->catchExceptions(false);

        try {
            $this->client->request('POST', sprintf('/admin/archivable-entity/%d/%s', $id, $action), ['_token' => 'forged']);
            $this->fail('An invalid CSRF token must raise InvalidArgumentException.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString($action . '_' . $id, $e->getMessage());
        }

        $this->em->clear();
        $reloaded = $this->em->find(ArchivableEntity::class, $id);
        $this->assertFalse($reloaded?->isArchived(), 'A forged request must not change archive state.');
    }

    #[PHPUnit\Test]
    #[PHPUnit\DataProvider('actions')]
    public function unsupportedEntitySlugIs404(string $action): void
    {
        $this->client->request('POST', '/admin/not-an-entity/1/' . $action);

        $this->assertResponseStatusCodeSame(404);
    }
}
