<?php

declare(strict_types=1);

namespace SeanJA\Clause;

use InvalidArgumentException;

/**
 * Owns the LIMIT/OFFSET values and renders their SQL fragment.
 *
 * MySQL (the default dialect) requires a LIMIT before an OFFSET; call
 * {@see allowOffsetWithoutLimit()} to render SQL-standard `OFFSET` on its own.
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
     * @var boolean
     */
    private bool $offsetWithoutLimit = false;

    /**
     * @param int|float|string|null $limit
     * @return void
     * @throws InvalidArgumentException
     */
    public function setLimit(int|float|string|null $limit): void
    {
        $this->limit = $this->normalize($limit, 'LIMIT');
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
     * @throws InvalidArgumentException
     */
    public function setOffset(int|float|string|null $offset): void
    {
        $this->offset = $this->normalize($offset, 'OFFSET');
    }

    /**
     * @return void
     */
    public function clearOffset(): void
    {
        $this->offset = null;
    }

    /**
     * Render OFFSET even when no LIMIT is set (SQL standard / PostgreSQL).
     *
     * @param boolean $allow
     * @return void
     */
    public function allowOffsetWithoutLimit(bool $allow = true): void
    {
        $this->offsetWithoutLimit = $allow;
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
        $rendersOffset = $this->limit !== null || $this->offsetWithoutLimit;
        if ($this->offset !== null && $rendersOffset) {
            $sql .= ' OFFSET ' . $this->offset;
        }
        return $sql;
    }

    /**
     * Normalize a limit or offset, rejecting anything that is not a
     * non-negative integer.
     *
     * @param int|float|string|null $value
     * @param string $name
     * @return int|null
     * @throws InvalidArgumentException
     */
    private function normalize(int|float|string|null $value, string $name): ?int
    {
        if ($value === null) {
            return null;
        }
        if (is_float($value)) {
            if (!is_finite($value) || $value !== floor($value)) {
                throw new InvalidArgumentException(
                    $name . ' must be an integer, got ' . $value
                );
            }
            $value = (int) $value;
        }
        if (is_string($value)) {
            $parsed = filter_var($value, FILTER_VALIDATE_INT);
            if ($parsed === false) {
                throw new InvalidArgumentException(
                    $name . ' must be an integer, got "' . $value . '"'
                );
            }
            $value = $parsed;
        }
        if ($value < 0) {
            throw new InvalidArgumentException(
                $name . ' must be zero or greater, got ' . $value
            );
        }
        return $value;
    }
}
