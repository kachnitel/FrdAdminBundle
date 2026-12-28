<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Kachnitel\AdminBundle\Controller\AbstractAdminController;
use Kachnitel\AdminBundle\Tests\Fixtures\PermissiveObjectAuthorizationChecker;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\DependencyInjection\Container;
use Doctrine\ORM\EntityRepository;

/**
 * Unit tests for AbstractAdminController configuration and utility methods.
 *
 * Note: Protected methods (doIndex, doNew, etc.) are tested via functional tests
 * with a concrete controller implementation. This class tests public configuration
 * methods and inherited behavior.
 */
final class AbstractAdminControllerTest extends TestCase
{
    /**
     * Test a concrete implementation of AbstractAdminController
     */
    private ConcreteAdminController $controller;

    protected function setUp(): void
    {
        $this->controller = new ConcreteAdminController(
            $this->createStub(EntityManagerInterface::class),
            new PermissiveObjectAuthorizationChecker(),
        );
    }

    #[PHPUnit\Test]
    public function getRoutePrefix(): void
    {
        $prefix = $this->controller->getRoutePrefix();
        $this->assertSame('app_entity', $prefix);
    }

    #[PHPUnit\Test]
    public function getEntityNamespace(): void
    {
        $namespace = $this->controller->getEntityNamespace();
        $this->assertSame('App\\Entity\\', $namespace);
    }

    #[PHPUnit\Test]
    public function getFormNamespace(): void
    {
        $namespace = $this->controller->getFormNamespace();
        $this->assertSame('App\\Form\\', $namespace);
    }

    #[PHPUnit\Test]
    public function getFormSuffix(): void
    {
        $suffix = $this->controller->getFormSuffix();
        $this->assertSame('FormType', $suffix);
    }

    #[PHPUnit\Test]
    public function getFormTypeBuildsCorrectClassName(): void
    {
        $formType = $this->controller->getFormType('Product');
        $this->assertSame('App\\Form\\ProductFormType', $formType);
    }

    #[PHPUnit\Test]
    public function getIndexTemplate(): void
    {
        $template = $this->controller->getIndexTemplate('Product');
        $this->assertSame('@KachnitelAdmin/admin/index.html.twig', $template);
    }

    #[PHPUnit\Test]
    public function getShowTemplate(): void
    {
        $template = $this->controller->getShowTemplate('Product');
        $this->assertSame('@KachnitelAdmin/admin/show.html.twig', $template);
    }

    #[PHPUnit\Test]
    public function getEditTemplate(): void
    {
        $template = $this->controller->getEditTemplate('Product');
        $this->assertSame('@KachnitelAdmin/admin/edit.html.twig', $template);
    }

    #[PHPUnit\Test]
    public function getNewTemplate(): void
    {
        $template = $this->controller->getNewTemplate('Product');
        $this->assertSame('@KachnitelAdmin/admin/new.html.twig', $template);
    }

    #[PHPUnit\Test]
    public function classNameToSlugConversion(): void
    {
        // Test slug conversion logic used in controller
        $classNames = [
            'Product' => 'product',
            'WorkStation' => 'work-station',
            'MyComplexEntity' => 'my-complex-entity',
            'A' => 'a',
            'ABC' => 'a-b-c',
        ];

        foreach ($classNames as $class => $expectedSlug) {
            $slug = strtolower(preg_replace('/[A-Z]/', '-$0', lcfirst($class))); // @phpstan-ignore argument.type
            $this->assertSame($expectedSlug, $slug, "Failed for class: $class");
        }
    }

    #[PHPUnit\Test]
    public function formComponentDefaultsToTheGenericEntityForm(): void
    {
        $method = new \ReflectionMethod($this->controller, 'getFormComponentName');

        $this->assertSame('K:Admin:EntityForm', $method->invoke($this->controller, 'Product'));
    }

    #[PHPUnit\Test]
    public function indexRendersEveryEntityOfASupportedClass(): void
    {
        $entities = [new \stdClass()];
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findAll')->willReturn($entities);
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('getRepository')->willReturn($repository);

        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())->method('render')
            ->with('@KachnitelAdmin/admin/index.html.twig', [
                'entities' => $entities,
                'entityClass' => 'Kachnitel\\AdminBundle\\Tests\\Fixtures\\TestEntity',
                'entityShortClass' => 'TestEntity',
            ])
            ->willReturn('<list>');
        $container = new Container();
        $container->set('twig', $twig);

        $controller = new FixtureAdminController($em, new PermissiveObjectAuthorizationChecker());
        $controller->setContainer($container);

        $this->assertSame('<list>', $this->index($controller, 'TestEntity')->getContent());
    }

    #[PHPUnit\Test]
    public function indexRejectsAnUnsupportedClass(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('Entity class Invoice is not supported');

        $this->index($this->controller, 'Invoice');
    }

    #[PHPUnit\Test]
    public function indexRejectsASupportedNameWithNoClass(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Class "App\\Entity\\Product" does not exist.');

        $this->index($this->controller, 'Product');
    }

    private function index(AbstractAdminController $controller, string $class): Response
    {
        $response = (new \ReflectionMethod($controller, 'doIndex'))->invoke($controller, $class);
        $this->assertInstanceOf(Response::class, $response);

        return $response;
    }
}

/**
 * Concrete implementation for testing AbstractAdminController
 */
class ConcreteAdminController extends AbstractAdminController
{
    protected function getSupportedEntities(): array
    {
        return ['Product', 'Order', 'Customer'];
    }

    public function getRoutePrefix(): string
    {
        return parent::getRoutePrefix();
    }

    public function getEntityNamespace(): string
    {
        return parent::getEntityNamespace();
    }

    public function getFormNamespace(): string
    {
        return parent::getFormNamespace();
    }

    public function getFormSuffix(): string
    {
        return parent::getFormSuffix();
    }

    public function getFormType(string $class): string
    {
        return parent::getFormType($class);
    }

    public function getIndexTemplate(string $class): string
    {
        return parent::getIndexTemplate($class);
    }

    public function getShowTemplate(string $class): string
    {
        return parent::getShowTemplate($class);
    }

    public function getEditTemplate(string $class): string
    {
        return parent::getEditTemplate($class);
    }

    public function getNewTemplate(string $class): string
    {
        return parent::getNewTemplate($class);
    }
}

/**
 * A controller whose entity namespace points at real classes.
 */
class FixtureAdminController extends AbstractAdminController
{
    protected function getSupportedEntities(): array
    {
        return ['TestEntity'];
    }

    public function getEntityNamespace(): string
    {
        return 'Kachnitel\\AdminBundle\\Tests\\Fixtures\\';
    }
}
