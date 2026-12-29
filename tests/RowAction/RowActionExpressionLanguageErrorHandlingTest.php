<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\RowAction;

use Kachnitel\AdminBundle\RowAction\RowActionExpressionLanguage;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage as BaseExpressionLanguage;
use Symfony\Component\Security\Core\Authorization\ExpressionLanguage;

#[PHPUnit\CoversClass(RowActionExpressionLanguage::class)]
#[PHPUnit\Group('row-actions')]
#[PHPUnit\Group('expression-language')]
final class RowActionExpressionLanguageErrorHandlingTest extends TestCase
{
    /**
     * Typed as a plain string so PHPStan gives the same result whether or not
     * the installed Symfony version has the class.
     */
    private function compiledExpressionLanguageClass(): string
    {
        return 'Symfony\\Component\\ExpressionLanguage\\CompiledExpressionLanguage';
    }

    private function entity(): object
    {
        return new class {
            private string $status = 'pending';

            public function getStatus(): string
            {
                return $this->status;
            }
        };
    }

    #[PHPUnit\Test]
    public function evaluatesValidExpression(): void
    {
        $language = new RowActionExpressionLanguage(new ExpressionLanguage(), debug: true);

        $this->assertTrue($language->evaluate('entity.getStatus() == "pending"', $this->entity()));
        $this->assertFalse($language->evaluate('item.getStatus() == "done"', $this->entity()));
    }

    #[PHPUnit\Test]
    public function debugModeThrowsOnRuntimeFailureWithContext(): void
    {
        $language = new RowActionExpressionLanguage(new ExpressionLanguage(), debug: true);
        $entity = $this->entity();

        try {
            // Property-style access on a private property is unsupported (see UPGRADE.md)
            $language->evaluate('entity.status == "pending"', $entity);
            $this->fail('Expected a RuntimeException in debug mode.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('entity.status == "pending"', $e->getMessage());
            $this->assertStringContainsString($entity::class, $e->getMessage());
            $this->assertInstanceOf(\Throwable::class, $e->getPrevious());
        }
    }

    #[PHPUnit\Test]
    public function debugModeThrowsOnSyntaxError(): void
    {
        $language = new RowActionExpressionLanguage(new ExpressionLanguage(), debug: true);

        $this->expectException(\RuntimeException::class);

        $language->evaluate('entity.getStatus() ==', $this->entity());
    }

    #[PHPUnit\Test]
    public function nonDebugModeLogsWarningAndReturnsFalse(): void
    {
        /** @var LoggerInterface&MockObject $logger */
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('warning')
            ->with($this->stringContains('hidden'), $this->arrayHasKey('expression'));

        $language = new RowActionExpressionLanguage(new ExpressionLanguage(), debug: false, logger: $logger);

        $this->assertFalse($language->evaluate('entity.status == "pending"', $this->entity()));
    }

    #[PHPUnit\Test]
    public function nonDebugModeWithoutLoggerReturnsFalse(): void
    {
        $language = new RowActionExpressionLanguage(new ExpressionLanguage());

        $this->assertFalse($language->evaluate('entity.nope()', $this->entity()));
    }

    #[PHPUnit\Test]
    public function nonDebugModeTreatsMissingPropertyAsFailureInsteadOfNull(): void
    {
        /** @var LoggerInterface&MockObject $logger */
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('warning');

        $language = new RowActionExpressionLanguage(new ExpressionLanguage(), debug: false, logger: $logger);

        // Read as null, the typo would make this comparison true and expose the action
        $this->assertFalse($language->evaluate('entity.statuz != "archived"', $this->entity()));
    }

    #[PHPUnit\Test]
    public function debugModeThrowsOnMissingProperty(): void
    {
        $language = new RowActionExpressionLanguage(new ExpressionLanguage(), debug: true);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('statuz');

        $language->evaluate('entity.statuz != "archived"', $this->entity());
    }

    #[PHPUnit\Test]
    public function warningsRaisedInsideEntityMethodsDoNotFailTheExpression(): void
    {
        $entity = new class {
            public function isActive(): bool
            {
                trigger_error('from the entity', \E_USER_WARNING);

                return true;
            }
        };

        $seen = [];
        set_error_handler(static function (int $type, string $message) use (&$seen): bool {
            $seen[] = $message;

            return true;
        });

        try {
            $language = new RowActionExpressionLanguage(new ExpressionLanguage(), debug: true);
            $result = $language->evaluate('entity.isActive()', $entity);
        } finally {
            restore_error_handler();
        }

        $this->assertTrue($result);
        $this->assertSame(['from the entity'], $seen);
    }

    #[PHPUnit\Test]
    public function restoresTheErrorHandlerAfterAFailedEvaluation(): void
    {
        $language = new RowActionExpressionLanguage(new ExpressionLanguage());
        $handler = static fn (): bool => true;

        set_error_handler($handler);

        try {
            $language->evaluate('entity.statuz', $this->entity());
            $current = set_error_handler(null);
            restore_error_handler();
        } finally {
            restore_error_handler();
        }

        $this->assertSame($handler, $current);
    }

    #[PHPUnit\Test]
    public function acceptsTheBaseExpressionLanguage(): void
    {
        $language = new RowActionExpressionLanguage(new BaseExpressionLanguage());

        $this->assertTrue($language->evaluate('entity.getStatus() == "pending"', $this->entity()));
    }

    /**
     * Symfony 8.2+ wraps `security.expression_language` in this class, which
     * does not extend the Security component's ExpressionLanguage.
     */
    #[PHPUnit\Test]
    public function acceptsTheCompiledExpressionLanguageDecorator(): void
    {
        $class = $this->compiledExpressionLanguageClass();
        if (!class_exists($class)) {
            $this->markTestSkipped('CompiledExpressionLanguage requires symfony/expression-language 8.2+.');
        }

        $compiled = new $class(new ExpressionLanguage());
        $this->assertInstanceOf(BaseExpressionLanguage::class, $compiled);

        $language = new RowActionExpressionLanguage($compiled, debug: true);

        $this->assertTrue($language->evaluate('entity.getStatus() == "pending"', $this->entity()));
    }
}
