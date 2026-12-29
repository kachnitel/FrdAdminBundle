<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Form;

use Kachnitel\DynamicFormBundle\Form\DynamicEntityFormType;

/**
 * Builds the form options shared by the admin form LiveComponents.
 *
 * A stateless helper rather than a base class or trait — see docs/FORMS.md,
 * "Why composition, not inheritance".
 *
 * @see \Kachnitel\AdminBundle\Twig\Components\AdminEntityForm
 * @see \Kachnitel\AdminBundle\Twig\Components\InlineEntityForm
 *
 * @internal
 */
final class DynamicFormOptionsFactory
{
    /**
     * CSRF protection is always disabled at the form level — LiveComponent
     * handles its own request-level CSRF separately.
     *
     * The remaining options apply to DynamicEntityFormType only:
     *  - data_class is passed explicitly: it cannot be derived from entity_class
     *    via a lazy closure, because Symfony validates data_class against
     *    allowedTypes(['null', 'string']) before OptionsResolver fires closures.
     *  - is_root includes collection associations (ManyToMany, OneToMany) at the
     *    top level. Child forms created by LiveCollectionType receive false via
     *    entry_options, preventing infinite recursion in bidirectional relations.
     *  - entity_instance lets #[AdminColumn(editable: ...)] expressions be
     *    evaluated against the entity. Omitted when there is none, leaving the
     *    form type's null default.
     *
     * @param class-string $entityClass
     *
     * @return array<string, mixed>
     */
    public static function buildOptions(
        string $formTypeClass,
        string $entityClass,
        ?object $entity = null,
    ): array {
        $options = ['csrf_protection' => false];

        if ($formTypeClass !== DynamicEntityFormType::class) {
            return $options;
        }

        $options['entity_class'] = $entityClass;
        $options['data_class']   = $entityClass;
        $options['is_root']      = true;

        if ($entity !== null) {
            $options['entity_instance'] = $entity;
        }

        return $options;
    }
}
