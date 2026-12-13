<?php

declare(strict_types=1);

namespace SeanJA;

use SeanJA\Clause\GroupByClause;
use SeanJA\Clause\HavingClause;
use SeanJA\Clause\JoinClause;
use SeanJA\Clause\LimitOffsetClause;
use SeanJA\Clause\OrderByClause;
use SeanJA\Clause\WhereClause;
use SeanJA\Sql\ComparisonValidator;
use SeanJA\Sql\IdentifierQuoter;
use SeanJA\Sql\ValueFormatter;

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
 * @property-read int|null $limit The LIMIT condition that is part of the query
 * @property-read int|null $offset The OFFSET condition that is part of the query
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
     * The COLUMNs that are part of the DELETE FROM clause
     * @var array
     */
    protected array $deleteFroms = [];
    /**
     * The value formatter
     * @var ValueFormatter
     */
    private ValueFormatter $valueFormatter;
    /**
     * The identifier quoter
     * @var IdentifierQuoter
     */
    private IdentifierQuoter $identifierQuoter;
    /**
     * The WHERE clause
     * @var WhereClause
     */
    private WhereClause $whereClause;
    /**
     * The HAVING clause
     * @var HavingClause
     */
    private HavingClause $havingClause;
    /**
     * The JOIN clause
     * @var JoinClause
     */
    private JoinClause $joinClause;
    /**
     * The GROUP BY clause
     * @var GroupByClause
     */
    private GroupByClause $groupByClause;
    /**
     * The ORDER BY clause
     * @var OrderByClause
     */
    private OrderByClause $orderByClause;
    /**
     * The LIMIT/OFFSET clause
     * @var LimitOffsetClause
     */
    private LimitOffsetClause $limitOffsetClause;

    /**
     *
     * @param DbInterface $dbInterface database class
     */
    public function __construct(DbInterface $dbInterface)
    {
        $comparisons = new ComparisonValidator();
        $this->valueFormatter = new ValueFormatter($dbInterface);
        $this->identifierQuoter = new IdentifierQuoter($dbInterface);
        $this->whereClause = new WhereClause(
            $comparisons,
            $this->valueFormatter,
            $this->identifierQuoter
        );
        $this->havingClause = new HavingClause(
            $comparisons,
            $this->valueFormatter,
            $this->identifierQuoter
        );
        $this->joinClause = new JoinClause($this->identifierQuoter);
        $this->groupByClause = new GroupByClause($this->identifierQuoter);
        $this->orderByClause = new OrderByClause($comparisons, $this->identifierQuoter);
        $this->limitOffsetClause = new LimitOffsetClause();
    }

    /**
     * It is a get function, it returns things
     * @param string $var
     * @return mixed
     */
    public function __get(string $var)
    {
        $readers = array(
            'wheres' => fn(): array => $this->whereClause->all(),
            'joins' => fn(): array => $this->joinClause->all(),
            'havings' => fn(): array => $this->havingClause->all(),
            'groupBys' => fn(): array => $this->groupByClause->all(),
            'orderBys' => fn(): array => $this->orderByClause->all(),
            'limit' => fn(): ?int => $this->limitOffsetClause->getLimit(),
            'offset' => fn(): ?int => $this->limitOffsetClause->getOffset(),
            'quoteIdentifiers' => fn(): bool => $this->identifierQuoter->isEnabled(),
        );
        if (isset($readers[$var])) {
            return $readers[$var]();
        }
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
        $this->identifierQuoter->setEnabled($enabled);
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
        $this->columns[] = array(
            'column' => $this->valueFormatter->filter($column),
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
        $this->whereClause->reset($column, $where, $comparison, $escape);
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
        $this->whereClause->append($column, $value, $comparison, 'AND', $escape);
        return $this;
    }

    /**
     * Add an 'OR' to the conditions
     * @param mixed $column The column being compared
     * @param mixed $value The value being compared to
     * @param string $comparison The comparison being done
     * @param boolean $escape whether or not this value will be escaped
     * @return QueryBuilder
     */
    public function orWhere(mixed $column, mixed $value, string $comparison = '=', bool $escape = true): QueryBuilder
    {
        $this->whereClause->append($column, $value, $comparison, 'OR', $escape);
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
        $this->joinClause->add('JOIN', $table, $conditions);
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
        $this->joinClause->add('RIGHT JOIN', $table, $conditions);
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
        $this->joinClause->add('LEFT JOIN', $table, $conditions);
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
        $this->joinClause->add('STRAIGHT JOIN', $table, $conditions);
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
        $this->joinClause->add('INNER JOIN', $table, $conditions);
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
        $this->joinClause->add('CROSS JOIN', $table, $conditions);
        return $this;
    }

    /**
     * Push an open bracket into the where stack to group OR conditions
     * @return QueryBuilder
     */
    public function beginOr(): QueryBuilder
    {
        $this->whereClause->begin('OR');
        return $this;
    }

    /**
     * Push an open bracket into the where stack to group AND conditions
     * @return QueryBuilder
     */
    public function beginAnd(): QueryBuilder
    {
        $this->whereClause->begin('AND');
        return $this;
    }

    /**
     * End an OR condition group
     * @return QueryBuilder
     */
    public function endOr(): QueryBuilder
    {
        $this->whereClause->end();
        return $this;
    }

    /**
     * End an AND condition group
     * @return QueryBuilder
     */
    public function endAnd(): QueryBuilder
    {
        $this->whereClause->end();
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
            . $this->joinClause->toSql()
            . $this->whereClause->toSql()
            . $this->groupByClause->toSql()
            . $this->havingClause->toSql()
            . $this->orderByClause->toSql()
            . $this->limitOffsetClause->toSql();
    }

    /**
     * Build a DELETE string from the current query
     * @return string
     */
    public function buildDelete(): string
    {
        return 'DELETE ' . $this->buildDeleteFromString()
            . 'FROM ' . $this->buildTableString()
            . $this->joinClause->toSql()
            . $this->whereClause->toSql()
            . $this->limitOffsetClause->toSql();
    }

    /**
     * Add a GROUP BY to the stack
     * @param string $filter The field to group by
     * @return QueryBuilder
     */
    public function groupBy(string $filter): QueryBuilder
    {
        $this->groupByClause->add($filter);
        return $this;
    }

    /**
     * Clear the GROUP BY stack
     * @return QueryBuilder
     */
    public function clearGroupBy(): QueryBuilder
    {
        $this->groupByClause->clear();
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
        $this->orderByClause->add($column, $order);
        return $this;
    }

    /**
     * Clear the ORDER BY stack
     * @return QueryBuilder
     */
    public function clearOrderBy(): QueryBuilder
    {
        $this->orderByClause->clear();
        return $this;
    }

    /**
     * Add a having to the having stack, clears out the having stack
     * @param mixed $column The column being compared
     * @param mixed $having The value being compared to
     * @param string $comparison The comparison being done
     * @param string $comparisonType Whether it is an and or an OR
     * @param boolean $escape whether or not this value will be escaped
     * @return QueryBuilder
     */
    public function having(
        mixed $column,
        mixed $having,
        string $comparison = '=',
        string $comparisonType = 'AND',
        bool $escape = true
    ): QueryBuilder {
        $this->havingClause->reset($column, $having, $comparison, $comparisonType, $escape);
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
        $this->havingClause->append($column, $having, $comparison, 'OR', $escape);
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
        $this->havingClause->append($column, $having, $comparison, 'AND', $escape);
        return $this;
    }

    /**
     * Clear the having stack
     * @return QueryBuilder
     */
    public function clearHavings(): QueryBuilder
    {
        $this->havingClause->clear();
        return $this;
    }

    /**
     * Clear the where stack
     * @return QueryBuilder
     */
    public function clearWheres(): QueryBuilder
    {
        $this->whereClause->clear();
        return $this;
    }

    /**
     * Set the LIMIT for the query
     * @param int|float|string|null $limit
     * @return QueryBuilder
     */
    public function setLimit(int|float|string|null $limit): QueryBuilder
    {
        $this->limitOffsetClause->setLimit($limit);
        return $this;
    }

    /**
     * Clear the LIMIT on the query
     * @return QueryBuilder
     */
    public function clearLimit(): QueryBuilder
    {
        $this->limitOffsetClause->clearLimit();
        return $this;
    }

    /**
     * Set the OFFSET for the query
     * @param int|float|string|null $offset
     * @return QueryBuilder
     */
    public function setOffset(int|float|string|null $offset): QueryBuilder
    {
        $this->limitOffsetClause->setOffset($offset);
        return $this;
    }

    /**
     * Clear the OFFSET on the query
     * @return QueryBuilder
     */
    public function clearOffset(): QueryBuilder
    {
        $this->limitOffsetClause->clearOffset();
        return $this;
    }

    /**
     * Add a TABLE to the list of TABLEs to delete from
     * @param string $deleteFrom
     * @return QueryBuilder
     */
    public function deleteFrom(string $deleteFrom): QueryBuilder
    {
        $this->deleteFroms[] = $deleteFrom;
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
     * Build the TABLE string part of the query
     * @return string
     */
    private function buildTableString(): string
    {
        return implode(', ', $this->buildAliasArray($this->tables, 'table'));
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
        foreach ($array as $entry) {
            $item = $this->identifierQuoter->quote($entry[$default]);
            if ($entry['alias']) {
                $item .= ' AS ' . $this->identifierQuoter->quote($entry['alias']);
            }
            $return[] = $item;
        }
        return $return;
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
                $tables[] = $this->identifierQuoter->quote($deleteFrom);
            }
            $string .= implode(',', $tables) . ' ';
        }
        return $string;
    }
}
