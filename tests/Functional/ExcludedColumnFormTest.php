<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Functional;

use Kachnitel\AdminBundle\Tests\Fixtures\ExcludedColumnFormEntity;
use Kachnitel\AdminBundle\Twig\Components\AdminEntityForm;
use Kachnitel\DynamicFormBundle\Form\DynamicEntityFormType;
use PHPUnit\Framework\Attributes as PHPUnit;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

/**
 * #[Admin(excludeColumns: [...])] must keep a column off the generated New/Edit form,
 * so that its value (e.g. a password hash) never reaches the page.
 */
#[PHPUnit\Group('exclude-columns')]
#[PHPUnit\Group('dynamic-form')]
final class ExcludedColumnFormTest extends ComponentTestCase
{
    private const HASH = 'stored-secret-hash-value';

    protected function setUp(): void
    {
        parent::setUp();

        $session = new Session(new MockArraySessionStorage());
        $request = new Request();
        $request->setSession($session);
        self::getContainer()->get('request_stack')->push($request);
    }

    #[PHPUnit\Test]
    public function excludedColumnValueIsNotRenderedByTheEditComponent(): void
    {
        $entity = $this->createEntity();

        $rendered = (string) $this->createLiveComponent(
            name: AdminEntityForm::class,
            data: [
                'entityClass'   => ExcludedColumnFormEntity::class,
                'entityId'      => $entity->getId(),
                'formTypeClass' => DynamicEntityFormType::class,
            ],
        )->render();

        $this->assertStringContainsString('Visible name', $rendered);
        $this->assertStringNotContainsString(self::HASH, $rendered);
        $this->assertStringNotContainsString('passwordHash', $rendered);
    }

    #[PHPUnit\Test]
    public function submittedValueForAnExcludedColumnIsNotWritten(): void
    {
        $entity = $this->createEntity();
        $form = $this->createForm($entity);

        $this->assertTrue($form->has('name'));
        $this->assertFalse($form->has('passwordHash'));

        $form->submit(['name' => 'Updated', 'passwordHash' => 'tampered']);

        $this->assertFalse($form->isValid());
        $this->assertSame(self::HASH, $entity->getPasswordHash());
    }

    private function createEntity(): ExcludedColumnFormEntity
    {
        $entity = (new ExcludedColumnFormEntity())
            ->setName('Visible name')
            ->setPasswordHash(self::HASH);
        $this->em->persist($entity);
        $this->em->flush();

        return $entity;
    }

    /** @return FormInterface<ExcludedColumnFormEntity> */
    private function createForm(ExcludedColumnFormEntity $entity): FormInterface
    {
        /** @var FormFactoryInterface $factory */
        $factory = self::getContainer()->get('form.factory');

        /** @var FormInterface<ExcludedColumnFormEntity> $form */
        $form = $factory->create(DynamicEntityFormType::class, $entity, [
            'entity_class'    => ExcludedColumnFormEntity::class,
            'data_class'      => ExcludedColumnFormEntity::class,
            'entity_instance' => $entity,
            'csrf_protection' => false,
        ]);

        return $form;
    }
}
