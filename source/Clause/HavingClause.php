<?php

declare(strict_types=1);

namespace SeanJA\Clause;

use SeanJA\Sql\ComparisonValidator;
use SeanJA\Sql\ConditionNormalizer;
use SeanJA\Sql\IdentifierQuoter;
use SeanJA\Sql\ValueFormatter;

/**
 * Owns the HAVING condition stack and renders its SQL fragment.
 *
 * Conditions are normalized exactly like WHERE conditions, so a null HAVING
 * value is rendered as `IS NULL` / `IS NOT NULL` rather than `= NULL`.
 */
class HavingClause
{
    /**
     * @var list<array{column: string, value: string, comparison: string, type: string, escape: bool}>
     */
    private array $havings = [];

    /**
     * @var ComparisonValidator
     */
    private ComparisonValidator $validator;

    /**
     * @var ConditionNormalizer
     */
    private ConditionNormalizer $normalizer;

    /**
     * @var ValueFormatter
     */
    private ValueFormatter $formatter;

    /**
     * @var IdentifierQuoter
     */
    private IdentifierQuoter $quoter;

    public function __construct(
        ComparisonValidator $validator,
        ConditionNormalizer $normalizer,
        ValueFormatter $formatter,
        IdentifierQuoter $quoter
    ) {
        $this->validator = $validator;
        $this->normalizer = $normalizer;
        $this->formatter = $formatter;
        $this->quoter = $quoter;
    }

    /**
     * Clear the stack and push the first condition.
     *
     * @param mixed $column
     * @param mixed $having
     * @param string $comparison
     * @param string $type
     * @param boolean $escape
     * @return void
     */
    public function reset(
        mixed $column,
        mixed $having,
        string $comparison,
        string $type,
        bool $escape
    ): void {
        $this->clear();
        $this->append($column, $having, $comparison, $type, $escape);
    }

    /**
     * Push a condition onto the stack.
     *
     * @param mixed $column
     * @param mixed $having
     * @param string $comparison
     * @param string $type
     * @param boolean $escape
     * @return void
     */
    public function append(
        mixed $column,
        mixed $having,
        string $comparison,
        string $type,
        bool $escape
    ): void {
        $condition = $this->normalizer->normalize($column, $having, $comparison, $escape);
        $this->havings[] = array(
            'column' => $condition['column'],
            'value' => $condition['value'],
            'comparison' => $condition['comparison'],
            'type' => $this->validator->type($type),
            'escape' => $condition['escape'],
        );
    }

    /**
     * @return void
     */
    public function clear(): void
    {
        $this->havings = [];
    }

    /**
     * @return list<array{column: string, value: string, comparison: string, type: string, escape: bool}>
     */
    public function all(): array
    {
        return $this->havings;
    }

    /**
     * Render the HAVING fragment (including leading space) or an empty string.
     *
     * @return string
     */
    public function toSql(): string
    {
        if (empty($this->havings)) {
            return '';
        }
        $sql = ' HAVING ';
        $count = count($this->havings);
        for ($i = 0; $i < $count; $i++) {
            $having = $this->havings[$i];
            if ($i > 0) {
                $sql .= ' ' . $having['type'] . ' ';
            }
            $sql .= $this->quoter->quote($having['column']) . ' '
                . $having['comparison'] . ' '
                . $this->formatter->format($having['value'], $having['escape']);
        }
        return $sql;
    }
}
