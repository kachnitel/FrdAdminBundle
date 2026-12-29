<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Service;

use Kachnitel\DynamicFormBundle\Form\DynamicEntityFormType;
use Symfony\Component\Form\FormRegistryInterface;

/**
 * @internal
 */
class AdminFormTypeResolver
{
    public function __construct(
        private readonly EntityDiscoveryService $entityDiscovery,
        private readonly FormRegistryInterface $formRegistry,
        private readonly string $formNamespace,
        private readonly string $formSuffix,
        private readonly string $entityNamespace,
    ) {}

    public function isAvailable(string $entityShortName): bool
    {
        try {
            $entityClass = $this->entityDiscovery->resolveEntityClass($entityShortName, $this->entityNamespace);
        } catch (\Exception) {
            return $this->formRegistry->hasType(
                $this->formNamespace . $entityShortName . $this->formSuffix
            );
        }

        if ($entityClass === null) {
            return $this->formRegistry->hasType(
                $this->formNamespace . $entityShortName . $this->formSuffix
            );
        }

        $admin = $this->entityDiscovery->getAdminAttribute($entityClass);
        if ($admin?->getFormType() !== null) {
            return $this->formRegistry->hasType($admin->getFormType());
        }

        $conventionalType = $this->formNamespace . $entityShortName . $this->formSuffix;
        if ($this->formRegistry->hasType($conventionalType)) {
            return true;
        }

        return $this->formRegistry->hasType(DynamicEntityFormType::class);
    }

    public function resolve(string $entityShortName): string
    {
        $entityClass = $this->entityDiscovery->resolveEntityClass($entityShortName, $this->entityNamespace);

        if ($entityClass !== null) {
            $admin = $this->entityDiscovery->getAdminAttribute($entityClass);
            if ($admin?->getFormType() !== null) {
                return $admin->getFormType();
            }

            $conventionalType = $this->formNamespace . $entityShortName . $this->formSuffix;
            if ($this->formRegistry->hasType($conventionalType)) {
                return $conventionalType;
            }

            return DynamicEntityFormType::class;
        }

        return $this->formNamespace . $entityShortName . $this->formSuffix;
    }
}
