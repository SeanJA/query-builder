<?php

declare(strict_types=1);

namespace SeanJA\Clause;

use SeanJA\Sql\ComparisonValidator;
use SeanJA\Sql\IdentifierQuoter;

/**
 * Owns the ORDER BY stack and renders its SQL fragment.
 */
class OrderByClause
{
    /**
     * @var list<array{column: string, order: string}>
     */
    private array $orderBys = [];

    /**
     * @var ComparisonValidator
     */
    private ComparisonValidator $validator;

    /**
     * @var IdentifierQuoter
     */
    private IdentifierQuoter $quoter;

    public function __construct(ComparisonValidator $validator, IdentifierQuoter $quoter)
    {
        $this->validator = $validator;
        $this->quoter = $quoter;
    }

    /**
     * @param string $column
     * @param string $order
     * @return void
     */
    public function add(string $column, string $order): void
    {
        $this->orderBys[] = array(
            'column' => $column,
            'order' => $this->validator->direction($order),
        );
    }

    /**
     * @return void
     */
    public function clear(): void
    {
        $this->orderBys = [];
    }

    /**
     * @return list<array{column: string, order: string}>
     */
    public function all(): array
    {
        return $this->orderBys;
    }

    /**
     * Render the ORDER BY fragment (including leading space) or an empty string.
     *
     * @return string
     */
    public function toSql(): string
    {
        if (empty($this->orderBys)) {
            return '';
        }
        $parts = [];
        foreach ($this->orderBys as $orderBy) {
            $parts[] = $this->quoter->quote($orderBy['column']) . ' ' . $orderBy['order'];
        }
        return ' ORDER BY ' . implode(', ', $parts);
    }
}
