<?php

namespace SeanJA;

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
    protected $tables = array();
    /**
     * The TABLEs that will be deleted from (if any are in this array)
     * @var array
     */
    protected $deleteFroms = array();
    /**
     * The COLUMNs that are part of the query
     * @var array
     */
    protected $columns = array();
    /**
     * The WHERE conditions that are part of the query
     * @var array
     */
    protected $wheres = array();
    /**
     * The JOIN conditions that are part of the query
     * @var array
     */
    protected $joins = array();
    /**
     * The HAVING conditions that are being used in this query
     * @var array
     */
    protected $havings = array();
    /**
     * The GROUP BY conditions that are part of the query
     * @var array
     */
    protected $groupBys = array();
    /**
     * The ORDER BY conditions that are part of the query
     * @var array
     */
    protected $orderBys = array();
    /**
     * The LIMIT condition that is part of the query
     * @var int
     */
    protected $limit;
    /**
     * The OFFSET condition that is part of the query
     * @var int
     */
    protected $offset;
    /**
     * Whether simple identifiers should be quoted using the database adapter
     * @var boolean
     */
    protected $quoteIdentifiers = false;
    /**
     * The database object
     * @var DbInterface
     */
    private $dbInterface;

    /**
     *
     * @param DbInterface $dbInterface database class
     */
    public function __construct(&$dbInterface)
    {
        $this->dbInterface = $dbInterface;
    }

    /**
     * It is a get function, it returns things
     * @param string $var
     * @return mixed
     */
    public function __get($var)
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
    public function setIdentifierQuoting($enabled = true)
    {
        $this->quoteIdentifiers = (bool)$enabled;
        return $this;
    }

    /**
     * Add a table to the query
     * @param string $table the table being added
     * @param string $alias the alias of this table
     * @return QueryBuilder
     */
    public function table($table, $alias = null)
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
     * @param string $alias the alias of this table
     * @return QueryBuilder
     */
    public function column($column, $alias = null)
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
     * @param string $comparison_type Whether it is an and or an OR
     * @param boolean $escape whether or not this value will be escaped
     * @return QueryBuilder
     */
    public function where($column, $where, $comparison = '=', $escape = true)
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
    public function andWhere($column, $value, $comparison = '=', $escape = true)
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
    public function orWhere($column, $value, $comparison = '=', $escape = true)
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
    public function join($table, $conditions)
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
    public function rightJoin($table, $conditions)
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
    public function leftJoin($table, $conditions)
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
    public function straightJoin($table, $conditions)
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
    public function innerJoin($table, $conditions)
    {
        $this->pushJoin($table, $conditions, 'INNER JOIN');
        return $this;
    }

    /**
     * Add a cross join to the query
     * @param string $table
     * @param string $conditions
     * @return QueryBuilder
     */
    public function crossJoin($table, $conditions)
    {
        $this->pushJoin($table, $conditions, 'CROSS JOIN');
        return $this;
    }

    /**
     * Push an open bracket into the where stack to group OR conditions
     * @return QueryBuilder
     */
    public function beginOr()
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
    public function beginAnd()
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
    public function endOr()
    {
        $this->closedBracket();
        return $this;
    }

    /**
     * End an AND condition group
     * @return QueryBuilder
     */
    public function endAnd()
    {
        $this->closedBracket();
        return $this;
    }

    /**
     * Build a SELECT string for the current query
     * @return string
     */
    public function buildSelect()
    {
        $select = 'SELECT ' . $this->buildColumnString()
            . ' FROM ' . $this->buildTableString()
            . $this->buildJoinString()
            . $this->buildWhereString()
            . $this->buildGroupByString()
            . $this->buildHavingString()
            . $this->buildOrderByString()
            . $this->buildLimitString()
            . $this->buildOffsetString();
        return $select;
    }

    /**
     * Build a DELETE string from the current query
     * @return string
     */
    public function buildDelete()
    {
        $delete = 'DELETE ' . $this->buildDeleteFromString()
            . 'FROM ' . $this->buildTableString()
            . $this->buildJoinString()
            . $this->buildWhereString()
            . $this->buildLimitString()
            . $this->buildOffsetString();
        return $delete;
    }

    /**
     * Add a GROUP BY to the stack
     * @param string $filter The field to group by
     * @param string $order The order
     * @return QueryBuilder
     */
    public function groupBy($filter)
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
    public function clearGroupBy()
    {
        $this->groupBys = array();
        return $this;
    }

    /**
     * Add an ORDER BY to the stack
     * @param string $column The column to order by
     * @param string $order The order to sort by
     * @return QueryBuilder
     */
    public function orderBy($column, $order = 'ASC')
    {
        $order = strtoupper(trim((string)$order));
        if ($order !== 'ASC' && $order !== 'DESC') {
            throw new \InvalidArgumentException(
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
    public function clearOrderBy()
    {
        $this->orderBys = array();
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
    public function having($column, $having, $comparison = '=', $comparison_type = 'AND', $escape = true)
    {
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
    public function orHaving($column, $having, $comparison = '=', $escape = true)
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
    public function andHaving($column, $having, $comparison = '=', $escape = true)
    {
        $this->pushHaving($column, $having, $comparison, 'AND', $escape);
        return $this;
    }

    /**
     * Add a having to the conditions, clears out the where stack
     * @param mixed $column The column being compared
     * @param mixed $having The value being compared to
     * @param string $comparison The comparison being done
     * @param string $comparison_type Whether it is an and or an OR
     * @param boolean $escape whether or not this value will be escaped
     * @return QueryBuilder
     */
    public function clearHavings()
    {
        $this->havings = array();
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
    private function pushHaving($column, $having, $comparison = '=', $comparison_type = 'AND', $escape = true)
    {
        $comparison = $this->normalizeComparison($comparison);
        $comparison_type = $this->normalizeComparisonType($comparison_type);
        array_push($this->havings, array(
            'column' => $column,
            'having' => $having,
            'comparison' => $comparison,
            'comparison_type' => $comparison_type,
            'escape' => $escape
        ));
    }

    /**
     * Push a join onto the join stack
     * @param string $table
     * @param string $conditions
     * @param string $type
     */
    private function pushJoin($table, $conditions, $type)
    {
        array_push($this->joins, array(
            'table' => $table,
            'conditions' => $conditions,
            'type' => $type,
        ));
    }

    /**
     * Handle some special column value cases
     * @param mixed $column
     * @return string
     */
    private function filterColumn($column)
    {
        if ($column === null) {
            $column = 'NULL';
        } elseif ($column === true) {
            $column = 'TRUE';
        } elseif ($column === false) {
            $column = 'FALSE';
        }
        return $column;
    }

    /**
     * Validate and normalize a SQL comparison operator.
     * @param string $comparison
     * @return string
     * @throws \InvalidArgumentException
     */
    private function normalizeComparison($comparison)
    {
        $comparison = strtoupper(trim((string)$comparison));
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
            throw new \InvalidArgumentException(
                'Unsupported comparison operator: ' . $comparison
            );
        }
        return $comparison;
    }

    /**
     * Validate and normalize an AND/OR comparison type.
     * @param string $comparisonType
     * @return string
     * @throws \InvalidArgumentException
     */
    private function normalizeComparisonType($comparisonType)
    {
        $comparisonType = strtoupper(trim((string)$comparisonType));
        if ($comparisonType !== 'AND' && $comparisonType !== 'OR') {
            throw new \InvalidArgumentException(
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
    private function quoteIdentifier($identifier)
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
     * @param string $comparison_type Whether it is an AND or an OR
     * @param boolean $escape whether or not this value will be escaped
     */
    private function pushWhere($column, $value, $comparison, $comparison_type, $escape)
    {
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
        $old_value = $value;
        $value = $this->filterColumn($value);
        if ($old_value !== $value) {
            $escape = false;
        }
        array_push($this->wheres, array(
            'column' => $column,
            'value' => $value,
            'comparison' => $comparison,
            'type' => $comparison_type,
            'escape' => $escape,
        ));
    }

    /**
     * Clear the where stack
     * @return QueryBuilder
     */
    public function clearWheres()
    {
        $this->wheres = array();
        return $this;
    }

    /**
     * Set the LIMIT for the query
     * @param int $limit
     * @return QueryBuilder
     */
    public function setLimit($limit)
    {
        $new_limit = (int)$limit;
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
    public function clearLimit()
    {
        $this->limit = null;
        return $this;
    }

    /**
     * Set the LIMIT for the query
     * @param int $offset
     * @return QueryBuilder
     */
    public function setOffset($offset)
    {
        $new_offset = (int)$offset;
        if ($new_offset == $offset) {
            $this->offset = $new_offset;
        } else {
            $this->clearOffset();
        }
        return $this;
    }

    /**
     * Clear the LIMIT on the query
     * @return QueryBuilder
     */
    public function clearOffset()
    {
        $this->offset = null;
        return $this;
    }

    /**
     * Add a TABLE to the list of TABLEs to delete from
     * @param type string
     * @return QueryBuilder
     */
    public function deleteFrom($delete_from)
    {
        $this->deleteFroms[] = $delete_from;
        return $this;
    }

    /**
     * Build the COLUMN string part of the query
     * @return string
     */
    private function buildColumnString()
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
     * @return QueryBuilder
     */
    private function closedBracket()
    {
        $this->wheres[] = array(
            'bracket' => 'CLOSE',
        );
    }

    /**
     * Build the TABLE string part of the query
     * @return string
     */
    private function buildTableString()
    {
        $tables = $this->buildAliasArray($this->tables, 'table');
        $string = implode(', ', $tables);
        return $string;
    }

    /**
     * Build an alias array out of the array
     * @param array $array
     * @param string $default the value that is always there
     * @return array
     */
    private function buildAliasArray(array $array, $default)
    {
        $return = array();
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
    private function buildWhereString()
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
    private function buildJoinString()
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
    private function buildHavingString()
    {
        $string = '';
        if (!empty($this->havings)) {
            $tmp = $this->havings[0];
            $string .= ' HAVING ' . $this->quoteIdentifier($tmp['column']) . ' '
                . $tmp['comparison'] . ' '
                . $this->dbInterface->quote($this->dbInterface->escape($tmp['having']));
            $count = count($this->havings);
            for ($i = 1; $i < $count; $i++) {
                $having = $this->havings[$i];
                $string .= ' ' . $having['comparison_type'] . ' '
                    . $this->quoteIdentifier($having['column']) . ' ' . $having['comparison'] . ' '
                    . $this->dbInterface->quote($this->dbInterface->escape($having['having']));
            }
        }
        return $string;
    }

    /**
     * Build the GROUP BY part of the query
     * @return $string
     */
    private function buildGroupByString()
    {
        $string = '';
        if (!empty($this->groupBys)) {
            $string .= ' GROUP BY ';
            $tmp = array();
            foreach ($this->groupBys as $g) {
                $tmp[] = $this->quoteIdentifier($g['filter']);
            }
            $string .= implode(', ', $tmp);
        }
        return $string;
    }

    /**
     * Build the ORDER BY part of the query
     * @return $string
     */
    private function buildOrderByString()
    {
        $string = '';
        if (!empty($this->orderBys)) {
            $string .= ' ORDER BY ';
            $tmp = array();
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
    private function buildLimitString()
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
    private function buildOffsetString()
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
    private function buildDeleteFromString()
    {
        $string = '';
        if ($this->deleteFroms) {
            $tables = array();
            foreach ($this->deleteFroms as $deleteFrom) {
                $tables[] = $this->quoteIdentifier($deleteFrom);
            }
            $string .= implode(',', $tables) . ' ';
        }
        return $string;
    }
}
