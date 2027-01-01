<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Functional;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Kachnitel\AdminBundle\Tests\Fixtures\ConfiguredEntity;
use Kachnitel\AdminBundle\Tests\Fixtures\ObjectAuthEntity;
use PHPUnit\Framework\Attributes as PHPUnit;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Entity access rules must also hold on /admin/data/{ShortName}. */
#[PHPUnit\Group('doctrine-data-routes')]
final class DoctrineDataRouteAccessTest extends WebTestCase
{
    private KernelBrowser $client;

    private EntityManagerInterface $em;

    protected static function getKernelClass(): string
    {
        return DoctrineDataRouteTestKernel::class;
    }

    protected function setUp(): void
    {
        $this->client = static::createClient();

        $em = static::getContainer()->get('doctrine')->getManager();
        self::assertInstanceOf(EntityManagerInterface::class, $em);
        $this->em = $em;

        $schemaTool = new SchemaTool($em);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    #[PHPUnit\Test]
    public function indexHonoursEntityIndexPermission(): void
    {
        // TestEntity: index requires ROLE_TEST_VIEW, which admin lacks.
        $this->requestAs('admin', 'admin', '/admin/data/TestEntity');

        $this->assertResponseStatusCodeSame(403);
    }

    #[PHPUnit\Test]
    public function entityRoleReplacesTheGlobalRole(): void
    {
        $this->requestAs('test_viewer', 'test', '/admin/data/TestEntity');

        $this->assertResponseIsSuccessful();
    }

    #[PHPUnit\Test]
    public function showHonoursEntityShowPermission(): void
    {
        // ConfiguredEntity: show requires ROLE_USER, which admin lacks.
        $entity = (new ConfiguredEntity())->setName('Restricted');
        $this->em->persist($entity);
        $this->em->flush();

        $this->requestAs('admin', 'admin', '/admin/data/ConfiguredEntity/' . $entity->getId());

        $this->assertResponseStatusCodeSame(403);
    }

    #[PHPUnit\Test]
    public function showHonoursObjectAuthorization(): void
    {
        $entity = (new ObjectAuthEntity())->setName('Secret')->setKind(ObjectAuthEntity::KIND_FORBIDDEN);
        $this->em->persist($entity);
        $this->em->flush();

        $this->requestAs('admin', 'admin', '/admin/data/ObjectAuthEntity/' . $entity->getId());

        $this->assertResponseStatusCodeSame(403);
    }

    #[PHPUnit\Test]
    public function redirectKeepsTheQueryString(): void
    {
        $this->client->request('GET', '/admin/data/TestEntity?page=2');

        $this->assertResponseRedirects('/admin/test-entity?page=2');
    }

    private function requestAs(string $user, string $password, string $url): void
    {
        $this->client->followRedirects();
        $this->client->request('GET', $url, server: ['PHP_AUTH_USER' => $user, 'PHP_AUTH_PW' => $password]);
    }
}
