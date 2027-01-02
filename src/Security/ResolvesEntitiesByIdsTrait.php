<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Security;

use Doctrine\DBAL\Types\ConversionException;
use Doctrine\ORM\EntityRepository;

/**
 * Resolves a list of selected IDs to entities, shared by every batch action
 * (EntityListBatchService::batchDelete(), ArchiveButton::execute(), and any future one).
 *
 * Deliberately separate from SkipsUnauthorizedEntitiesTrait: that trait's contract is
 * "only ever calls ObjectAuthorizationChecker::isGranted()", which is what keeps existing
 * test doubles working. Resolution touches the repository, not the authorization checker,
 * so the two concerns stay in two traits. A batch action typically uses both:
 *
 *   $resolved = $this->resolveByIds($repository, $selectedIds);
 *   $granted  = $this->filterAuthorizedEntities($this->objectAuthChecker, $attribute, $resolved);
 *
 * @internal
 */
trait ResolvesEntitiesByIdsTrait
{
    /**
     * Resolve a list of selected IDs to entities via repository->find(), keyed by the ID
     * they were resolved from. IDs that don't resolve to an entity (already deleted, bad ID)
     * are dropped from the result, independent of authorization.
     *
     * @param EntityRepository<object> $repository
     * @param array<int|string> $ids
     * @return array<int|string, object>
     */
    private function resolveByIds(EntityRepository $repository, array $ids): array
    {
        $resolved = [];
        foreach ($ids as $id) {
            try {
                $entity = $repository->find($id);
            } catch (ConversionException) {
                continue; // malformed ID for the column type, e.g. not a UUID
            }
            if ($entity !== null) {
                $resolved[$id] = $entity;
            }
        }

        return $resolved;
    }
}
