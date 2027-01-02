<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Service\Traits;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping as ORM;
use Kachnitel\AdminBundle\Attribute\ColumnFilter;
use Kachnitel\AdminBundle\Utils\EntityHelper;
use Kachnitel\AdminBundle\Utils\ObjectHelper;

/**
 * Handles filter configuration for associations (relations and collections).
 *
 * @internal
 */
trait AssociationFilterConfigTrait
{
    /**
     * Default searchable fields for common entity types.
     */
    private const DEFAULT_SEARCH_FIELDS = [
        'User' => ['name', 'email', 'firstName', 'lastName'],
        'Product' => ['name', 'sku', 'description'],
        'Order' => ['id', 'orderNumber', 'externalId'],
        'Customer' => ['name', 'email', 'phone', 'companyName'],
    ];

    /**
     * Get the entity manager instance.
     */
    abstract protected function getEntityManager(): EntityManagerInterface;

    /**
     * Get filter config for an association (relation or collection).
     *
     * @param ORM\ClassMetadata<object> $metadata
     * @return array<string, mixed>
     */
    private function getAssociationFilterConfig(
        ORM\ClassMetadata $metadata,
        string $associationName,
        ?ColumnFilter $attribute
    ): array {
        $isCollection = $metadata->isCollectionValuedAssociation($associationName);
        $target = $this->resolveAssociationTarget($metadata, $associationName);
        $searchFields = $this->resolveSearchFields($target['metadata'], $target['entityName'], $attribute);

        $config = [
            'type' => $isCollection ? ColumnFilter::TYPE_COLLECTION : ColumnFilter::TYPE_RELATION,
            'targetClass' => $target['class'],
            'targetEntity' => $target['entityName'],
            'searchFields' => $searchFields,
            'operator' => 'LIKE',
        ];

        if ($isCollection) {
            $config['excludeFromGlobalSearch'] = $attribute === null || $attribute->excludeFromGlobalSearch;
        }

        return $config;
    }

    /**
     * Resolve target class information for an association.
     *
     * @param ORM\ClassMetadata<object> $metadata
     * @return array{class: class-string, entityName: string, metadata: ORM\ClassMetadata<object>}
     */
    private function resolveAssociationTarget(ORM\ClassMetadata $metadata, string $associationName): array
    {
        $targetClass = $metadata->getAssociationTargetClass($associationName);

        return [
            'class' => $targetClass,
            'entityName' => ObjectHelper::getClassName($targetClass),
            'metadata' => $this->getEntityManager()->getClassMetadata($targetClass),
        ];
    }

    /**
     * Resolve and validate search fields for an association target.
     *
     * Supports dot-notation for nested relations, e.g. 'deep.label' means
     * join through the 'deep' association on the target entity and search on 'label'.
     *
     * @param ORM\ClassMetadata<object> $targetMetadata
     * @return list<string>
     */
    private function resolveSearchFields(
        ORM\ClassMetadata $targetMetadata,
        string $targetEntityName,
        ?ColumnFilter $attribute
    ): array {
        $requestedFields = $this->getRequestedSearchFields($targetEntityName, $attribute);
        $validFields = $this->validateSearchFields($requestedFields, $targetMetadata);

        return !empty($validFields) ? $validFields : $this->getAutoDetectedSearchFields($targetMetadata);
    }

    /**
     * Get requested search fields from attribute or defaults.
     *
     * @return array<string>
     */
    private function getRequestedSearchFields(string $targetEntityName, ?ColumnFilter $attribute): array
    {
        if ($attribute !== null && !empty($attribute->searchFields)) {
            return $attribute->searchFields;
        }

        return self::DEFAULT_SEARCH_FIELDS[$targetEntityName] ?? [];
    }

    /**
     * Validate that search fields exist in the target metadata.
     *
     * Accepts both direct fields ('name') and dot-notation nested paths ('deep.label').
     * For dot-notation, the first segment must be a valid association on the target entity
     * and the remaining path must be valid on the associated entity (recursively).
     *
     * @param array<string> $fields
     * @param ORM\ClassMetadata<object> $targetMetadata
     * @return list<string>
     */
    private function validateSearchFields(array $fields, ORM\ClassMetadata $targetMetadata): array
    {
        return array_values(array_filter(
            $fields,
            fn (string $field): bool => $this->isValidSearchField($field, $targetMetadata)
        ));
    }

    /**
     * Recursively validate a search field path against Doctrine metadata.
     *
     * Direct field:     'name'        — must exist as a field on targetMetadata
     * Nested path:      'deep.label'  — 'deep' must be an association; 'label' validated
     *                                   recursively on the nested entity's metadata
     * Deeper nesting:   'a.b.c'       — each segment validated recursively
     *
     * @param ORM\ClassMetadata<object> $targetMetadata
     */
    private function isValidSearchField(string $field, ORM\ClassMetadata $targetMetadata): bool
    {
        if (!str_contains($field, '.')) {
            return $targetMetadata->hasField($field);
        }

        [$assocPart, $remainingPath] = explode('.', $field, 2);

        if (!$targetMetadata->hasAssociation($assocPart)) {
            return false;
        }

        $nestedTargetClass = $targetMetadata->getAssociationTargetClass($assocPart);
        $nestedMetadata = $this->getEntityManager()->getClassMetadata($nestedTargetClass);

        return $this->isValidSearchField($remainingPath, $nestedMetadata);
    }

    /**
     * Auto-detect searchable fields in the order the entity label is displayed
     * (EntityHelper::LABEL_PROPERTIES).
     *
     * Note: auto-detection only returns direct fields — dot-notation paths
     * are never auto-detected and must be specified explicitly in searchFields.
     *
     * @param ORM\ClassMetadata<object> $targetMetadata
     * @return list<string>
     */
    private function getAutoDetectedSearchFields(ORM\ClassMetadata $targetMetadata): array
    {
        foreach (EntityHelper::LABEL_PROPERTIES as $field) {
            if ($targetMetadata->hasField($field)) {
                return [$field];
            }
        }

        return ['id'];
    }
}
