<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Editability;

use Kachnitel\AdminBundle\Editability\AdminColumnEditabilityConditionEvaluator;
use Kachnitel\AdminBundle\Editability\AdminColumnEditableEvaluator;
use Kachnitel\AdminBundle\RowAction\RowActionExpressionLanguage;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

#[PHPUnit\CoversClass(AdminColumnEditableEvaluator::class)]
#[PHPUnit\Group('inline-edit')]
#[PHPUnit\Group('expressions')]
#[PHPUnit\AllowMockObjectsWithoutExpectations]
final class AdminColumnEditableEvaluatorTest extends TestCase
{
    /** @var RowActionExpressionLanguage&MockObject */
    private RowActionExpressionLanguage $expressionLanguage;

    /** @var AdminColumnEditabilityConditionEvaluator&MockObject */
    private AdminColumnEditabilityConditionEvaluator $conditionEvaluator;

    /** @var AuthorizationCheckerInterface&MockObject */
    private AuthorizationCheckerInterface $authChecker;

    private AdminColumnEditableEvaluator $evaluator;

    protected function setUp(): void
    {
        $this->expressionLanguage = $this->createMock(RowActionExpressionLanguage::class);
        $this->conditionEvaluator = $this->createMock(AdminColumnEditabilityConditionEvaluator::class);
        $this->authChecker        = $this->createMock(AuthorizationCheckerInterface::class);

        $this->evaluator = new AdminColumnEditableEvaluator(
            $this->expressionLanguage,
            $this->conditionEvaluator,
            $this->authChecker,
        );
    }

    #[PHPUnit\Test]
    public function stringIsEvaluatedAsExpressionWithTheAuthorizationChecker(): void
    {
        $entity = new \stdClass();

        $this->expressionLanguage->expects($this->once())
            ->method('evaluate')
            ->with('is_granted("ROLE_ADMIN")', $entity, $this->authChecker)
            ->willReturn(true);
        $this->conditionEvaluator->expects($this->never())->method('evaluate');

        $this->assertTrue($this->evaluator->evaluate('is_granted("ROLE_ADMIN")', $entity));
    }

    #[PHPUnit\Test]
    public function arrayIsEvaluatedAsServiceCondition(): void
    {
        $entity    = new \stdClass();
        $condition = [\stdClass::class, 'isEditable'];

        $this->conditionEvaluator->expects($this->once())
            ->method('evaluate')
            ->with($condition, $entity)
            ->willReturn(false);
        $this->expressionLanguage->expects($this->never())->method('evaluate');

        $this->assertFalse($this->evaluator->evaluate($condition, $entity));
    }
}
