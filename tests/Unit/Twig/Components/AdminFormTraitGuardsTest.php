<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Twig\Components;

use Doctrine\ORM\EntityManagerInterface;
use Kachnitel\AdminBundle\Security\ObjectAuthorizationChecker;
use Kachnitel\AdminBundle\Twig\Components\AdminEntityForm;
use Kachnitel\AdminBundle\Twig\Components\AdminFormComponentTrait;
use Kachnitel\AdminBundle\Twig\Components\ObjectAuthorizedFormInterface;
use Kachnitel\AdminBundle\Twig\Runtime\AdminRouteRuntime;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Guard clauses of the form component traits that container-built components
 * never reach: missing setter injection, non-object form data, and an edit
 * route that cannot be generated.
 */
#[PHPUnit\Group('form-component-guards')]
final class AdminFormTraitGuardsTest extends TestCase
{
    // ── AdminFormComponentTrait::doSubmitForm() ────────────────────────────────

    #[PHPUnit\Test]
    public function submittingWithoutAnAuthorizationCheckerExplainsTheMissingSetter(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('setObjectAuthorizationChecker()');

        (new ScalarDataFormComponent())->doSubmitForm();
    }

    #[PHPUnit\Test]
    public function formDataThatIsNotAnObjectIsNotAuthorized(): void
    {
        $checker = $this->createMock(ObjectAuthorizationChecker::class);
        $checker->expects($this->never())->method('denyAccessUnlessGranted');

        $component = new ScalarDataFormComponent();
        $component->setObjectAuthorizationChecker($checker);
        $component->doSubmitForm();
    }

    // ── AdminFormSaveTrait::buildCreateRedirect() ──────────────────────────────

    #[PHPUnit\Test]
    public function redirectingWithoutARouteRuntimeExplainsTheMissingSetter(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('setAdminRouteRuntime()');

        $this->buildCreateRedirect($this->entityForm());
    }

    #[PHPUnit\Test]
    public function noRedirectWhenTheEditUrlCannotBeGenerated(): void
    {
        $routes = $this->createStub(AdminRouteRuntime::class);
        $routes->method('getPath')->willThrowException(new \RuntimeException('no edit route'));

        $form = $this->entityForm();
        $form->setAdminRouteRuntime($routes);

        self::assertNull($this->buildCreateRedirect($form));
    }

    /**
     * @return AdminEntityForm<object|null>
     */
    private function entityForm(): AdminEntityForm
    {
        /** @var AdminEntityForm<object|null> $form */
        $form = new AdminEntityForm($this->createStub(EntityManagerInterface::class));

        return $form;
    }

    /**
     * @param AdminEntityForm<object|null> $form
     */
    private function buildCreateRedirect(AdminEntityForm $form): ?RedirectResponse
    {
        $response = (new \ReflectionMethod($form, 'buildCreateRedirect'))->invoke($form, new \stdClass());
        self::assertTrue($response === null || $response instanceof RedirectResponse);

        return $response;
    }
}

/**
 * A form component whose form is not bound to any entity.
 */
final class ScalarDataFormComponent implements ObjectAuthorizedFormInterface
{
    /** @use AdminFormComponentTrait<object|null> */
    use AdminFormComponentTrait;

    public function getObjectAuthorizationAttribute(): string
    {
        return 'ADMIN_EDIT';
    }

    /**
     * @return FormInterface<object|null>
     */
    protected function instantiateForm(): FormInterface
    {
        /** @var FormInterface<object|null> $form */
        $form = Forms::createFormFactory()->create(FormType::class);

        return $form;
    }
}
