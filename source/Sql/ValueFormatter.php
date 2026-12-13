<?php

declare(strict_types=1);

namespace SeanJA\Sql;

use InvalidArgumentException;
use SeanJA\DbInterface;

/**
 * Normalizes and formats scalar values for use in generated SQL.
 */
class ValueFormatter
{
    /**
     * @var DbInterface
     */
    private DbInterface $dbInterface;

    /**
     * @param DbInterface $dbInterface database class
     */
    public function __construct(DbInterface $dbInterface)
    {
        $this->dbInterface = $dbInterface;
    }

    /**
     * Normalize a column or value into a string, mapping NULL/TRUE/FALSE.
     *
     * @param mixed $value
     * @return string
     * @throws InvalidArgumentException
     */
    public function filter(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if ($value === true) {
            return 'TRUE';
        }
        if ($value === false) {
            return 'FALSE';
        }
        if (is_string($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        throw new InvalidArgumentException(
            'Column and value must be a scalar or null'
        );
    }

    /**
     * Escape and quote a value, or return it verbatim when escaping is off.
     *
     * @param string $value
     * @param boolean $escape
     * @return string
     */
    public function format(string $value, bool $escape): string
    {
        if (!$escape) {
            return $value;
        }
        return $this->dbInterface->quote($this->dbInterface->escape($value));
    }
}
