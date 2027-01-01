<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Editability;

use Kachnitel\AdminBundle\RowAction\DiConditionEvaluator;
use Kachnitel\AdminBundle\RowAction\RowActionConditionInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\DependencyInjection\ServiceLocator;

/**
 * @internal
 */
class AdminColumnEditabilityConditionEvaluator
{
    private LoggerInterface $logger;

    /**
     * @param ServiceLocator<object>|null $conditionLocator
     */
    public function __construct(
        #[AutowireLocator(RowActionConditionInterface::class)]
        private readonly ?ServiceLocator $conditionLocator = null,
        #[Autowire(param: 'kernel.debug')]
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
        return DiConditionEvaluator::evaluate(
            $this->conditionLocator,
            $this->debug,
            $this->logger,
            $condition,
            $entity,
            'AdminColumn editability',
            'column will not be editable',
        );
    }
}