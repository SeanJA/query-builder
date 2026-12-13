<?php

declare(strict_types=1);

namespace SeanJA\Clause;

use InvalidArgumentException;
use SeanJA\Sql\IdentifierQuoter;

/**
 * Owns the JOIN stack and renders its SQL fragment.
 */
class JoinClause
{
    /**
     * @var list<array{table: string, conditions: string, type: string}>
     */
    private array $joins = [];

    /**
     * @var IdentifierQuoter
     */
    private IdentifierQuoter $quoter;

    public function __construct(IdentifierQuoter $quoter)
    {
        $this->quoter = $quoter;
    }

    /**
     * @param string $type
     * @param string $table
     * @param string $conditions
     * @return void
     * @throws InvalidArgumentException when the table or conditions are empty
     */
    public function add(string $type, string $table, string $conditions): void
    {
        if (trim($table) === '') {
            throw new InvalidArgumentException('JOIN table must not be empty');
        }
        if (trim($conditions) === '') {
            throw new InvalidArgumentException('JOIN conditions must not be empty');
        }
        $this->quoter->quote($table);
        $this->joins[] = array(
            'table' => $table,
            'conditions' => $conditions,
            'type' => $type,
        );
    }

    /**
     * @return list<array{table: string, conditions: string, type: string}>
     */
    public function all(): array
    {
        return $this->joins;
    }

    /**
     * Render the JOIN fragment (including leading spaces) or an empty string.
     *
     * @return string
     */
    public function toSql(): string
    {
        $sql = '';
        foreach ($this->joins as $join) {
            $sql .= ' ' . $join['type'] . ' '
                . $this->quoter->quote($join['table'])
                . ' ON (' . $join['conditions'] . ')';
        }
        return $sql;
    }
}
