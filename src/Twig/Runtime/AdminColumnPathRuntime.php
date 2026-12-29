<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Twig\Runtime;

use Doctrine\ORM\EntityManagerInterface;
use Kachnitel\AdminBundle\Attribute\AdminCustomColumn;
use Kachnitel\AdminBundle\Service\AttributeHelper;
use Kachnitel\AdminBundle\Service\ColumnPathResolver;
use Twig\Extension\RuntimeExtensionInterface;

/**
 * Resolves what a related column ("order.status") renders: the related object and
 * the templates that would render that property in its own entity's list.
 *
 * @internal
 */
class AdminColumnPathRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ColumnPathResolver $resolver,
        private readonly AdminEntityInfoRuntime $entityInfo,
    ) {}

    /**
     * @param class-string $entityClass
     */
    public function isPathColumn(string $entityClass, string $column): bool
    {
        return $this->resolver->isPath($entityClass, $column);
    }

    /**
     * Returns null when a relation along the path is empty.
     *
     * Template priority: the root entity's override for the whole path, the related
     * entity's AdminCustomColumn template, its property override, the type template.
     *
     * @param class-string $entityClass
     * @return array{entity: object, property: string, templates: list<string>}|null
     */
    public function getPathCell(object $entity, string $entityClass, string $column): ?array
    {
        $path = $this->resolver->resolve($entityClass, $column);

        foreach ($path->associations as $hop) {
            $entity = $this->em->getClassMetadata($hop['class'])->getFieldValue($entity, $hop['property']);
            if (!is_object($entity)) {
                return null;
            }
        }

        $metadata = $this->em->getClassMetadata($path->leafClass);
        $type = $path->leafIsAssociation
            ? $metadata->getAssociationTargetClass($path->leaf)
            : ($metadata->getTypeOfField($path->leaf) ?? 'string');

        $templates = $this->entityInfo->getColumnTemplates(null, $path->leafClass, $path->leaf, $type);

        foreach (AttributeHelper::getAttributes($path->leafClass, AdminCustomColumn::class) as $custom) {
            if ($custom->name === $path->leaf) {
                array_unshift($templates, $custom->template);
            }
        }

        array_unshift($templates, '@KachnitelAdmin/types/' . str_replace('\\', '/', $entityClass) . '/' . $column . '.html.twig');

        return ['entity' => $entity, 'property' => $path->leaf, 'templates' => $templates];
    }
}
