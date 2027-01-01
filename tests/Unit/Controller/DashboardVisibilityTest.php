<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Controller;

use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\Controller\DataSourceController;
use Kachnitel\AdminBundle\DataSource\DashboardAwareDataSourceInterface;
use Kachnitel\AdminBundle\DataSource\DataSourceRegistry;
use Kachnitel\AdminBundle\Service\AdminTemplateResolver;
use Kachnitel\AdminBundle\Service\EntityDiscoveryService;
use Kachnitel\AdminBundle\Tests\Fixtures\StubDataSource;
use Kachnitel\AdminBundle\Utils\Text;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Twig\Environment;

#[PHPUnit\CoversClass(DataSourceController::class)]
#[PHPUnit\UsesClass(Admin::class)]
#[PHPUnit\UsesMethod(Text::class, 'slugify')]
#[PHPUnit\Group('dashboard-visibility')]
final class DashboardVisibilityTest extends TestCase
{
    #[PHPUnit\Test]
    public function attributeShowsOnDashboardByDefault(): void
    {
        $this->assertTrue((new Admin())->isShowOnDashboard());
        $this->assertFalse((new Admin(showOnDashboard: false))->isShowOnDashboard());
    }

    #[PHPUnit\Test]
    public function dashboardOmitsHiddenEntitiesAndSources(): void
    {
        $discovery = $this->createStub(EntityDiscoveryService::class);
        $discovery->method('getAdminEntityShortNames')->willReturn(['Shown', 'Hidden']);
        $discovery->method('resolveEntityClass')->willReturnArgument(0);
        $discovery->method('getAdminAttribute')->willReturnCallback(
            static fn (string $class): Admin => new Admin(showOnDashboard: $class === 'Shown'),
        );

        $hidden = new class extends StubDataSource implements DashboardAwareDataSourceInterface {
            public function getIdentifier(): string { return 'hidden'; }

            public function isShownOnDashboard(): bool { return false; }
        };
        $registry = $this->createStub(DataSourceRegistry::class);
        $registry->method('all')->willReturn(['hidden' => $hidden]);

        $context = [];
        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturnCallback(static function (string $view, array $parameters) use (&$context): string {
            $context = $parameters;

            return '';
        });
        $container = new Container();
        $container->set('twig', $twig);

        $controller = new DataSourceController($discovery, $registry, $this->createStub(AdminTemplateResolver::class), '', null);
        $controller->setContainer($container);
        $controller->dashboard();

        $this->assertSame(['Shown'], array_column((array) $context['entities'], 'name'));
        $this->assertSame([], $context['dataSources']);
    }
}
