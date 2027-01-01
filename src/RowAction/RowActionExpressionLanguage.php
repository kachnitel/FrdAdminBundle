<?php
// src/RowAction/RowActionExpressionLanguage.php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\RowAction;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Symfony\Component\ExpressionLanguage\Node\Node;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * Evaluates admin expressions (row-action conditions, `editable:` expressions,
 * archive expressions) against an entity.
 *
 * Expressions use Symfony's native evaluator: call getters explicitly
 * (`entity.getStatus()`); property-style access to private properties
 * (`entity.status`) is not supported.
 *
 * Reading a missing property or array key only raises a PHP warning and yields
 * null, so `entity.typo != "locked"` would be true. Such warnings from the
 * evaluator are therefore treated as failures.
 *
 * Failure policy mirrors RowActionVisibilityChecker's DI conditions:
 *   - kernel.debug: a RuntimeException naming the expression and entity is thrown
 *     so misconfiguration surfaces immediately instead of a silently missing button.
 *   - otherwise: a warning is logged and the expression evaluates to false.
 *
 * @internal
 */
class RowActionExpressionLanguage
{
    private LoggerInterface $logger;

    public function __construct(
        // Base class: Symfony 8.2+ wraps `security.expression_language` in CompiledExpressionLanguage
        private readonly ExpressionLanguage $expressionLanguage,
        #[Autowire(param: 'kernel.debug')]
        private readonly bool $debug = false,
        ?LoggerInterface $logger = null,
    ) {
        $this->logger = $logger ?? new NullLogger();
    }

    /**
     * @throws \RuntimeException in debug mode when the expression is invalid or fails to evaluate
     */
    public function evaluate(
        string $expression,
        object $entity,
        ?AuthorizationCheckerInterface $authChecker = null,
    ): bool {
        try {
            return (bool) $this->evaluateStrictly($expression, [
                'entity'       => $entity,
                'item'         => $entity,      // alias
                'auth_checker' => $authChecker, // used by the built-in is_granted()
            ]);
        } catch (\Throwable $e) {
            if ($this->debug) {
                throw new \RuntimeException(
                    sprintf(
                        'Expression "%s" failed for entity %s: %s',
                        $expression,
                        $entity::class,
                        $e->getMessage(),
                    ),
                    previous: $e,
                );
            }

            $this->logger->warning(
                'Expression failed — treated as false (action hidden / not editable / not archived).',
                [
                    'expression' => $expression,
                    'entity'     => $entity::class,
                    'exception'  => $e->getMessage(),
                ],
            );

            return false;
        }
    }

    /**
     * Evaluates with warnings raised by the expression nodes thrown as ErrorException.
     * Everything else, including warnings from inside entity methods, goes to the
     * previous error handler.
     *
     * @param array<string, mixed> $values
     *
     * @throws \Throwable
     */
    private function evaluateStrictly(string $expression, array $values): mixed
    {
        $nodeDirectory = \dirname((string) (new \ReflectionClass(Node::class))->getFileName()) . \DIRECTORY_SEPARATOR;

        $previous = set_error_handler(
            static function (int $type, string $message, string $file = '', int $line = 0) use (&$previous, $nodeDirectory): bool {
                if (\E_WARNING === $type && str_starts_with($file, $nodeDirectory)) {
                    throw new \ErrorException($message, 0, $type, $file, $line);
                }

                return null !== $previous && false !== $previous($type, $message, $file, $line);
            },
        );

        try {
            return $this->expressionLanguage->evaluate($expression, $values);
        } finally {
            restore_error_handler();
        }
    }
}
