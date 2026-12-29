<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\RowAction;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ServiceLocator;

/**
 * @internal
 */
final class DiConditionEvaluator
{
    /**
     * @param ServiceLocator<object>|null $conditionLocator
     * @param array{0: class-string, 1: string} $condition
     */
    public static function evaluate(
        ?ServiceLocator $conditionLocator,
        bool $debug,
        ?LoggerInterface $logger,
        array $condition,
        object $entity,
        string $context,
        string $failureOutcome,
    ): bool {
        [$serviceClass, $method] = $condition;

        try {
            if ($conditionLocator === null || !$conditionLocator->has($serviceClass)) {
                throw new \RuntimeException(sprintf(
                    'Condition service "%s" not found. Does it implement %s?',
                    $serviceClass,
                    RowActionConditionInterface::class,
                ));
            }

            $service = $conditionLocator->get($serviceClass);

            return (bool) $service->{$method}($entity);
        } catch (\Throwable $e) {
            if ($debug) {
                throw new \RuntimeException(
                    sprintf(
                        '%s DI condition [%s::%s] failed for entity %s: %s',
                        $context,
                        $serviceClass,
                        $method,
                        $entity::class,
                        $e->getMessage(),
                    ),
                    previous: $e,
                );
            }

            $logger?->warning(
                sprintf('%s DI condition failed — %s.', $context, $failureOutcome),
                [
                    'service'   => $serviceClass,
                    'method'    => $method,
                    'entity'    => $entity::class,
                    'exception' => $e->getMessage(),
                ],
            );

            return false;
        }
    }
}
