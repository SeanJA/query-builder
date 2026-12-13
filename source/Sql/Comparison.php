<?php

declare(strict_types=1);

namespace SeanJA\Sql;

/**
 * Supported SQL comparison operators.
 */
enum Comparison: string
{
    case LessThan = '<';
    case LessThanOrEquals = '<=';
    case GreaterThan = '>';
    case GreaterThanOrEquals = '>=';
    case Equal = '=';
    case NotEqual = '!=';
    case NotEqualAlt = '<>';
    case Is = 'IS';
    case IsNot = 'IS NOT';
    case Like = 'LIKE';
    case NotLike = 'NOT LIKE';
}
