<?php

declare(strict_types=1);

namespace SeanJA\Sql;

/**
 * Supported ORDER BY directions.
 */
enum SortDirection: string
{
    case Asc = 'ASC';
    case Desc = 'DESC';
}
