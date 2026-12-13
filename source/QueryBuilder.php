<?php

declare(strict_types=1);

namespace SeanJA;

use InvalidArgumentException;

/**
 * A query builder class
 *
 * @author SeanJA <code@seanja.com>
 * @license MIT / GPLv2
 * @link http://github.com/SeanJA/query-builder
 * @property-read array $tables The TABLEs that are part of the query
 * @property-read array $columns The COLUMNs that are part of the query
 * @property-read array $wheres The WHERE conditions that are part of the query
 * @property-read array $joins The JOIN conditions that are part of the query
 * @property-read array $havings The HAVING conditions that are part of the query
 * @property-read array $groupBys The GROUP BY conditions that are part of the query
 * @property-read array $orderBys The ORDER BY conditions that are part of the query
 * @property-read array $deleteFroms The TABLES that will be deleted from in the query
 * @property-read int $limit The LIMIT condition that is part of the query
 * @property-read int $offset The OFFSET condition that is part of the query
 */
class QueryBuilder
{
    /**
     * Less than operator
     * @var string
     */
    const LESS_THAN = '<';
    /**
     * Less or equals than operator
     * @var string
     */
    const LESS_THAN_OR_EQUALS = '<=';
    /**
     * Greater than operator
     * @var string
     */
    const GREATER_THAN = '>';
    /**
     * Less than or equals operator
     * @var string
     */
    const GREATER_THAN_OR_EQUALS = '>=';
    /**
     * IS operator
     * @var string
     */
    const IS = 'IS';
    /**
     * IS NOT operator
     * @var string
     */
    const IS_NOT = 'IS NOT';
    /**
     * Equals operator
     * @var string
     */
    const EQUAL = '=';
    /**
     * Not equal operator
     * @var string
     */
    const NOT_EQUAL = '!=';
    /**
     * Like operator
     * @var string
     */
    const LIKE = 'LIKE';
    /**
     * Not Like operator
     * @var string
     */
    const NOT_LIKE = 'NOT LIKE';
    /**
     * The TABLEs that are part of the query
     * @var array
     */
    protected array $tables = [];
    /**
     * The COLUMNs that are part of the query
     * @var array
     */
    protected array $columns = [];
    /**
     * The COLUMNS that are part of the DELETE FROM clause
     * @var array
     */
    protected array $deleteFroms = [];
    /**
     * The WHERE conditions that are part of the query
     * @var array
     */
    protected array $wheres = [];
    /**
     * The JOIN conditions that are part of the query
     * @var array
     */
    protected array $joins = [];
    /**
     * The HAVING conditions that are being used in this query
     * @var array
     */
    protected array $havings = [];
    /**
     * The GROUP BY conditions that are part of the query
     * @var array
     */
    protected array $groupBys = [];
    /**
     * The ORDER BY conditions that are part of the query
     * @var array
     */
    protected array $orderBys = [];
    /**
     * The LIMIT condition that is part of the query
     * @var int|null
     */
    protected ?int $limit = null;
    /**
     * The OFFSET condition that is part of the query
     * @var int|null
     */
    protected ?int $offset = null;
    /**
     * Whether simple identifiers should be quoted using the database adapter
     * @var boolean
     */
    protected bool $quoteIdentifiers = false;
    /**
     * The database object
     * @var DbInterface
     */
    private DbInterface $dbInterface;

    /**
     *
     * @param DbInterface $dbInterface database class
     */
    public function __construct(DbInterface $dbInterface)
    {
        $this->dbInterface = $dbInterface;
    }

    /**
     * It is a get function, it returns things
     * @param string $var
     * @return mixed
     */
    public function __get(string $var)
    {
        return $this->$var;
    }

    /**
     * Enable or disable quoting of simple identifiers (tables, columns,
     * aliases, GROUP BY/ORDER BY fields) via the database adapter.
     *
     * Expressions (anything containing spaces, operators or parentheses, such
     * as "COUNT(*)" or "1 = 1") are always passed through untouched.
     *
     * @param boolean $enabled
     * @return QueryBuilder
     */
    public function setIdentifierQuoting(bool $enabled = true): QueryBuilder
    {
        $this->quoteIdentifiers = $enabled;
        return $this;
    }

    /**
     * Add a table to the query
     * @param string $table the table being added
     * @param ?string $alias the alias of this table
     * @return QueryBuilder
     */
    public function table(string $table, ?string $alias = null): QueryBuilder
    {
        $this->tables[] = array(
            'table' => $table,
            'alias' => $alias
        );
        return $this;
    }

    /**
     * Add a column to the query
     * @param mixed $column the column being added
     * @param ?string $alias the alias of this table
     * @return QueryBuilder
     */
    public function column(mixed $column, ?string $alias = null): QueryBuilder
    {
        $column = $this->filterColumn($column);
        $this->columns[] = array(
            'column' => $column,
            'alias' => $alias
        );
        return $this;
    }

    /**
     * Add a where to the conditions, clears out the where stack
     * @param mixed $column The column being compared
     * @param mixed $where The value being compared to
     * @param string $comparison The comparison being done
     * @param boolean $escape whether or not this value will be escaped
     * @return QueryBuilder
     */
    public function where(mixed $column, mixed $where, string $comparison = '=', bool $escape = true): QueryBuilder
    {
        $this->clearWheres();
        $this->pushWhere($column, $where, $comparison, null, $escape);
        return $this;
    }

    /**
     * Add an 'AND' to the conditions
     * @param mixed $column The column being compared
     * @param mixed $value The value being compared to
     * @param string $comparison The comparison being done
     * @param boolean $escape whether or not this value will be escaped
     * @return QueryBuilder
     */
    public function andWhere(mixed $column, mixed $value, string $comparison = '=', bool $escape = true): QueryBuilder
    {
        $this->pushWhere($column, $value, $comparison, 'AND', $escape);
        return $this;
    }

    /**
     * Add an 'AND' to the conditions
     * @param mixed $column The column being compared
     * @param mixed $value The value being compared to
     * @param string $comparison The comparison being done
     * @param boolean $escape whether or not this value will be escaped
     * @return QueryBuilder
     */
    public function orWhere(mixed $column, mixed $value, string $comparison = '=', bool $escape = true): QueryBuilder
    {
        $this->pushWhere($column, $value, $comparison, 'OR', $escape);
        return $this;
    }

    /**
     * Add a join to the query
     * @param string $table
     * @param string $conditions
     * @return QueryBuilder
     */
    public function join(string $table, string $conditions): QueryBuilder
    {
        $this->pushJoin($table, $conditions, 'JOIN');
        return $this;
    }

    /**
     * Add a right join to the query
     * @param string $table
     * @param string $conditions
     * @return QueryBuilder
     */
    public function rightJoin(string $table, string $conditions): QueryBuilder
    {
        $this->pushJoin($table, $conditions, 'RIGHT JOIN');
        return $this;
    }

    /**
     * Add a left join to the query
     * @param string $table
     * @param string $conditions
     * @return QueryBuilder
     */
    public function leftJoin(string $table, string $conditions): QueryBuilder
    {
        $this->pushJoin($table, $conditions, 'LEFT JOIN');
        return $this;
    }

    /**
     * Add a straight join to the query
     * @param string $table
     * @param string $conditions
     * @return QueryBuilder
     */
    public function straightJoin(string $table, string $conditions): QueryBuilder
    {
        $this->pushJoin($table, $conditions, 'STRAIGHT JOIN');
        return $this;
    }

    /**
     * Add an inner join to the query
     * @param string $table
     * @param string $conditions
     * @return QueryBuilder
     */
    public function innerJoin(string $table, string $conditions): QueryBuilder
    {
        $this->pushJoin($table, $conditions, 'INNER JOIN');
        return $this;
    }

    /**
     * Add a cross-join to the query
     * @param string $table
     * @param string $conditions
     * @return QueryBuilder
     */
    public function crossJoin(string $table, string $conditions): QueryBuilder
    {
        $this->pushJoin($table, $conditions, 'CROSS JOIN');
        return $this;
    }

    /**
     * Push an open bracket into the where stack to group OR conditions
     * @return QueryBuilder
     */
    public function beginOr(): QueryBuilder
    {
        $this->wheres[] = array(
            'bracket' => 'OPEN',
            'type' => 'OR'
        );
        return $this;
    }

    /**
     * Push an open bracket into the where stack to group AND conditions
     * @return QueryBuilder
     */
    public function beginAnd(): QueryBuilder
    {
        $this->wheres[] = array(
            'bracket' => 'OPEN',
            'type' => 'AND'
        );
        return $this;
    }

    /**
     * End an OR condition group
     * @return QueryBuilder
     */
    public function endOr(): QueryBuilder
    {
        $this->closedBracket();
        return $this;
    }

    /**
     * End an AND condition group
     * @return QueryBuilder
     */
    public function endAnd(): QueryBuilder
    {
        $this->closedBracket();
        return $this;
    }

    /**
     * Build a SELECT string for the current query
     * @return string
     */
    public function buildSelect(): string
    {
        return 'SELECT ' . $this->buildColumnString()
            . ' FROM ' . $this->buildTableString()
            . $this->buildJoinString()
            . $this->buildWhereString()
            . $this->buildGroupByString()
            . $this->buildHavingString()
            . $this->buildOrderByString()
            . $this->buildLimitString()
            . $this->buildOffsetString();
    }

    /**
     * Build a DELETE string from the current query
     * @return string
     */
    public function buildDelete(): string
    {
        return 'DELETE ' . $this->buildDeleteFromString()
            . 'FROM ' . $this->buildTableString()
            . $this->buildJoinString()
            . $this->buildWhereString()
            . $this->buildLimitString()
            . $this->buildOffsetString();
    }

    /**
     * Add a GROUP BY to the stack
     * @param string $filter The field to group by
     * @return QueryBuilder
     */
    public function groupBy(string $filter): QueryBuilder
    {
        $this->groupBys[] = array(
            'filter' => $filter
        );
        return $this;
    }

    /**
     * Clear the GROUP BY stack
     * @return QueryBuilder
     */
    public function clearGroupBy(): QueryBuilder
    {
        $this->groupBys = [];
        return $this;
    }

    /**
     * Add an ORDER BY to the stack
     * @param string $column The column to order by
     * @param string $order The order to sort by
     * @return QueryBuilder
     */
    public function orderBy(string $column, string $order = 'ASC'): QueryBuilder
    {
        $order = strtoupper(trim($order));
        if ($order !== 'ASC' && $order !== 'DESC') {
            throw new InvalidArgumentException(
                'Order must be ASC or DESC: ' . $order
            );
        }
        $this->orderBys[] = array(
            'column' => $column,
            'order' => $order,
        );
        return $this;
    }

    /**
     * Clear the ORDER BY stack
     * @return QueryBuilder
     */
    public function clearOrderBy(): QueryBuilder
    {
        $this->orderBys = [];
        return $this;
    }

    /**
     * Add a having to the having stack, clears out the having stack
     * @param mixed $column The column being compared
     * @param mixed $having The value being compared to
     * @param string $comparison The comparison being done
     * @param string $comparison_type Whether it is an and or an OR
     * @param boolean $escape whether or not this value will be escaped
     * @return QueryBuilder
     */
    public function having(
        mixed $column,
        mixed $having,
        string $comparison = '=',
        string $comparison_type = 'AND',
        bool $escape = true
    ): QueryBuilder {
        $this->clearHavings();
        $this->pushHaving($column, $having, $comparison, $comparison_type, $escape);
        return $this;
    }

    /**
     * Add a having to the having stack
     * @param mixed $column The column being compared
     * @param mixed $having The value being compared to
     * @param string $comparison The comparison being done
     * @param boolean $escape whether or not this value will be escaped
     * @return QueryBuilder
     */
    public function orHaving(mixed $column, mixed $having, string $comparison = '=', bool $escape = true): QueryBuilder
    {
        $this->pushHaving($column, $having, $comparison, 'OR', $escape);
        return $this;
    }

    /**
     * Add a having to the having stack
     * @param mixed $column The column being compared
     * @param mixed $having The value being compared to
     * @param string $comparison The comparison being done
     * @param boolean $escape whether or not this value will be escaped
     * @return QueryBuilder
     */
    public function andHaving(mixed $column, mixed $having, string $comparison = '=', bool $escape = true): QueryBuilder
    {
        $this->pushHaving($column, $having, $comparison, 'AND', $escape);
        return $this;
    }

    /**
     * Add a having to the conditions, clears out the where stack
     * @return QueryBuilder
     */
    public function clearHavings(): QueryBuilder
    {
        $this->havings = [];
        return $this;
    }

    /**
     * Add a having to the conditions, clears out the where stack
     * @param mixed $column The column being compared
     * @param mixed $having The value being compared to
     * @param string $comparison The comparison being done
     * @param string $comparison_type Whether it is an and or an OR
     * @param boolean $escape whether or not this value will be escaped
     */
    private function pushHaving(
        mixed  $column,
        mixed  $having,
        string $comparison = '=',
        string $comparison_type = 'AND',
        bool   $escape = true
    ): void {
        $comparison = $this->normalizeComparison($comparison);
        $comparison_type = $this->normalizeComparisonType($comparison_type);
        $is_literal = is_bool($having) || $having === null;
        $column = $this->filterColumn($column);
        $having = $this->filterColumn($having);
        if ($is_literal) {
            $escape = false;
        }
        $this->havings[] = array(
            'column' => $column,
            'having' => $having,
            'comparison' => $comparison,
            'comparison_type' => $comparison_type,
            'escape' => $escape
        );
    }

    /**
     * Push a join onto the join stack
     * @param string $table
     * @param string $conditions
     * @param string $type
     */
    private function pushJoin(string $table, string $conditions, string $type): void
    {
        $this->joins[] = array(
            'table' => $table,
            'conditions' => $conditions,
            'type' => $type,
        );
    }

    /**
     * Handle some special column value cases
     * @param mixed $column
     * @return string
     */
    private function filterColumn(mixed $column): string
    {
        if ($column === null) {
            return 'NULL';
        }
        if ($column === true) {
            return 'TRUE';
        }
        if ($column === false) {
            return 'FALSE';
        }
        if (is_string($column)) {
            return $column;
        }
        if (is_int($column) || is_float($column)) {
            return (string) $column;
        }
        throw new InvalidArgumentException(
            'Column and value must be a scalar or null'
        );
    }

    /**
     * Validate and normalize a SQL comparison operator.
     * @param string $comparison
     * @return string
     * @throws InvalidArgumentException
     */
    private function normalizeComparison(string $comparison): string
    {
        $comparison = strtoupper(trim($comparison));
        $allowed = array(
            self::LESS_THAN,
            self::LESS_THAN_OR_EQUALS,
            self::GREATER_THAN,
            self::GREATER_THAN_OR_EQUALS,
            self::EQUAL,
            self::NOT_EQUAL,
            '<>',
            self::IS,
            self::IS_NOT,
            self::LIKE,
            self::NOT_LIKE,
        );
        if (!in_array($comparison, $allowed, true)) {
            throw new InvalidArgumentException(
                'Unsupported comparison operator: ' . $comparison
            );
        }
        return $comparison;
    }

    /**
     * Validate and normalize an AND/OR comparison type.
     * @param string $comparisonType
     * @return string
     * @throws InvalidArgumentException
     */
    private function normalizeComparisonType(string $comparisonType): string
    {
        $comparisonType = strtoupper(trim($comparisonType));
        if ($comparisonType !== 'AND' && $comparisonType !== 'OR') {
            throw new InvalidArgumentException(
                'Comparison type must be AND or OR: ' . $comparisonType
            );
        }
        return $comparisonType;
    }

    /**
     * Quote a simple identifier (optionally "table.column") using the
     * database adapter's field quoting. Expressions, wildcards and already
     * quoted identifiers are returned untouched.
     * @param mixed $identifier
     * @return mixed
     */
    private function quoteIdentifier(mixed $identifier): mixed
    {
        if (!$this->quoteIdentifiers || !is_string($identifier)) {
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

    /**
     * Push another value onto the where stack
     * @param mixed $column The column being compared
     * @param mixed $value The value being compared to
     * @param string $comparison The comparison being done
     * @param ?string $comparison_type Whether it is an AND or an OR
     * @param boolean $escape whether or not this value will be escaped
     */
    private function pushWhere(
        mixed  $column,
        mixed  $value,
        string $comparison,
        ?string $comparison_type,
        bool   $escape
    ): void {
        $comparison = $this->normalizeComparison($comparison);
        if ($comparison_type !== null) {
            $comparison_type = $this->normalizeComparisonType($comparison_type);
        }
        $is_null = ($value === null);
        if ($is_null) {
            if ($comparison === self::EQUAL) {
                $comparison = self::IS;
            } elseif ($comparison === self::NOT_EQUAL || $comparison === '<>') {
                $comparison = self::IS_NOT;
            }
        }
        $column = $this->filterColumn($column);
        $is_literal = $is_null || is_bool($value);
        $value = $this->filterColumn($value);
        if ($is_literal) {
            $escape = false;
        }
        $this->wheres[] = array(
            'column' => $column,
            'value' => $value,
            'comparison' => $comparison,
            'type' => $comparison_type,
            'escape' => $escape,
        );
    }

    /**
     * Clear the where stack
     * @return QueryBuilder
     */
    public function clearWheres(): QueryBuilder
    {
        $this->wheres = [];
        return $this;
    }

    /**
     * Set the LIMIT for the query
     * @param int|float|string|null $limit
     * @return QueryBuilder
     */
    public function setLimit(int|float|string|null $limit): QueryBuilder
    {
        if ($limit === null) {
            return $this->clearLimit();
        }
        $new_limit = (int) $limit;
        if ($new_limit == $limit) {
            $this->limit = $new_limit;
        } else {
            $this->clearLimit();
        }
        return $this;
    }

    /**
     * Clear the LIMIT on the query
     * @return QueryBuilder
     */
    public function clearLimit(): QueryBuilder
    {
        $this->limit = null;
        return $this;
    }

    /**
     * Set the OFFSET for the query
     * @param int|float|string|null $offset
     * @return QueryBuilder
     */
    public function setOffset(int|float|string|null $offset): QueryBuilder
    {
        if ($offset === null) {
            return $this->clearOffset();
        }
        $new_offset = (int) $offset;
        if ($new_offset == $offset) {
            $this->offset = $new_offset;
        } else {
            $this->clearOffset();
        }
        return $this;
    }

    /**
     * Clear the OFFSET on the query
     * @return QueryBuilder
     */
    public function clearOffset(): QueryBuilder
    {
        $this->offset = null;
        return $this;
    }

    /**
     * Add a TABLE to the list of TABLEs to delete from
     * @param string $delete_from
     * @return QueryBuilder
     */
    public function deleteFrom(string $delete_from): QueryBuilder
    {
        $this->deleteFroms[] = $delete_from;
        return $this;
    }

    /**
     * Build the COLUMN string part of the query
     * @return string
     */
    private function buildColumnString(): string
    {
        $columns = $this->buildAliasArray($this->columns, 'column');
        $string = implode(', ', $columns);
        if ($string === '') {
            $string = '*';
        }
        return $string;
    }

    /**
     * Push a closing bracket into the where stack to end the grouping of conditions
     * @return void
     */
    private function closedBracket(): void
    {
        $this->wheres[] = array(
            'bracket' => 'CLOSE',
        );
    }

    /**
     * Build the TABLE string part of the query
     * @return string
     */
    private function buildTableString(): string
    {
        $tables = $this->buildAliasArray($this->tables, 'table');
        return implode(', ', $tables);
    }

    /**
     * Build an alias array out of the array
     * @param array $array
     * @param string $default the value that is always there
     * @return array
     */
    private function buildAliasArray(array $array, string $default): array
    {
        $return = [];
        foreach ($array as $a) {
            $temp = $this->quoteIdentifier($a[$default]);
            if ($a['alias']) {
                $temp .= ' AS ' . $this->quoteIdentifier($a['alias']);
            }
            $return[] = $temp;
        }
        return $return;
    }

    /**
     * Build the WHERE string part of the query
     * @return string
     */
    private function buildWhereString(): string
    {
        $first = true;
        $afterOpen = false;
        $string = '';
        foreach ($this->wheres as $w) {
            if (isset($w['bracket'])) {
                if ($w['bracket'] === 'OPEN') {
                    if (!$first && !$afterOpen) {
                        $string .= ' ' . $w['type'] . ' ';
                    }
                    $string .= '( ';
                    $afterOpen = true;
                } else {
                    $string .= ' )';
                    $afterOpen = false;
                }
            } else {
                if (!$first && !$afterOpen) {
                    $string .= ' ' . $w['type'] . ' ';
                }
                $string .= $this->quoteIdentifier($w['column']) . ' ' . $w['comparison'] . ' ';
                if ($w['escape']) {
                    $string .= $this->dbInterface->quote($this->dbInterface->escape($w['value']));
                } else {
                    $string .= $w['value'];
                }
                $afterOpen = false;
            }
            $first = false;
        }
        if ($string !== '') {
            $string = ' WHERE ' . $string;
        }
        return $string;
    }

    /**
     * Build the JOIN string part of the query
     * @return string
     */
    private function buildJoinString(): string
    {
        $string = '';
        foreach ($this->joins as $j) {
            $string .= ' ' . $j['type'] . ' ' . $this->quoteIdentifier($j['table']) . ' ON (' . $j['conditions'] . ')';
        }
        return $string;
    }

    /**
     * Build the having part of the query
     * @return string
     */
    private function buildHavingString(): string
    {
        $string = '';
        if (!empty($this->havings)) {
            $tmp = $this->havings[0];
            $string .= ' HAVING ' . $this->quoteIdentifier($tmp['column']) . ' '
                . $tmp['comparison'] . ' ' . $this->formatHavingValue($tmp);
            $count = count($this->havings);
            for ($i = 1; $i < $count; $i++) {
                $having = $this->havings[$i];
                $string .= ' ' . $having['comparison_type'] . ' '
                    . $this->quoteIdentifier($having['column']) . ' ' . $having['comparison'] . ' '
                    . $this->formatHavingValue($having);
            }
        }
        return $string;
    }

    /**
     * Render a HAVING value, quoting strings but leaving literals such as
     * numbers and NULL/TRUE/FALSE unquoted.
     * @param array $having
     * @return string
     */
    private function formatHavingValue(array $having): string
    {
        if ($having['escape']) {
            return $this->dbInterface->quote($this->dbInterface->escape($having['having']));
        }
        return $having['having'];
    }

    /**
     * Build the GROUP BY part of the query
     * @return string
     */
    private function buildGroupByString(): string
    {
        $string = '';
        if (!empty($this->groupBys)) {
            $string .= ' GROUP BY ';
            $tmp = [];
            foreach ($this->groupBys as $g) {
                $tmp[] = $this->quoteIdentifier($g['filter']);
            }
            $string .= implode(', ', $tmp);
        }
        return $string;
    }

    /**
     * Build the ORDER BY part of the query
     * @return string
     */
    private function buildOrderByString(): string
    {
        $string = '';
        if (!empty($this->orderBys)) {
            $string .= ' ORDER BY ';
            $tmp = [];
            foreach ($this->orderBys as $o) {
                $tmp[] = $this->quoteIdentifier($o['column']) . ' ' . $o['order'];
            }
            $string .= implode(', ', $tmp);
        }
        return $string;
    }

    /**
     * Build the LIMIT part of the query
     * @return string
     */
    private function buildLimitString(): string
    {
        $string = '';
        if ($this->limit !== null) {
            $string .= ' LIMIT ' . $this->limit;
        }
        return $string;
    }

    /**
     * Build the OFFSET part of the query
     * @return string
     */
    private function buildOffsetString(): string
    {
        $string = '';
        if ($this->offset !== null && $this->limit !== null) {
            $string .= ' OFFSET ' . $this->offset;
        }
        return $string;
    }

    /**
     * List the tables to delete from
     * @return string
     */
    private function buildDeleteFromString(): string
    {
        $string = '';
        if ($this->deleteFroms) {
            $tables = [];
            foreach ($this->deleteFroms as $deleteFrom) {
                $tables[] = $this->quoteIdentifier($deleteFrom);
            }
            $string .= implode(',', $tables) . ' ';
        }
        return $string;
    }
}
