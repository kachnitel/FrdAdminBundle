<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Editability;

use Kachnitel\AdminBundle\RowAction\RowActionExpressionLanguage;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * Evaluates the *dynamic* forms of #[AdminColumn(editable: ...)] against an entity:
 * a security expression string, or a [ServiceClass, 'method'] condition tuple.
 *
 * Shared by the inline-edit resolver so it depends on one collaborator instead of
 * the expression language, the condition evaluator and the authorization checker.
 *
 * @internal
 */
class AdminColumnEditableEvaluator
{
    public function __construct(
        private readonly RowActionExpressionLanguage $expressionLanguage,
        private readonly AdminColumnEditabilityConditionEvaluator $conditionEvaluator,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
    ) {}

    /**
     * @param string|array{0: class-string, 1: string} $editable
     */
    public function evaluate(string|array $editable, object $entity): bool
    {
        if (is_string($editable)) {
            return $this->expressionLanguage->evaluate($editable, $entity, $this->authorizationChecker);
        }

        return $this->conditionEvaluator->evaluate($editable, $entity);
    }
}
