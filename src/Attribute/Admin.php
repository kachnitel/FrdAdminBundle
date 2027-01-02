<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Attribute;

use Attribute;
use PHPMD\Attribute\SuppressWarnings;
use PHPMD\Rule\Design\ExcessiveParameterList;

/**
 * Marks an entity as manageable by the admin bundle.
 *
 * For per-column role-based visibility, @see ColumnPermission
 * For user-toggleable column visibility, use enableColumnVisibility: true
 * For inline editing in list views, use enableInlineEdit: true
 * For archive/soft-delete filtering, use archiveExpression: 'item.getFieldName()'
 * For custom index/show/edit/new page templates, use templates: ['show' => '...']
 */
#[Attribute(Attribute::TARGET_CLASS)]
class Admin
{
    /**
     * @param string|null $label Display label for this entity (defaults to class name)
     * @param string|null $icon Icon shown on the dashboard card — a plain string (emoji by default) rendered via components/_Icon.html.twig
     * @param string|null $formType Custom form type class for create/edit forms
     * @param string|null $formComponent Custom form component for create/edit forms (overrides formType)
     * @param bool $enableFilters Enable column filtering in list view
     * @param bool|null $enableBatchActions true adds the built-in bulk delete; false hides all batch actions;
     *                                     unset shows only configured ones (#[AdminAction], archive, providers)
     * @param bool $enableColumnVisibility Enable column show/hide toggle in list view
     * @param bool $enableInlineEdit Enable per-field inline editing in the list view.
     *   Defaults to false — opt in per entity. Individual columns can be further
     *   controlled with #[AdminColumn(editable: true|false|'expr')].
     * @param array<string>|null $columns Explicit list of columns for the list view
     *   (null = auto-detect). Does not affect the show page or forms.
     * @param array<string>|null $excludeColumns Columns to leave out when auto-detecting (ignored
     *   by the list when $columns is set). Always left off the show page, and off generated
     *   forms unless the property has #[AdminColumn(editable: true)].
     * @param array<string>|null $filterableColumns Columns that can be filtered (null = all visible)
     * @param array<string, string|false>|null $permissions Per-action permission requirements.
     *   A role string requires that role. `false` disables the action for everyone,
     *   regardless of role or `kachnitel_admin.required_role`.
     * @param int|null $itemsPerPage Default items per page (null = use global default)
     * @param string|null $sortBy Default sort column (null = 'id')
     * @param string|null $sortDirection Default sort direction 'ASC' or 'DESC' (null = 'DESC')
     * @param string|null $archiveExpression ExpressionLanguage expression evaluated against
     *   the entity to determine whether it is archived (e.g. 'item.isArchived()',
     *   'item.getDeletedAt()').
     *   Overrides the global `kachnitel_admin.archive.expression` YAML setting for this entity.
     *   Must use a simple `item.getFieldName()` or `item.isFieldName()` call for the
     *   DB-level hide condition to work. The `entity.` prefix is also supported.
     * @param string|null $archiveRole Role required to see and use the archive toggle.
     *   Overrides the global `kachnitel_admin.archive.role` for this entity.
     *   Null means any authenticated user can toggle (default).
     * @param bool $archiveDisabled Set true to disable archive filtering for this entity even
     *   when a global `kachnitel_admin.archive.expression` is configured.
     * @param bool $enableObjectAuth Run object-subject authorization checks
     *   (via ObjectAuthorizationChecker) on show/edit/new/delete/archive/unarchive, in
     *   addition to the class-level AdminEntityVoter checks. Defaults to false — opt in
     *   per entity. Requires an application-registered Symfony voter whose supports()
     *   accepts the entity instance as subject; without one, every request for this
     *   entity is denied once this flag is true. See docs/OBJECT_AUTHORIZATION.md.
     * @param array<string, string>|null $templates Page template overrides keyed by
     *   `index|show|edit|new`, e.g. ['show' => 'admin/product/show.html.twig']. Takes priority
     *   over the `views/` convention path. A listed template that does not exist throws.
     *   Templates should extend the bundle default and override the `content` block.
     *   See docs/TEMPLATE_OVERRIDES.md.
     * @param bool $showOnDashboard Set false to leave this entity off the dashboard.
     *   Its pages stay reachable; use $permissions to restrict access.
     */
    #[SuppressWarnings(ExcessiveParameterList::class)]
    public function __construct(
        private ?string $label = null,
        private ?string $icon = null,
        private ?string $formType = null,
        private ?string $formComponent = null,
        private bool $enableFilters = true,
        private ?bool $enableBatchActions = null,
        private bool $enableColumnVisibility = false,
        private bool $enableInlineEdit = false,
        private ?array $columns = null,
        private ?array $excludeColumns = null,
        private ?array $filterableColumns = null,
        private ?array $permissions = null,
        private ?int $itemsPerPage = null,
        private ?string $sortBy = null,
        private ?string $sortDirection = null,
        private ?string $archiveExpression = null,
        private ?string $archiveRole = null,
        private bool $archiveDisabled = false,
        private bool $enableObjectAuth = false,
        private ?array $templates = null,
        private bool $showOnDashboard = true,
    ) {}

    public function isShowOnDashboard(): bool
    {
        return $this->showOnDashboard;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function getFormType(): ?string
    {
        return $this->formType;
    }

    public function isEnableFilters(): bool
    {
        return $this->enableFilters;
    }

    public function isEnableBatchActions(): bool
    {
        return $this->enableBatchActions === true;
    }

    /** True only for an explicit enableBatchActions: false. */
    public function isBatchActionsDisabled(): bool
    {
        return $this->enableBatchActions === false;
    }

    public function isEnableColumnVisibility(): bool
    {
        return $this->enableColumnVisibility;
    }

    public function isEnableInlineEdit(): bool
    {
        return $this->enableInlineEdit;
    }

    public function isEnableObjectAuth(): bool
    {
        return $this->enableObjectAuth;
    }

    /**
     * @return array<string>|null
     */
    public function getColumns(): ?array
    {
        return $this->columns;
    }

    /**
     * @return array<string>|null
     */
    public function getExcludeColumns(): ?array
    {
        return $this->excludeColumns;
    }

    /**
     * @return array<string>|null
     */
    public function getFilterableColumns(): ?array
    {
        return $this->filterableColumns;
    }

    /**
     * @return array<string, string|false>|null
     */
    public function getPermissions(): ?array
    {
        return $this->permissions;
    }

    public function getItemsPerPage(): ?int
    {
        return $this->itemsPerPage;
    }

    public function getSortBy(): ?string
    {
        return $this->sortBy;
    }

    public function getSortDirection(): ?string
    {
        return $this->sortDirection;
    }

    public function getPermissionForAction(string $action): ?string
    {
        $permission = $this->permissions[$action] ?? null;

        return is_string($permission) ? $permission : null;
    }

    public function isActionDisabled(string $action): bool
    {
        return ($this->permissions[$action] ?? null) === false;
    }

    public function getFormComponent(): ?string
    {
        return $this->formComponent;
    }

    public function getArchiveExpression(): ?string
    {
        return $this->archiveExpression;
    }

    public function getArchiveRole(): ?string
    {
        return $this->archiveRole;
    }

    public function isArchiveDisabled(): bool
    {
        return $this->archiveDisabled;
    }

    /**
     * @return array<string, string>|null
     */
    public function getTemplates(): ?array
    {
        return $this->templates;
    }

    /**
     * Explicit page template for an action (index|show|edit|new), or null when not configured.
     */
    public function getTemplateForAction(string $action): ?string
    {
        $template = $this->templates[$action] ?? null;

        return is_string($template) && $template !== '' ? $template : null;
    }
}
