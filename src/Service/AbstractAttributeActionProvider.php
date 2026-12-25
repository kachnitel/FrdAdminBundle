<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Service;

use Kachnitel\AdminBundle\Attribute\AdminAction;
use Kachnitel\AdminBundle\ValueObject\BatchAction;
use Kachnitel\AdminBundle\ValueObject\RowAction;

/**
 * Shared base for the providers that turn #[AdminAction] attributes into action value objects.
 *
 * Subclasses decide which attributes they handle and what each one is mapped to.
 *
 * @template T of RowAction|BatchAction
 */
abstract class AbstractAttributeActionProvider
{
    /** @var array<class-string, list<AdminAction>> */
    private array $attributeCache = [];

    /** @var array<class-string, list<T>> */
    private array $actionsCache = [];

    protected readonly AdminActionMapper $mapper;

    public function __construct(?AdminActionMapper $mapper = null)
    {
        $this->mapper = $mapper ?? new AdminActionMapper();
    }

    /**
     * Whether the class declares at least one action this provider handles.
     *
     * @param class-string $entityClass
     */
    public function supports(string $entityClass): bool
    {
        return $this->getAdminActions($entityClass) !== [];
    }

    /**
     * @param class-string $entityClass
     * @return list<T>
     */
    public function getActions(string $entityClass): array
    {
        return $this->actionsCache[$entityClass]
            ??= array_map($this->map(...), $this->getAdminActions($entityClass));
    }

    public function getPriority(): int
    {
        return 50;
    }

    /**
     * Whether this provider handles the given attribute.
     */
    abstract protected function accepts(AdminAction $action): bool;

    /**
     * @return T
     */
    abstract protected function map(AdminAction $action): RowAction|BatchAction;

    /**
     * The accepted attributes of a class, in declaration order. Empty for a missing class.
     *
     * @param class-string $entityClass
     * @return list<AdminAction>
     */
    protected function getAdminActions(string $entityClass): array
    {
        if (isset($this->attributeCache[$entityClass])) {
            return $this->attributeCache[$entityClass];
        }

        try {
            $attributes = (new \ReflectionClass($entityClass))->getAttributes(AdminAction::class);
        } catch (\ReflectionException) {
            $attributes = [];
        }

        $adminActions = array_map(
            static fn (\ReflectionAttribute $attribute): AdminAction => $attribute->newInstance(),
            $attributes,
        );

        return $this->attributeCache[$entityClass] = array_values(array_filter($adminActions, $this->accepts(...)));
    }
}
