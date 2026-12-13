<?php

declare(strict_types=1);

namespace SeanJA\Sql;

use SeanJA\DbInterface;

/**
 * Optionally quotes simple identifiers using the database adapter.
 */
class IdentifierQuoter
{
    /**
     * @var DbInterface
     */
    private DbInterface $dbInterface;

    /**
     * @var boolean
     */
    private bool $enabled = false;

    /**
     * @param DbInterface $dbInterface database class
     */
    public function __construct(DbInterface $dbInterface)
    {
        $this->dbInterface = $dbInterface;
    }

    /**
     * @param boolean $enabled
     * @return void
     */
    public function setEnabled(bool $enabled): void
    {
        $this->enabled = $enabled;
    }

    /**
     * @return boolean
     */
    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    /**
     * Quote a simple identifier (optionally "table.column") using the
     * database adapter's field quoting. Expressions, wildcards and already
     * quoted identifiers are returned untouched.
     *
     * @param mixed $identifier
     * @return mixed
     */
    public function quote(mixed $identifier): mixed
    {
        if (!$this->enabled || !is_string($identifier)) {
            return $identifier;
        }
        if ($identifier === '*') {
            return $identifier;
        }
        if (in_array($identifier, array('NULL', 'TRUE', 'FALSE'), true)) {
            return $identifier;
        }
        if (preg_match('/[^A-Za-z0-9_.$]/', $identifier)) {
            return $identifier;
        }
        $parts = explode('.', $identifier);
        foreach ($parts as $key => $part) {
            if ($part === '*') {
                continue;
            }
            $parts[$key] = $this->dbInterface->fieldQuote($part);
        }
        return implode('.', $parts);
    }
}
