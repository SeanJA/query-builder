<?php

declare(strict_types=1);

namespace SeanJA\Clause;

use SeanJA\Sql\ComparisonValidator;
use SeanJA\Sql\IdentifierQuoter;
use SeanJA\Sql\ValueFormatter;

/**
 * Owns the WHERE condition stack and renders its SQL fragment.
 */
class WhereClause
{
    /**
     * @var array
     */
    private array $wheres = [];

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
     * @param mixed $value
     * @param string $comparison
     * @param boolean $escape
     * @return void
     */
    public function reset(mixed $column, mixed $value, string $comparison, bool $escape): void
    {
        $this->wheres = [];
        $this->append($column, $value, $comparison, null, $escape);
    }

    /**
     * Push a condition onto the stack.
     *
     * @param mixed $column
     * @param mixed $value
     * @param string $comparison
     * @param ?string $type
     * @param boolean $escape
     * @return void
     */
    public function append(
        mixed $column,
        mixed $value,
        string $comparison,
        ?string $type,
        bool $escape
    ): void {
        $comparison = $this->validator->comparison($comparison);
        if ($type !== null) {
            $type = $this->validator->type($type);
        }
        $isNull = ($value === null);
        if ($isNull) {
            if ($comparison === '=') {
                $comparison = 'IS';
            } elseif ($comparison === '!=' || $comparison === '<>') {
                $comparison = 'IS NOT';
            }
        }
        $column = $this->formatter->filter($column);
        $isLiteral = $isNull || is_bool($value);
        $value = $this->formatter->filter($value);
        if ($isLiteral) {
            $escape = false;
        }
        $this->wheres[] = array(
            'column' => $column,
            'value' => $value,
            'comparison' => $comparison,
            'type' => $type,
            'escape' => $escape,
        );
    }

    /**
     * Open a condition group.
     *
     * @param string $type
     * @return void
     */
    public function begin(string $type): void
    {
        $this->wheres[] = array(
            'bracket' => 'OPEN',
            'type' => $this->validator->type($type),
        );
    }

    /**
     * Close a condition group.
     *
     * @return void
     */
    public function end(): void
    {
        $this->wheres[] = array(
            'bracket' => 'CLOSE',
        );
    }

    /**
     * @return void
     */
    public function clear(): void
    {
        $this->wheres = [];
    }

    /**
     * @return array
     */
    public function all(): array
    {
        return $this->wheres;
    }

    /**
     * Render the WHERE fragment (including leading space) or an empty string.
     *
     * @return string
     */
    public function toSql(): string
    {
        $sql = '';
        $needsConnector = false;
        foreach ($this->wheres as $where) {
            if (isset($where['bracket'])) {
                $sql .= $this->buildBracket($where, $needsConnector);
                $needsConnector = $where['bracket'] === 'CLOSE';
            } else {
                $sql .= $this->buildCondition($where, $needsConnector);
                $needsConnector = true;
            }
        }
        return $sql === '' ? '' : ' WHERE ' . $sql;
    }

    /**
     * @param array $bracket
     * @param boolean $needsConnector
     * @return string
     */
    private function buildBracket(array $bracket, bool $needsConnector): string
    {
        if ($bracket['bracket'] === 'OPEN') {
            $connector = $needsConnector ? ' ' . $bracket['type'] . ' ' : '';
            return $connector . '( ';
        }
        return ' )';
    }

    /**
     * @param array $condition
     * @param boolean $needsConnector
     * @return string
     */
    private function buildCondition(array $condition, bool $needsConnector): string
    {
        $connector = $needsConnector ? ' ' . $condition['type'] . ' ' : '';
        return $connector
            . $this->quoter->quote($condition['column']) . ' '
            . $condition['comparison'] . ' '
            . $this->formatter->format($condition['value'], $condition['escape']);
    }
}
