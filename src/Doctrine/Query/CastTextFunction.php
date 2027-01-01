<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Doctrine\Query;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\ORM\Query\AST\Functions\FunctionNode;
use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\Parser;
use Doctrine\ORM\Query\SqlWalker;
use Doctrine\ORM\Query\TokenType;

/**
 * ADMIN_CAST_TEXT(expr): casts a non-text column (integer, json, uuid, ...) to text so
 * LIKE works on PostgreSQL, which has no `integer ~~ unknown` / `json ~~ unknown` operator.
 *
 * Registered lazily by LikeExpressionBuilder::text() on the EntityManager's
 * Configuration, so no bundle or app configuration is needed.
 *
 * @internal
 */
final class CastTextFunction extends FunctionNode
{
    public const NAME = 'ADMIN_CAST_TEXT';

    private Node $expression;

    public function parse(Parser $parser): void
    {
        $parser->match(TokenType::T_IDENTIFIER);
        $parser->match(TokenType::T_OPEN_PARENTHESIS);
        $this->expression = $parser->StringPrimary();
        $parser->match(TokenType::T_CLOSE_PARENTHESIS);
    }

    public function getSql(SqlWalker $sqlWalker): string
    {
        $type = $sqlWalker->getConnection()->getDatabasePlatform() instanceof AbstractMySQLPlatform
            /**
             *  Only MySQL supports casting to CHAR, PostgreSQL requires TEXT.
             * So coverage can only be achieved on one or the other platform at a time.
             * See https://www.postgresql.org/docs/current/sql-expressions.html#SQL-SYNTAX-TYPE-CASTS
             */
            // @codeCoverageIgnoreStart
            ? 'CHAR'
            : 'TEXT';
            // @codeCoverageIgnoreEnd

        return sprintf('CAST(%s AS %s)', $this->expression->dispatch($sqlWalker), $type);
    }
}
