<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\RowAction;

use Kachnitel\AdminBundle\Security\AdminEntityVoter;
use Kachnitel\AdminBundle\Translation\AdminTranslator;
use Kachnitel\AdminBundle\ValueObject\RowAction;

/**
 * Provides the default show/edit actions for all entities.
 *
 * These replace the actions that were previously hardcoded in _RowActions.html.twig.
 * Priority 0 (lowest) means custom providers can extend or merge on top of these.
 */
class DefaultRowActionProvider implements RowActionProviderInterface
{
    public function supports(string $entityClass): bool
    {
        return true;
    }

    /**
     * @return array<RowAction>
     */
    public function getActions(string $entityClass): array
    {
        return [
            new RowAction(
                name: 'show',
                label: 'Show',
                icon: '👀',
                voterAttribute: AdminEntityVoter::ADMIN_SHOW,
                priority: 10,
                translationDomain: AdminTranslator::DOMAIN,
            ),
            new RowAction(
                name: 'edit',
                label: 'Edit',
                icon: '🖊',
                voterAttribute: AdminEntityVoter::ADMIN_EDIT,
                priority: 20,
                translationDomain: AdminTranslator::DOMAIN,
            ),
        ];
    }

    public function getPriority(): int
    {
        return 0;
    }
}
