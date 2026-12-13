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
     * Validate and normalize a SQL comparison operator.
     *
     * @param string $comparison
     * @return string
     * @throws InvalidArgumentException
     */
    public function comparison(string $comparison): string
    {
        $value = strtoupper(trim($comparison));
        if (Comparison::tryFrom($value) === null) {
            throw new InvalidArgumentException(
                'Unsupported comparison operator: ' . $value
            );
        }
        return $value;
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
        $value = strtoupper(trim($type));
        if (ComparisonType::tryFrom($value) === null) {
            throw new InvalidArgumentException(
                'Comparison type must be AND or OR: ' . $value
            );
        }
        return $value;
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
        $value = strtoupper(trim($order));
        if (SortDirection::tryFrom($value) === null) {
            throw new InvalidArgumentException(
                'Order must be ASC or DESC: ' . $value
            );
        }
        return $value;
    }

    /**
     * Reject operator/value combinations that cannot produce valid SQL.
     *
     * `IS` / `IS NOT` only accept a null value; `LIKE` / `NOT LIKE` require a
     * non-null value (a pattern). Every other operator accepts either.
     *
     * @param string $comparison A normalized comparison operator
     * @param boolean $isNull Whether the value being compared is null
     * @return void
     * @throws InvalidArgumentException
     */
    public function assertValue(string $comparison, bool $isNull): void
    {
        $isNullOperator = in_array(
            $comparison,
            array(Comparison::Is->value, Comparison::IsNot->value),
            true
        );
        if ($isNullOperator && !$isNull) {
            throw new InvalidArgumentException(
                $comparison . ' can only be used to compare against null'
            );
        }
        $isPatternOperator = in_array(
            $comparison,
            array(Comparison::Like->value, Comparison::NotLike->value),
            true
        );
        if ($isPatternOperator && $isNull) {
            throw new InvalidArgumentException(
                $comparison . ' requires a non-null pattern'
            );
        }
    }
}
