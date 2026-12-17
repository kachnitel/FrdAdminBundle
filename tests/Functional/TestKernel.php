<?php

namespace Kachnitel\AdminBundle\Tests\Functional;

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Kachnitel\AdminBundle\Controller\DataSourceController;
use Kachnitel\AdminBundle\Controller\GenericAdminController;
use Kachnitel\AdminBundle\KachnitelAdminBundle;
use Kachnitel\AdminBundle\Tests\Fixtures\TestDataSourceProvider;
use Kachnitel\DataSourceContracts\DataSourceProviderInterface;
use Kachnitel\DynamicFormBundle\KachnitelDynamicFormBundle;
use Kachnitel\EntityComponentsBundle\KachnitelEntityComponentsBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\UX\LiveComponent\LiveComponentBundle;
use Symfony\UX\StimulusBundle\StimulusBundle;
use Symfony\UX\TwigComponent\TwigComponentBundle;
use Symfony\WebpackEncoreBundle\WebpackEncoreBundle;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\UX\Autocomplete\AutocompleteBundle;

class TestKernel extends Kernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        return [
            // Core Symfony Bundles
            new FrameworkBundle(),
            new TwigBundle(),
            new DoctrineBundle(),
            new SecurityBundle(),

            // Symfony UX Dependencies
            new TwigComponentBundle(),
            new LiveComponentBundle(),
            new StimulusBundle(),
            new WebpackEncoreBundle(),
            new AutocompleteBundle(),

            new KachnitelEntityComponentsBundle(),
            new KachnitelDynamicFormBundle(),
            new KachnitelAdminBundle(),
        ];
    }

    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        $container->loadFromExtension('framework', [
            'secret' => 'test-secret',
            'test' => true,
            'router' => ['utf8' => true],
            'http_method_override' => false,
            'assets' => ['enabled' => true],
            'session' => [
                'storage_factory_id' => 'session.storage.factory.mock_file',
            ],
            'validation' => ['enabled' => true]
        ]);

        $container->loadFromExtension('twig', [
            'default_path' => '%kernel.project_dir%/templates',
            'paths' => [
                // Register targeted override fixtures; the generic component and fallback
                // preview should resolve to the bundle templates in tests.
                '%kernel.project_dir%/tests/templates/bundles/KachnitelAdminBundle' => 'KachnitelAdmin',
                // Register test templates for custom column template testing
                '%kernel.project_dir%/tests/templates' => '',
            ],
        ]);

        $container->loadFromExtension('webpack_encore', [
            'output_path' => '%kernel.project_dir%/public/build',
        ]);

        $ormConfig = [
            'naming_strategy' => 'doctrine.orm.naming_strategy.underscore_number_aware',
            'auto_mapping' => true,
            'mappings' => [
                'KachnitelAdminBundleTests' => [
                    'is_bundle' => false,
                    'type' => 'attribute',
                    'dir' => '%kernel.project_dir%/tests/Fixtures',
                    'prefix' => 'Kachnitel\\AdminBundle\\Tests\\Fixtures',
                ],
            ],
        ];

        // Doctrine-bundle 3.x removed proxy/ghost config options (they're no longer needed with ORM 3)
        // Detect doctrine-bundle 3.x by checking for EventListenerInterface which was removed in 3.0
        /** @disregard P1009 */
        $isDoctrineBundle3 = !interface_exists(\Doctrine\Bundle\DoctrineBundle\EventSubscriber\EventSubscriberInterface::class);

        if (!$isDoctrineBundle3) {
            // Doctrine-bundle 2.x: add proxy and lazy ghost options
            $ormConfig['auto_generate_proxy_classes'] = true;

            // Add lazy ghost options only if doctrine-bundle 2.13+ supports them
            if (class_exists(\Doctrine\Bundle\DoctrineBundle\Attribute\AsMiddleware::class)) {
                $ormConfig['enable_lazy_ghost_objects'] = true;
            }
        }

        $container->loadFromExtension('doctrine', [
            'dbal' => [
                // FIX: Use a file-based DB to persist across kernel reboots/connection closures
                'url' => 'sqlite:///%kernel.cache_dir%/test.db',
            ],
            'orm' => $ormConfig,
        ]);

        $container->loadFromExtension('security', [
            'password_hashers' => [
                'Symfony\\Component\\Security\\Core\\User\\PasswordAuthenticatedUserInterface' => 'plaintext',
            ],
            'providers' => [
                'test' => [
                    'memory' => [
                        'users' => [
                            'admin' => ['password' => 'admin', 'roles' => ['ROLE_ADMIN']],
                            'user' => ['password' => 'user', 'roles' => ['ROLE_USER']],
                            'editor' => ['password' => 'editor', 'roles' => ['ROLE_EDITOR']],
                            'test_viewer' => ['password' => 'test', 'roles' => ['ROLE_TEST_VIEW']],
                            'test_editor' => ['password' => 'test', 'roles' => ['ROLE_TEST_EDIT']],
                            // ColumnPermission fixtures: roles come from the logged-in user, which must be
                            // refreshable from this provider (KernelBrowser::loginUser / actingAs).
                            'hr' => ['password' => 'test', 'roles' => ['ROLE_HR']],
                            'hr_edit' => ['password' => 'test', 'roles' => ['ROLE_HR', 'ROLE_HR_EDIT']],
                        ],
                    ],
                ],
            ],
            'firewalls' => [
                'dev' => ['pattern' => '^/(_(profiler|wdt)|css|images|js)/', 'security' => false],
                'main' => [
                    'lazy' => true,
                    'provider' => 'test',
                ],
            ],
            'access_control' => [
                // Allow all in test environment by default
            ],
        ]);

        $container->loadFromExtension('twig_component', [
            'anonymous_template_directory' => 'components/',
            'defaults' => [
                'Kachnitel\\\\AdminBundle\\\\Twig\\\\Components\\\\' => 'components/',
            ],
        ]);

        $container->loadFromExtension('kachnitel_admin', [
            'entity_namespace' => 'Kachnitel\\AdminBundle\\Tests\\Fixtures\\',
            'form_namespace'   => 'Kachnitel\\AdminBundle\\Tests\\Fixtures\\',
        ]);

        // Register test data source provider for custom column template testing.
        // Tag uses the contracts FQCN to match DataSourceRegistry's AutowireIterator.
        $container->register(TestDataSourceProvider::class)
            ->setAutowired(true)
            ->setPublic(true)
            ->addTag(DataSourceProviderInterface::class);
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import(__DIR__ . '/../../vendor/symfony/ux-live-component/config/routes.php')
            ->prefix('/_components');

        // Keep generic admin routes available to route-dependent bundle templates in tests.
        $routes->import(GenericAdminController::class, 'attribute');
        $routes->import(DataSourceController::class, 'attribute');
    }

    public function getProjectDir(): string
    {
        return dirname(__DIR__, 2);
    }

    public function getCacheDir(): string
    {
        return ParatestCacheDir::resolve('cache');
    }

    public function getLogDir(): string
    {
        return ParatestCacheDir::resolve('logs');
    }
}
