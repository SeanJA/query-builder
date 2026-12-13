<?php

declare(strict_types=1);

namespace SeanJA\Sql;

use InvalidArgumentException;

/**
 * Validates and normalizes comparison operators, boolean types and sort order.
 */
class ComparisonValidator
{
    /**
     * @var array
     */
    private const OPERATORS = array(
        '<',
        '<=',
        '>',
        '>=',
        '=',
        '!=',
        '<>',
        'IS',
        'IS NOT',
        'LIKE',
        'NOT LIKE',
    );

    /**
     * Validate and normalize a SQL comparison operator.
     *
     * @param string $comparison
     * @return string
     * @throws InvalidArgumentException
     */
    public function comparison(string $comparison): string
    {
        $comparison = strtoupper(trim($comparison));
        if (!in_array($comparison, self::OPERATORS, true)) {
            throw new InvalidArgumentException(
                'Unsupported comparison operator: ' . $comparison
            );
        }
        return $comparison;
    }

    /**
     * Validate and normalize an AND/OR comparison type.
     *
     * @param string $type
     * @return string
     * @throws InvalidArgumentException
     */
    public function type(string $type): string
    {
        $type = strtoupper(trim($type));
        if ($type !== 'AND' && $type !== 'OR') {
            throw new InvalidArgumentException(
                'Comparison type must be AND or OR: ' . $type
            );
        }
        return $type;
    }

    /**
     * Validate and normalize a sort direction.
     *
     * @param string $order
     * @return string
     * @throws InvalidArgumentException
     */
    public function direction(string $order): string
    {
        $order = strtoupper(trim($order));
        if ($order !== 'ASC' && $order !== 'DESC') {
            throw new InvalidArgumentException(
                'Order must be ASC or DESC: ' . $order
            );
        }
        return $order;
    }
}
