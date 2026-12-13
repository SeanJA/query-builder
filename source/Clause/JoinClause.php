<?php

declare(strict_types=1);

namespace SeanJA\Clause;

use SeanJA\Sql\IdentifierQuoter;

/**
 * Owns the JOIN stack and renders its SQL fragment.
 */
class JoinClause
{
    /**
     * @var array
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
     */
    public function add(string $type, string $table, string $conditions): void
    {
        $this->joins[] = array(
            'table' => $table,
            'conditions' => $conditions,
            'type' => $type,
        );
    }

    /**
     * @return array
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
