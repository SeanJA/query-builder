<?php

declare(strict_types=1);

namespace SeanJA\Sql;

use InvalidArgumentException;
use SeanJA\DbInterface;

/**
 * Optionally quotes simple identifiers using the database adapter.
 *
 * When enabled, an identifier must be a simple `schema.table.column` style
 * name (letters, digits, `_`, `$`, and `.` as the separator) or a `*`
 * wildcard segment. Anything else — SQL expressions, functions, quoted and
 * concatenated identifiers — is rejected with an InvalidArgumentException.
 *
 * This is a strict allowlist on purpose: silently passing unknown strings
 * through would reinstate exactly the injection risk that quoting is meant to
 * remove. Pass trusted SQL fragments through the raw column/table API instead.
 */
class IdentifierQuoter
{
    /**
     * Simple identifier segments, joined by dots.
     */
    private const SEGMENT_PATTERN = '/^[A-Za-z0-9_$]+$/';

    /**
     * Literal keywords that must never be quoted.
     */
    private const LITERALS = array('NULL', 'TRUE', 'FALSE');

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
     * database adapter's field quoting.
     *
     * @param mixed $identifier
     * @return mixed
     * @throws InvalidArgumentException when the identifier is not a simple name
     */
    public function quote(mixed $identifier): mixed
    {
        if (!$this->enabled || !is_string($identifier)) {
            return $identifier;
        }
        $parts = explode('.', $identifier);
        foreach ($parts as $key => $part) {
            $parts[$key] = $this->quoteSegment($part, $identifier);
        }
        return implode('.', $parts);
    }

    /**
     * Quote a single dot-delimited segment.
     *
     * @param string $segment
     * @param string $identifier The full identifier, for error messages
     * @return string
     * @throws InvalidArgumentException
     */
    private function quoteSegment(string $segment, string $identifier): string
    {
        if ($segment === '*') {
            return $segment;
        }
        if (in_array($segment, self::LITERALS, true)) {
            return $segment;
        }
        if (preg_match(self::SEGMENT_PATTERN, $segment) !== 1) {
            throw new InvalidArgumentException(
                'Cannot quote identifier "' . $identifier . '": only simple '
                . 'identifiers are supported. Use the raw column/table API for '
                . 'SQL expressions.'
            );
        }
        return $this->dbInterface->fieldQuote($segment);
    }
}
