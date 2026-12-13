<?php

declare(strict_types=1);

namespace SeanJA\Sql;

use InvalidArgumentException;

/**
 * Normalizes a comparison into the canonical condition shape shared by the
 * WHERE and HAVING clause stacks.
 *
 * Keeping this logic in one place means the two clauses cannot drift apart:
 * a null compared with `=` becomes `IS`, a null compared with `!=`/`<>`
 * becomes `IS NOT`, and literals (null/booleans) are never escaped.
 */
class ConditionNormalizer
{
    /**
     * @var ComparisonValidator
     */
    private ComparisonValidator $validator;

    /**
     * @var ValueFormatter
     */
    private ValueFormatter $formatter;

    public function __construct(ComparisonValidator $validator, ValueFormatter $formatter)
    {
        $this->validator = $validator;
        $this->formatter = $formatter;
    }

    /**
     * Build the canonical condition array.
     *
     * @param mixed $column The column being compared
     * @param mixed $value The value being compared to
     * @param string $comparison The comparison being done
     * @param boolean $escape whether or not the value will be escaped
     * @return array{column: string, value: string, comparison: string, escape: boolean}
     * @throws InvalidArgumentException
     */
    public function normalize(
        mixed $column,
        mixed $value,
        string $comparison,
        bool $escape
    ): array {
        $comparison = $this->validator->comparison($comparison);
        $isNull = ($value === null);
        $this->validator->assertValue($comparison, $isNull);
        $comparison = $this->comparisonForValue($comparison, $isNull);
        return array(
            'column' => $this->field($column),
            'value' => $this->formatter->filter($value),
            'comparison' => $comparison,
            'escape' => $escape && !$isNull && !is_bool($value),
        );
    }

    /**
     * Map `=` / `!=` onto `IS` / `IS NOT` when the value is null.
     *
     * @param string $comparison
     * @param boolean $isNull
     * @return string
     */
    private function comparisonForValue(string $comparison, bool $isNull): string
    {
        if (!$isNull) {
            return $comparison;
        }
        if ($comparison === Comparison::Equal->value) {
            return Comparison::Is->value;
        }
        $notEqual = array(Comparison::NotEqual->value, Comparison::NotEqualAlt->value);
        if (in_array($comparison, $notEqual, true)) {
            return Comparison::IsNot->value;
        }
        return $comparison;
    }

    /**
     * Normalize a column name, rejecting empty identifiers.
     *
     * @param mixed $column
     * @return string
     * @throws InvalidArgumentException
     */
    private function field(mixed $column): string
    {
        $column = $this->formatter->filter($column);
        if (trim($column) === '') {
            throw new InvalidArgumentException('Column name must not be empty');
        }
        return $column;
    }
}
