<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Editability;

use Kachnitel\AdminBundle\RowAction\RowActionConditionInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\DependencyInjection\ServiceLocator;

class AdminColumnEditabilityConditionEvaluator
{
    private LoggerInterface $logger;

    /**
     * @param ServiceLocator<object>|null $conditionLocator
     */
    public function __construct(
        #[AutowireLocator(RowActionConditionInterface::class)]
        private readonly ?ServiceLocator $conditionLocator = null,
        #[Autowire('%kernel.debug%')]
        private readonly bool $debug = false,
        ?LoggerInterface $logger = null,
    ) {
        $this->logger = $logger ?? new NullLogger();
    }

    /**
     * @param array{0: class-string, 1: string} $condition
     * @throws \RuntimeException in debug mode when the service is missing or method throws
     */
    public function evaluate(array $condition, object $entity): bool
    {
        [$serviceClass, $method] = $condition;

        try {
            if ($this->conditionLocator === null || !$this->conditionLocator->has($serviceClass)) {
                throw new \RuntimeException(sprintf(
                    'Condition service "%s" not found. Does it implement %s?',
                    $serviceClass,
                    RowActionConditionInterface::class,
                ));
            }

            $service = $this->conditionLocator->get($serviceClass);

            return (bool) $service->{$method}($entity);
        } catch (\Throwable $e) {
            if ($this->debug) {
                throw new \RuntimeException(
                    sprintf(
                        'AdminColumn editability DI condition [%s::%s] failed for entity %s: %s',
                        $serviceClass,
                        $method,
                        $entity::class,
                        $e->getMessage(),
                    ),
                    previous: $e,
                );
            }

            $this->logger->warning(
                'AdminColumn editability DI condition failed — column will not be editable.',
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