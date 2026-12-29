<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\ColumnPath;

/**
 * A column path (e.g. "order.status") or AdminCustomColumn::$sortField cannot be used.
 *
 * @internal
 */
final class InvalidColumnPathException extends \LogicException {}
