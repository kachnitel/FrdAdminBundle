<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Twig\Components;

use Symfony\UX\TwigComponent\Attribute\PreMount;
use Kachnitel\AdminBundle\Utils\EntityId;
use Doctrine\ORM\EntityManagerInterface;
use Kachnitel\AdminBundle\Form\DynamicFormOptionsFactory;
use Kachnitel\AdminBundle\Security\AdminEntityVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

/**
 * Generic live form component for admin edit and new entity pages.
 *
 * Composes AdminFormComponentTrait and AdminFormSaveTrait rather than
 * extending — see docs/FORMS.md, "Why composition, not inheritance".
 *
 * When `formTypeClass` is `DynamicEntityFormType::class`, the component
 * automatically passes the required `entity_class` and `is_root: true`
 * options so that collection associations are included in the top-level
 * form.
 *
 * Implements ObjectAuthorizedFormInterface so object-level authorization
 * (see docs/OBJECT_AUTHORIZATION.md) is enforced by
 * AdminFormComponentTrait::doSubmitForm() on every save — including a
 * fully-overridden save(), which is why the check isn't in save() itself.
 *
 * @see \Kachnitel\AdminBundle\Controller\AbstractAdminController
 * @see docs/DYNAMIC_FORM_COLLECTIONS.md
 * @see AdminFormComponentTrait
 * @see AdminFormSaveTrait
 * @see ObjectAuthorizedFormInterface
 *
 * @template TData of object|null
 * @implements AdminFormComponentInterface<TData>
 */
#[AsLiveComponent(name: 'K:Admin:EntityForm', template: '@KachnitelAdmin/components/AdminEntityForm.html.twig')]
class AdminEntityForm extends AbstractController implements AdminFormComponentInterface, ObjectAuthorizedFormInterface
{
    /** @use AdminFormComponentTrait<TData> */
    use AdminFormComponentTrait;
    use AdminFormSaveTrait;

    /**
     * Entity primary key. Null for new entities.
     *
     * Native mixed because LiveProp does not support union types.
     *
     * @var int|string|null
     */
    #[LiveProp]
    public mixed $entityId = null;

    /**
     * Templates pass entity.id, which is an object for UUID and ULID entities.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    #[PreMount]
    public function normalizeEntityId(array $data): array
    {
        if (($data['entityId'] ?? null) instanceof \Stringable) {
            $data['entityId'] = (string) $data['entityId'];
        }

        return $data;
    }

    public function __construct(protected readonly EntityManagerInterface $em) {}

    /**
     * ADMIN_NEW when this component was mounted without an entityId,
     * ADMIN_EDIT otherwise. Read at the point doSubmitForm() calls it —
     * i.e. before save()'s own post-persist entityId reassignment for a
     * freshly-created entity — so this always reflects what the save is
     * actually authorizing: creating a new row, or editing an existing one.
     */
    public function getObjectAuthorizationAttribute(): string
    {
        return $this->entityId === null ? AdminEntityVoter::ADMIN_NEW : AdminEntityVoter::ADMIN_EDIT;
    }

    /**
     * Build the Symfony form bound to the entity.
     *
     * Options come from DynamicFormOptionsFactory: for DynamicEntityFormType the
     * required `entity_class` and `is_root: true` are added automatically.
     *
    * @return FormInterface<TData>
     */
    public function instantiateForm(): FormInterface
    {
        /** @var class-string $entityClassName */
        $entityClassName = $this->entityClass;

        $entity = $this->entityId !== null
            ? $this->findExistingEntity($entityClassName, $this->entityId)
            : null;

        /** @var class-string<FormTypeInterface<object>> $formTypeClass */
        $formTypeClass = $this->formTypeClass;

        $options = DynamicFormOptionsFactory::buildOptions($formTypeClass, $entityClassName, $entity);

        /** @var FormInterface<TData> */
        return $this->createForm($formTypeClass, $entity, $options);
    }

    /** @param class-string $entityClass */
    private function findExistingEntity(string $entityClass, int|string $id): ?object
    {
        $lookupId = EntityId::coerce($this->em->getClassMetadata($entityClass), $id);

        return $lookupId === null ? null : $this->em->find($entityClass, $lookupId);
    }
}
