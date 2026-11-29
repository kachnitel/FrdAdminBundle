<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Service;

use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\Service\AdminTemplateResolver;
use Kachnitel\AdminBundle\Service\EntityDiscoveryService;
use Kachnitel\DataSourceContracts\DataSourceInterface;
use Kachnitel\AdminBundle\DataSource\TemplateAwareDataSourceInterface;
use PHPMD\Attribute\SuppressWarnings;
use PHPMD\Rule\UnusedFormalParameter;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

#[PHPUnit\CoversClass(AdminTemplateResolver::class)]
#[PHPUnit\UsesClass(Admin::class)]
#[PHPUnit\Group('template-overrides')]
final class AdminTemplateResolverTest extends TestCase
{
    private const ENTITY = 'App\\Entity\\Product';

    private const VIEWS = '@KachnitelAdmin/admin/App/Entity/Product/views';

    /**
     * @param array<string, string> $templates Templates that "exist" in the Twig loader
     */
    private function resolver(array $templates = [], ?Admin $admin = null): AdminTemplateResolver
    {
        $discovery = $this->createStub(EntityDiscoveryService::class);
        $discovery->method('getAdminAttribute')->willReturn($admin);

        return new AdminTemplateResolver(new Environment(new ArrayLoader($templates)), $discovery);
    }

    /** @return \Iterator<string, array{string, string}> */
    public static function entityDefaults(): \Iterator
    {
        yield 'index' => ['index', '@KachnitelAdmin/admin/index_live.html.twig'];
        yield 'show' => ['show', '@KachnitelAdmin/admin/show.html.twig'];
        yield 'edit' => ['edit', '@KachnitelAdmin/admin/edit.html.twig'];
        yield 'new' => ['new', '@KachnitelAdmin/admin/new.html.twig'];
    }

    // ── Entities ───────────────────────────────────────────────────────────────

    #[PHPUnit\Test]
    #[PHPUnit\DataProvider('entityDefaults')]
    public function entityFallsBackToBundleDefault(string $action, string $expected): void
    {
        $this->assertSame($expected, $this->resolver()->resolveForEntity(self::ENTITY, $action));
    }

    #[SuppressWarnings(UnusedFormalParameter::class)]
    #[PHPUnit\Test]
    #[PHPUnit\DataProvider('entityDefaults')]
    public function conventionPathBeatsDefault(string $action, string $expected): void
    {
        $convention = self::VIEWS . '/' . $action . '.html.twig';
        $resolver = $this->resolver([$convention => 'x']);

        $this->assertSame($convention, $resolver->resolveForEntity(self::ENTITY, $action));
    }

    #[PHPUnit\Test]
    public function explicitAttributeBeatsConvention(): void
    {
        $resolver = $this->resolver(
            [
                self::VIEWS . '/show.html.twig' => 'convention',
                'admin/product/show.html.twig' => 'explicit',
            ],
            new Admin(templates: ['show' => 'admin/product/show.html.twig']),
        );

        $this->assertSame('admin/product/show.html.twig', $resolver->resolveForEntity(self::ENTITY, 'show'));
    }

    #[PHPUnit\Test]
    public function explicitTemplateOnlyAffectsItsOwnAction(): void
    {
        $resolver = $this->resolver(
            ['admin/product/show.html.twig' => 'explicit'],
            new Admin(templates: ['show' => 'admin/product/show.html.twig']),
        );

        $this->assertSame('@KachnitelAdmin/admin/edit.html.twig', $resolver->resolveForEntity(self::ENTITY, 'edit'));
    }

    #[PHPUnit\Test]
    public function missingExplicitTemplateThrows(): void
    {
        $resolver = $this->resolver([], new Admin(templates: ['show' => 'admin/missing.html.twig']));

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('admin/missing.html.twig');

        $resolver->resolveForEntity(self::ENTITY, 'show');
    }

    #[PHPUnit\Test]
    public function propertyTemplateNamedLikeAnActionDoesNotCollide(): void
    {
        // types/{FQCN}/show.html.twig renders a `show` PROPERTY; it must never be mistaken for the page.
        $resolver = $this->resolver(['@KachnitelAdmin/types/App/Entity/Product/show.html.twig' => 'property']);

        $this->assertSame('@KachnitelAdmin/admin/show.html.twig', $resolver->resolveForEntity(self::ENTITY, 'show'));
    }

    #[PHPUnit\Test]
    public function leadingBackslashInClassNameIsIgnored(): void
    {
        $convention = self::VIEWS . '/show.html.twig';
        $resolver = $this->resolver([$convention => 'x']);

        $this->assertSame($convention, $resolver->resolveForEntity('\\' . self::ENTITY, 'show'));
    }

    #[PHPUnit\Test]
    public function unknownEntityActionThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->resolver()->resolveForEntity(self::ENTITY, 'delete');
    }

    // ── Data sources ───────────────────────────────────────────────────────────

    #[PHPUnit\Test]
    public function dataSourceFallsBackToBundleDefaults(): void
    {
        $resolver = $this->resolver();

        $this->assertSame('@KachnitelAdmin/admin/datasource_index.html.twig', $resolver->resolveForDataSource('audit-log', 'index'));
        $this->assertSame('@KachnitelAdmin/admin/datasource_show.html.twig', $resolver->resolveForDataSource('audit-log', 'show'));
    }

    #[PHPUnit\Test]
    public function dataSourceConventionPathBeatsDefault(): void
    {
        $convention = '@KachnitelAdmin/admin/data/audit-log/views/index.html.twig';
        $resolver = $this->resolver([$convention => 'x']);

        $this->assertSame($convention, $resolver->resolveForDataSource('audit-log', 'index'));
    }

    #[PHPUnit\Test]
    public function templateAwareDataSourceBeatsConvention(): void
    {
        /** @var DataSourceInterface&TemplateAwareDataSourceInterface&Stub */
        $dataSource = $this->createStubForIntersectionOfInterfaces([
            DataSourceInterface::class,
            TemplateAwareDataSourceInterface::class,
        ]);
        $dataSource->method('getTemplates')->willReturn(['show' => 'admin/audit/show.html.twig']);

        $resolver = $this->resolver([
            '@KachnitelAdmin/admin/data/audit-log/views/show.html.twig' => 'convention',
            'admin/audit/show.html.twig' => 'explicit',
        ]);

        $this->assertSame('admin/audit/show.html.twig', $resolver->resolveForDataSource('audit-log', 'show', $dataSource));
    }

    #[PHPUnit\Test]
    public function templateAwareDataSourceMissingTemplateThrows(): void
    {
        /** @var DataSourceInterface&TemplateAwareDataSourceInterface&Stub */
        $dataSource = $this->createStubForIntersectionOfInterfaces([
            DataSourceInterface::class,
            TemplateAwareDataSourceInterface::class,
        ]);
        $dataSource->method('getTemplates')->willReturn(['index' => 'admin/missing.html.twig']);

        $this->expectException(\LogicException::class);

        $this->resolver()->resolveForDataSource('audit-log', 'index', $dataSource);
    }

    #[PHPUnit\Test]
    public function plainDataSourceIgnoresExplicitTier(): void
    {
        $resolver = $this->resolver();

        $this->assertSame(
            '@KachnitelAdmin/admin/datasource_show.html.twig',
            $resolver->resolveForDataSource('audit-log', 'show', $this->createStub(DataSourceInterface::class)),
        );
    }

    #[PHPUnit\Test]
    public function unsafeDataSourceIdSkipsConventionLookup(): void
    {
        $resolver = $this->resolver(['@KachnitelAdmin/admin/data/../x/views/index.html.twig' => 'x']);

        $this->assertSame(
            '@KachnitelAdmin/admin/datasource_index.html.twig',
            $resolver->resolveForDataSource('../x', 'index'),
        );
    }

    #[PHPUnit\Test]
    public function unknownDataSourceActionThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->resolver()->resolveForDataSource('audit-log', 'edit');
    }
}
