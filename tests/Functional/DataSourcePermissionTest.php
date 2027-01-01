<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Functional;

use PHPUnit\Framework\Attributes as PHPUnit;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

#[PHPUnit\Group('datasource-permissions')]
final class DataSourcePermissionTest extends WebTestCase
{
    protected static function getKernelClass(): string
    {
        return DataSourcePermissionTestKernel::class;
    }

    #[PHPUnit\Test]
    public function dashboardHidesSourceWithoutIndexPermission(): void
    {
        $client = static::createClient([], ['PHP_AUTH_USER' => 'admin', 'PHP_AUTH_PW' => 'admin']);
        $client->request('GET', '/admin');

        $this->assertResponseIsSuccessful();
        $this->assertStringNotContainsString('href="/admin/data/restricted"', (string) $client->getResponse()->getContent());
    }

    #[PHPUnit\Test]
    public function indexRequiresTheSourceRole(): void
    {
        $client = static::createClient([], ['PHP_AUTH_USER' => 'admin', 'PHP_AUTH_PW' => 'admin']);
        $client->request('GET', '/admin/data/restricted');

        $this->assertResponseStatusCodeSame(403);
    }

    #[PHPUnit\Test]
    public function sourceRoleReplacesTheGlobalRole(): void
    {
        $client = static::createClient([], ['PHP_AUTH_USER' => 'test_viewer', 'PHP_AUTH_PW' => 'test']);
        $client->request('GET', '/admin/data/restricted');

        $this->assertResponseIsSuccessful();
    }

    #[PHPUnit\Test]
    public function disabledShowIsForbiddenAndNotLinked(): void
    {
        $client = static::createClient([], ['PHP_AUTH_USER' => 'test_viewer', 'PHP_AUTH_PW' => 'test']);
        $client->request('GET', '/admin/data/restricted');
        $this->assertStringNotContainsString('href="/admin/data/restricted/1"', (string) $client->getResponse()->getContent());

        $client->request('GET', '/admin/data/restricted/1');
        $this->assertResponseStatusCodeSame(403);
    }
}
