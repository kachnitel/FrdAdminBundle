<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Editability;

use Kachnitel\AdminBundle\Editability\AdminColumnEditabilityConditionEvaluator;
use Kachnitel\AdminBundle\RowAction\DiConditionEvaluator;
use Kachnitel\AdminBundle\RowAction\RowActionConditionInterface;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;

#[PHPUnit\CoversClass(AdminColumnEditabilityConditionEvaluator::class)]
#[PHPUnit\UsesMethod(DiConditionEvaluator::class, 'evaluate')]
final class AdminColumnEditabilityConditionEvaluatorTest extends TestCase
{
    #[PHPUnit\Test]
    public function callsTheConfiguredServiceMethodWithTheEntity(): void
    {
        $entity = new \stdClass();
        $service = new EditabilityConditionFixture();
        $locator = new ServiceLocator([
            EditabilityConditionFixture::class => static fn (): EditabilityConditionFixture => $service,
        ]);
        $evaluator = new AdminColumnEditabilityConditionEvaluator($locator);

        $this->assertTrue($evaluator->evaluate([EditabilityConditionFixture::class, 'canEdit'], $entity));
        $this->assertSame($entity, $service->entity);
    }

    #[PHPUnit\Test]
    public function treatsAFalseServiceResultAsNotEditable(): void
    {
        $locator = new ServiceLocator([
            EditabilityConditionFixture::class => static fn (): EditabilityConditionFixture => new EditabilityConditionFixture(false),
        ]);
        $evaluator = new AdminColumnEditabilityConditionEvaluator($locator);

        $this->assertFalse($evaluator->evaluate([EditabilityConditionFixture::class, 'canEdit'], new \stdClass()));
    }

    #[PHPUnit\Test]
    public function treatsUnavailableConditionServicesAsNotEditable(): void
    {
        $evaluator = new AdminColumnEditabilityConditionEvaluator();

        $this->assertFalse($evaluator->evaluate([EditabilityConditionFixture::class, 'canEdit'], new \stdClass()));
    }
}

final class EditabilityConditionFixture implements RowActionConditionInterface
{
    public ?object $entity = null;

    public function __construct(private readonly bool $result = true) {}

    public function canEdit(object $entity): bool
    {
        $this->entity = $entity;

        return $this->result;
    }
}