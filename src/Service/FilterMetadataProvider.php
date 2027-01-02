<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping as ORM;
use Kachnitel\AdminBundle\Attribute\ColumnFilter;
use Kachnitel\AdminBundle\Service\Traits\AssociationFilterConfigTrait;
use Kachnitel\AdminBundle\Service\Traits\FieldFilterConfigTrait;
use Kachnitel\AdminBundle\Utils\PropertyReflection;
use Kachnitel\AdminBundle\Utils\Text;
use ReflectionClass;
use ReflectionProperty;

/**
 * Provides filter metadata for entity properties.
 *
 * Automatically detects appropriate filter types from Doctrine metadata
 * and respects ColumnFilter attribute overrides.
 *
 * @internal
 */
class FilterMetadataProvider
{
    use FieldFilterConfigTrait;
    use AssociationFilterConfigTrait;

    public function __construct(
        private EntityManagerInterface $em,
    ) {}

    protected function getEntityManager(): EntityManagerInterface
    {
        return $this->em;
    }

    /**
     * Get filter metadata for all filterable columns of an entity.
     *
     * @param class-string $entityClass Full class name
     * @return array<string, array<string, mixed>> Map of property name => filter metadata
     */
    public function getFilters(string $entityClass): array
    {
        $metadata = $this->em->getClassMetadata($entityClass);
        $reflection = new ReflectionClass($entityClass);
        $filters = [];

        foreach ($metadata->getFieldNames() as $fieldName) {
            $this->addFilterIfEnabled($filters, PropertyReflection::get($reflection, $fieldName), $metadata, $fieldName);
        }

        foreach ($metadata->getAssociationNames() as $associationName) {
            $property = PropertyReflection::get($reflection, $associationName);

            // Collection associations require explicit ColumnFilter attribute
            if ($metadata->isCollectionValuedAssociation($associationName)) {
                if (!AttributeHelper::hasColumnFilterAttribute($entityClass, $associationName)) {
                    continue;
                }
            }

            $this->addFilterIfEnabled($filters, $property, $metadata, $associationName);
        }

        uasort($filters, fn(array $a, array $b): int => ($a['priority'] ?? 999) <=> ($b['priority'] ?? 999));

        return $filters;
    }

    /**
     * Get filter config for a single property of an entity.
     *
     * Returns null when the property does not exist, is not a Doctrine field/association,
     * or has filtering explicitly disabled via #[ColumnFilter(enabled: false)].
     * Returns a filter config array otherwise (using auto-detection when no attribute is present).
     *
     * Collection associations without an explicit #[ColumnFilter] attribute also return null
     * because they are opt-in only (same rule as getFilters()).
     *
     * @param class-string $entityClass
     * @return array<string, mixed>|null
     */
    public function getFilterForProperty(string $entityClass, string $property): ?array
    {
        $metadata = $this->em->getClassMetadata($entityClass);

        try {
            $propertyReflection = new ReflectionProperty($entityClass, $property);
        } catch (\ReflectionException) {
            return null;
        }

        if (!$metadata->hasField($property) && !$metadata->hasAssociation($property)) {
            return null;
        }

        // Collection associations are opt-in only — require explicit #[ColumnFilter]
        if ($metadata->isCollectionValuedAssociation($property)) {
            if (!AttributeHelper::hasColumnFilterAttribute($entityClass, $property)) {
                return null;
            }
        }

        return $this->getFilterConfig($propertyReflection, $metadata, $property);
    }

    /**
     * Add filter config to the filters array if enabled.
     *
     * @param array<string, array<string, mixed>> $filters
     * @param ORM\ClassMetadata<object> $metadata
     */
    private function addFilterIfEnabled(
        array &$filters,
        ReflectionProperty $property,
        ORM\ClassMetadata $metadata,
        string $propertyName
    ): void {
        $config = $this->getFilterConfig($property, $metadata, $propertyName);

        if ($config !== null && $config['enabled']) {
            $filters[$propertyName] = $config;
        }
    }

    /**
     * Get filter configuration for a specific property.
     *
     * @param ORM\ClassMetadata<object> $metadata
     * @return array<string, mixed>|null
     */
    private function getFilterConfig(
        ReflectionProperty $property,
        ORM\ClassMetadata $metadata,
        string $propertyName
    ): ?array {
        $attribute = $this->getColumnFilterAttribute($property);

        if ($attribute !== null && !$attribute->enabled) {
            return null;
        }

        $config = [
            'property' => $propertyName,
            'label' => ($attribute !== null && $attribute->label !== null) ? $attribute->label : Text::humanize($propertyName),
            'enabled' => true,
        ];

        $config = array_merge($config, $this->getTypeSpecificConfig($metadata, $propertyName, $property, $attribute));

        if ($attribute !== null) {
            $config = $this->applyAttributeOverrides($config, $attribute, $property, $metadata, $propertyName);
        }

        return $config;
    }

    /**
     * Get the ColumnFilter attribute instance if present.
     */
    private function getColumnFilterAttribute(ReflectionProperty $property): ?ColumnFilter
    {
        return AttributeHelper::getColumnFilterAttribute(
            $property->getDeclaringClass()->getName(),
            $property->getName(),
        );
    }

    /**
     * Get type-specific filter configuration based on property type.
     *
     * @param ORM\ClassMetadata<object> $metadata
     * @return array<string, mixed>
     */
    private function getTypeSpecificConfig(
        ORM\ClassMetadata $metadata,
        string $propertyName,
        ReflectionProperty $property,
        ?ColumnFilter $attribute
    ): array {
        if (!$metadata->hasAssociation($propertyName)) {
            return $this->getFieldFilterConfig($metadata, $propertyName, $property, $attribute);
        }

        return $this->getAssociationFilterConfig($metadata, $propertyName, $attribute);
    }

    /**
     * Apply ColumnFilter attribute overrides to the configuration.
     *
     * @param array<string, mixed> $config
     * @param ORM\ClassMetadata<object> $metadata
     * @return array<string, mixed>
     */
    private function applyAttributeOverrides(
        array $config,
        ColumnFilter $attribute,
        ReflectionProperty $property,
        ORM\ClassMetadata $metadata,
        string $propertyName
    ): array {
        if ($attribute->type !== null) {
            $config['type'] = $attribute->type;
            $config = $this->applyTypeSpecificOverrides($config, $attribute, $property, $metadata, $propertyName);
        }

        if ($attribute->operator !== null) {
            $config['operator'] = $attribute->operator;
        }

        if ($attribute->placeholder !== null) {
            $config['placeholder'] = $attribute->placeholder;
        }

        if ($attribute->priority !== null) {
            $config['priority'] = $attribute->priority;
        }

        return $config;
    }

    /**
     * Apply type-specific configuration overrides when type is manually set.
     *
     * @param array<string, mixed> $config
     * @param ORM\ClassMetadata<object> $metadata
     * @return array<string, mixed>
     */
    private function applyTypeSpecificOverrides(
        array $config,
        ColumnFilter $attribute,
        ReflectionProperty $property,
        ORM\ClassMetadata $metadata,
        string $propertyName
    ): array {
        if ($attribute->type === ColumnFilter::TYPE_ENUM && !isset($config['enumClass'])) {
            $enumClass = $this->getEnumClass($property);
            if ($enumClass !== null) {
                $config['enumClass'] = $enumClass;
            }
        }

        $isAssociationType = in_array($attribute->type, [ColumnFilter::TYPE_RELATION, ColumnFilter::TYPE_COLLECTION], true);
        if ($isAssociationType && !isset($config['targetEntity']) && $metadata->hasAssociation($propertyName)) {
            $config = array_merge($config, $this->getAssociationFilterConfig($metadata, $propertyName, $attribute));
        }

        return $config;
    }
}
