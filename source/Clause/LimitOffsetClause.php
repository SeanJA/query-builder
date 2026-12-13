<?php

declare(strict_types=1);

namespace SeanJA\Clause;

/**
 * Owns the LIMIT/OFFSET values and renders their SQL fragment.
 */
class LimitOffsetClause
{
    /**
     * @var int|null
     */
    private ?int $limit = null;

    /**
     * @var int|null
     */
    private ?int $offset = null;

    /**
     * @param int|float|string|null $limit
     * @return void
     */
    public function setLimit(int|float|string|null $limit): void
    {
        if ($limit === null) {
            $this->limit = null;
            return;
        }
        $newLimit = (int) $limit;
        $this->limit = ($newLimit == $limit) ? $newLimit : null;
    }

    /**
     * @return void
     */
    public function clearLimit(): void
    {
        $this->limit = null;
    }

    /**
     * @param int|float|string|null $offset
     * @return void
     */
    public function setOffset(int|float|string|null $offset): void
    {
        if ($offset === null) {
            $this->offset = null;
            return;
        }
        $newOffset = (int) $offset;
        $this->offset = ($newOffset == $offset) ? $newOffset : null;
    }

    /**
     * @return void
     */
    public function clearOffset(): void
    {
        $this->offset = null;
    }

    /**
     * @return int|null
     */
    public function getLimit(): ?int
    {
        return $this->limit;
    }

    /**
     * @return int|null
     */
    public function getOffset(): ?int
    {
        return $this->offset;
    }

    /**
     * Render the LIMIT/OFFSET fragment (including leading spaces).
     *
     * @return string
     */
    public function toSql(): string
    {
        $sql = '';
        if ($this->limit !== null) {
            $sql .= ' LIMIT ' . $this->limit;
        }
        if ($this->offset !== null && $this->limit !== null) {
            $sql .= ' OFFSET ' . $this->offset;
        }
        return $sql;
    }
}
