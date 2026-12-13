<?php

declare(strict_types=1);

namespace SeanJA\Clause;

use SeanJA\Sql\ComparisonValidator;
use SeanJA\Sql\IdentifierQuoter;
use SeanJA\Sql\ValueFormatter;

/**
 * Owns the HAVING condition stack and renders its SQL fragment.
 */
class HavingClause
{
    /**
     * @var array
     */
    private array $havings = [];

    /**
     * @var ComparisonValidator
     */
    private ComparisonValidator $validator;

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
        ValueFormatter $formatter,
        IdentifierQuoter $quoter
    ) {
        $this->validator = $validator;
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
        $this->havings = [];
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
        $comparison = $this->validator->comparison($comparison);
        $type = $this->validator->type($type);
        $isLiteral = is_bool($having) || $having === null;
        $column = $this->formatter->filter($column);
        $having = $this->formatter->filter($having);
        if ($isLiteral) {
            $escape = false;
        }
        $this->havings[] = array(
            'column' => $column,
            'having' => $having,
            'comparison' => $comparison,
            'comparison_type' => $type,
            'escape' => $escape,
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
     * @return array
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
                $sql .= ' ' . $having['comparison_type'] . ' ';
            }
            $sql .= $this->quoter->quote($having['column']) . ' '
                . $having['comparison'] . ' '
                . $this->formatter->format($having['having'], $having['escape']);
        }
        return $sql;
    }
}
