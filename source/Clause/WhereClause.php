<?php

declare(strict_types=1);

namespace SeanJA\Clause;

use LogicException;
use SeanJA\Sql\ComparisonValidator;
use SeanJA\Sql\ConditionNormalizer;
use SeanJA\Sql\IdentifierQuoter;
use SeanJA\Sql\ValueFormatter;

/**
 * Owns the WHERE condition stack and renders its SQL fragment.
 */
class WhereClause
{
    /**
     * @var list<array{column: string, value: string, comparison: string, type: ?string, escape: bool}|array{bracket: 'OPEN', type: string}|array{bracket: 'CLOSE'}>
     */
    private array $wheres = [];

    /**
     * Number of conditions recorded inside each currently open group, innermost
     * last. Used to reject empty groups and unbalanced brackets.
     *
     * @var int[]
     */
    private array $openGroups = [];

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
     * @param mixed $value
     * @param string $comparison
     * @param boolean $escape
     * @return void
     */
    public function reset(mixed $column, mixed $value, string $comparison, bool $escape): void
    {
        $this->clear();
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
        $condition = $this->normalizer->normalize($column, $value, $comparison, $escape);
        $this->wheres[] = array(
            'column' => $condition['column'],
            'value' => $condition['value'],
            'comparison' => $condition['comparison'],
            'type' => $type === null ? null : $this->validator->type($type),
            'escape' => $condition['escape'],
        );
        $this->countCondition();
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
        $this->openGroups[] = 0;
    }

    /**
     * Close a condition group.
     *
     * @return void
     * @throws LogicException when no group is open or the group is empty
     */
    public function end(): void
    {
        if ($this->openGroups === []) {
            throw new LogicException(
                'Cannot close a condition group: no group has been opened'
            );
        }
        $conditions = array_pop($this->openGroups);
        if ($conditions === 0) {
            throw new LogicException('A condition group cannot be empty');
        }
        $this->wheres[] = array(
            'bracket' => 'CLOSE',
        );
        // A closed group is itself content of the group that encloses it.
        $this->countCondition();
    }

    /**
     * @return void
     */
    public function clear(): void
    {
        $this->wheres = [];
        $this->openGroups = [];
    }

    /**
     * @return list<array{column: string, value: string, comparison: string, type: ?string, escape: bool}|array{bracket: 'OPEN', type: string}|array{bracket: 'CLOSE'}>
     */
    public function all(): array
    {
        return $this->wheres;
    }

    /**
     * Render the WHERE fragment (including leading space) or an empty string.
     *
     * @return string
     * @throws LogicException when a group is still open
     */
    public function toSql(): string
    {
        if ($this->openGroups !== []) {
            throw new LogicException(
                'Cannot render the query: ' . count($this->openGroups)
                . ' condition group(s) were never closed'
            );
        }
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
     * Track that a condition was added to the innermost open group.
     *
     * @return void
     */
    private function countCondition(): void
    {
        if ($this->openGroups === []) {
            return;
        }
        $index = count($this->openGroups) - 1;
        $this->openGroups[$index]++;
    }

    /**
     * @param array{bracket: 'OPEN', type: string}|array{bracket: 'CLOSE'} $bracket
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
     * @param array{column: string, value: string, comparison: string, type: ?string, escape: bool} $condition
     * @param boolean $needsConnector
     * @return string
     */
    private function buildCondition(array $condition, bool $needsConnector): string
    {
        $connector = $needsConnector ? ' ' . (string) $condition['type'] . ' ' : '';
        return $connector
            . $this->quoter->quote($condition['column']) . ' '
            . $condition['comparison'] . ' '
            . $this->formatter->format($condition['value'], $condition['escape']);
    }
}
