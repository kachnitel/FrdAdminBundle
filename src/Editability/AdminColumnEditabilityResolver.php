<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Editability;

use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\Attribute\AdminColumn;
use Kachnitel\AdminBundle\Security\AdminEntityVoter;
use Kachnitel\AdminBundle\Service\AttributeHelper;
use Kachnitel\AdminBundle\Service\ColumnPermissionService;
use Kachnitel\DynamicFormBundle\Editability\FieldEditabilityResolverInterface;
use PHPMD\Attribute\SuppressWarnings;
use PHPMD\Rule\UnusedFormalParameter;

/**
 * Admin-bundle's implementation of kachnitel/dynamic-form-bundle's
 * FieldEditabilityResolverInterface.
 *
 * Reads #[AdminColumn(editable: ...)] to decide which fields DynamicEntityFormType
 * includes on the auto-generated New/Edit form. Bound to the interface via a
 * services.yaml alias, exactly as AdminEditabilityResolver (this class's sibling,
 * below) is bound to kachnitel/entity-components-bundle's own
 * EditabilityResolverInterface for the list-view inline-edit feature.
 *
 * ## This is deliberately NOT the same precedence as AdminEditabilityResolver
 *
 * AdminEditabilityResolver falls back to #[Admin(enableInlineEdit: ...)] when a
 * property has no #[AdminColumn] override — inline editing is an opt-in feature,
 * off by default. Form generation is not opt-in: a property with no #[AdminColumn]
 * attribute at all must still appear on the New/Edit form. enableInlineEdit only
 * concerns the list view's pencil-icon editor and has no bearing on the form page.
 * If this resolver ever started consulting it, every entity without
 * enableInlineEdit: true would lose every field from its auto-generated form.
 * The only thing read from #[Admin] here is excludeColumns; columns affects the list only.
 *
 * ## Visibility vs editability
 *
 * #[Admin(excludeColumns)] and a denied #[ColumnPermission] ADMIN_SHOW remove a field.
 * #[AdminColumn(editable: true)] keeps an excluded property on the form (but never
 * overrides the permission); no other editable value removes or restores a field.
 * For visible fields, editable decides whether they can be changed (see isReadOnly()):
 *
 *   1. No #[AdminColumn] attribute  → editable (permissive default)
 *   2. editable: false              → read-only (rendered disabled)
 *   3. editable: 'expression' or DI tuple → read-only when it evaluates to false
 *   4. editable: true               → editable
 *
 * ## Column permissions (#[ColumnPermission])
 *
 * Combined with the above (either one makes a visible field read-only):
 *
 *   ADMIN_SHOW denied                 → canShow() false, isExplicitOverride() false
 *                                        (field is not on the form at all)
 *   ADMIN_SHOW ok, ADMIN_EDIT denied  → canShow() true, isReadOnly() true
 *                                        (rendered disabled; submitted data is ignored)
 *
 * ## Column permissions (#[ColumnPermission])
 *
 * Applied after the #[AdminColumn] precedence above, so `editable: false` still wins:
 *
 *   ADMIN_SHOW denied                 → canEdit() false, isExplicitOverride() false
 *                                        (field is not on the form at all)
 *   ADMIN_SHOW ok, ADMIN_EDIT denied  → canEdit() true, isReadOnly() true
 *                                        (rendered disabled; submitted data is ignored)
 *
 * ## isExplicitOverride() precedence (checked in order)
 *
 * Consulted only to decide whether a structurally auto-skipped association
 * (inverse side / parent back-reference) should be added back into the form —
 * see FieldEditabilityResolverInterface's docblock. Must NOT fall back to any
 * entity-level default, unlike canShow().
 *
 *   1. No #[AdminColumn] attribute  → not overridden
 *   2. editable: false              → not overridden
 *   3. editable: true               → overridden (bypasses the auto-skip)
 *   4. editable: 'expression' or DI tuple → evaluate if $entity is available; if not,
 *                                            not overridden (yet)
 *
 * @see \Kachnitel\AdminBundle\Field\AdminEditabilityResolver the sibling resolver
 *      for list-view inline editing — same underlying attribute, different defaults
 */
final class AdminColumnEditabilityResolver implements FieldEditabilityResolverInterface
{
    public function __construct(
        private readonly AttributeHelper $attributeHelper,
        private readonly AdminColumnEditableEvaluator $editableEvaluator,
        private readonly ColumnPermissionService $columnPermissions,
    ) {}

    /**
     * @param class-string $entityClass
     */
    #[SuppressWarnings(UnusedFormalParameter::class)]
    public function canShow(string $entityClass, string $property, ?object $entity = null): bool
    {
        // #[AdminColumn(editable)] only decides whether a visible field can be changed,
        // see isReadOnly().
        if ($this->isExcluded($entityClass, $property)
            && $this->getAdminColumn($entityClass, $property)?->editable !== true
        ) {
            return false;
        }

        return $this->columnPermissions->canPerformAction($entityClass, $property, AdminEntityVoter::ADMIN_SHOW);
    }

    /**
     * @param class-string $entityClass
     */
    public function isExplicitOverride(string $entityClass, string $property, ?object $entity = null): bool
    {
        $column = $this->getAdminColumn($entityClass, $property);

        if ($column === null) {
            return false;
        }

        if (!$this->columnPermissions->canPerformAction($entityClass, $property, AdminEntityVoter::ADMIN_SHOW)) {
            return false;
        }

        if ($column->editable === true) {
            return true;
        }

        return $this->evaluateCondition($column->editable, $entity) ?? false;
    }

    /**
    * Show the value but don't let it change: ADMIN_EDIT denied, `editable: false`, or a
    * condition that evaluates to false for the bound entity.
     *
     * Only consulted by DynamicEntityFormType for fields canShow() accepted. With no
     * entity yet an expression can't be evaluated, so the field is built editable and
     * DynamicFormEditabilityListener drops it once a real entity is bound if the
     * expression turns out false (it can't disable an already-built field).
     *
     * @param class-string $entityClass
     */
    public function isReadOnly(string $entityClass, string $property, ?object $entity = null): bool
    {
        if (!$this->columnPermissions->canPerformAction($entityClass, $property, AdminEntityVoter::ADMIN_EDIT)) {
            return true;
        }

        $editable = $this->getAdminColumn($entityClass, $property)?->editable;

        $conditionResult = $this->evaluateCondition($editable, $entity);

        return $conditionResult !== null ? !$conditionResult : $editable === false;
    }

    /**
     * @param string|bool|array{0: class-string, 1: string}|null $editable
     */
    private function evaluateCondition(string|bool|array|null $editable, ?object $entity): ?bool
    {
        if ($entity === null) {
            return null;
        }

        if (is_string($editable) || is_array($editable)) {
            return $this->editableEvaluator->evaluate($editable, $entity);
        }

        return null;
    }

    /**
     * @param class-string $entityClass
     */
    private function isExcluded(string $entityClass, string $property): bool
    {
        $admin = $this->attributeHelper->getAttribute($entityClass, Admin::class);

        return in_array($property, $admin?->getExcludeColumns() ?? [], true);
    }

    /**
     * @param class-string $entityClass
     * @noinspection PhpUnhandledExceptionInspection
     */
    private function getAdminColumn(string $entityClass, string $property): ?AdminColumn
    {
        try {
            /** @var AdminColumn|null $attr */
            $attr = $this->attributeHelper->getPropertyAttribute($entityClass, $property, AdminColumn::class);

            return $attr;
        } catch (\Throwable) {
            // Property doesn't exist, class doesn't resolve, or any other
            // reflection failure — treat as "no attribute", matching
            // DynamicEntityFormType's original inline-reflection behaviour.
            return null;
        }
    }
}
