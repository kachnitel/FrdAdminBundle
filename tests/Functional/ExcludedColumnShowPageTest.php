<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Functional;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Kachnitel\AdminBundle\Tests\Fixtures\ExcludedColumnFormEntity;
use PHPUnit\Framework\Attributes as PHPUnit;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * The show page must not render properties listed in #[Admin(excludeColumns: [...])].
 */
#[PHPUnit\Group('exclude-columns')]
final class ExcludedColumnShowPageTest extends WebTestCase
{
    protected static function getKernelClass(): string
    {
        return NoAuthTestKernel::class;
    }

    #[PHPUnit\Test]
    public function excludedColumnAndHeaderAreAbsent(): void
    {
        $client = static::createClient();

        $em = $client->getContainer()->get('doctrine')->getManager();
        self::assertInstanceOf(EntityManagerInterface::class, $em);
        $schemaTool = new SchemaTool($em);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $entity = (new ExcludedColumnFormEntity())
            ->setName('Visible name')
            ->setPasswordHash('stored-secret-hash-value');
        $em->persist($entity);
        $em->flush();

        $client->request('GET', '/admin/excluded-column-form-entity/' . $entity->getId());

        self::assertResponseIsSuccessful();
        $content = (string) $client->getResponse()->getContent();
        self::assertStringContainsString('Visible name', $content);
        self::assertStringNotContainsString('stored-secret-hash-value', $content);
        self::assertStringNotContainsStringIgnoringCase('password hash', $content);
    }
}
