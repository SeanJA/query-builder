<?php

declare(strict_types=1);

namespace SeanJA\Sql;

/**
 * Supported boolean connectors between conditions.
 */
enum ComparisonType: string
{
    case And = 'AND';
    case Or = 'OR';
}
