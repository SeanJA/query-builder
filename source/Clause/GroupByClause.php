<?php

declare(strict_types=1);

namespace SeanJA\Clause;

use SeanJA\Sql\IdentifierQuoter;

/**
 * Owns the GROUP BY stack and renders its SQL fragment.
 */
class GroupByClause
{
    /**
     * @var list<array{filter: string}>
     */
    private array $groupBys = [];

    /**
     * @var IdentifierQuoter
     */
    private IdentifierQuoter $quoter;

    public function __construct(IdentifierQuoter $quoter)
    {
        $this->quoter = $quoter;
    }

    /**
     * @param string $filter
     * @return void
     */
    public function add(string $filter): void
    {
        $this->groupBys[] = array(
            'filter' => $filter,
        );
    }

    /**
     * @return void
     */
    public function clear(): void
    {
        $this->groupBys = [];
    }

    /**
     * @return list<array{filter: string}>
     */
    public function all(): array
    {
        return $this->groupBys;
    }

    /**
     * Render the GROUP BY fragment (including leading space) or an empty string.
     *
     * @return string
     */
    public function toSql(): string
    {
        if (empty($this->groupBys)) {
            return '';
        }
        $parts = [];
        foreach ($this->groupBys as $groupBy) {
            $parts[] = $this->quoter->quote($groupBy['filter']);
        }
        return ' GROUP BY ' . implode(', ', $parts);
    }
}
