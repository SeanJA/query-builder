<?php

declare(strict_types=1);

namespace SeanJA;

use InvalidArgumentException;
use LogicException;
use SeanJA\Clause\GroupByClause;
use SeanJA\Clause\HavingClause;
use SeanJA\Clause\JoinClause;
use SeanJA\Clause\LimitOffsetClause;
use SeanJA\Clause\OrderByClause;
use SeanJA\Clause\WhereClause;
use SeanJA\Sql\Comparison;
use SeanJA\Sql\ComparisonValidator;
use SeanJA\Sql\ConditionNormalizer;
use SeanJA\Sql\IdentifierQuoter;
use SeanJA\Sql\ValueFormatter;

/**
 * A query builder class
 *
 * @author SeanJA <code@seanja.com>
 * @license MIT / GPLv2
 * @link http://github.com/SeanJA/query-builder
 * @phpstan-type TableEntry array{table: string, alias: ?string, raw?: bool}
 * @phpstan-type ColumnEntry array{column: string, alias: ?string, raw?: true}
 * @phpstan-type ConditionEntry array{column: string, value: string, comparison: string, type: ?string, escape: bool}
 * @phpstan-type BracketEntry array{bracket: 'OPEN', type: string}|array{bracket: 'CLOSE'}
 * @property-read list<TableEntry> $tables The TABLEs that are part of the query
 * @property-read list<ColumnEntry> $columns The COLUMNs that are part of the query
 * @property-read list<ConditionEntry|BracketEntry> $wheres The WHERE conditions that are part of the query
 * @property-read list<array{table: string, conditions: string, type: string}> $joins The JOIN conditions that are part of the query
 * @property-read list<array{column: string, value: string, comparison: string, type: string, escape: bool}> $havings The HAVING conditions that are part of the query
 * @property-read list<array{filter: string}> $groupBys The GROUP BY conditions that are part of the query
 * @property-read list<array{column: string, order: string}> $orderBys The ORDER BY conditions that are part of the query
 * @property-read list<string> $deleteFroms The TABLES that will be deleted from in the query
 * @property-read int|null $limit The LIMIT condition that is part of the query
 * @property-read int|null $offset The OFFSET condition that is part of the query
 * @property-read boolean $quoteIdentifiers Whether identifier quoting is enabled
 */
class QueryBuilder
{
    /**
     * Less than operator
     *
     * @deprecated Use {@see Comparison::LessThan} instead.
     */
    public const LESS_THAN = Comparison::LessThan->value;
    /**
     * Less or equals than operator
     *
     * @deprecated Use {@see Comparison::LessThanOrEquals} instead.
     */
    public const LESS_THAN_OR_EQUALS = Comparison::LessThanOrEquals->value;
    /**
     * Greater than operator
     *
     * @deprecated Use {@see Comparison::GreaterThan} instead.
     */
    public const GREATER_THAN = Comparison::GreaterThan->value;
    /**
     * Less than or equals operator
     *
     * @deprecated Use {@see Comparison::GreaterThanOrEquals} instead.
     */
    public const GREATER_THAN_OR_EQUALS = Comparison::GreaterThanOrEquals->value;
    /**
     * IS operator
     *
     * @deprecated Use {@see Comparison::Is} instead.
     */
    public const IS = Comparison::Is->value;
    /**
     * IS NOT operator
     *
     * @deprecated Use {@see Comparison::IsNot} instead.
     */
    public const IS_NOT = Comparison::IsNot->value;
    /**
     * Equals operator
     *
     * @deprecated Use {@see Comparison::Equal} instead.
     */
    public const EQUAL = Comparison::Equal->value;
    /**
     * Not equal operator
     *
     * @deprecated Use {@see Comparison::NotEqual} instead.
     */
    public const NOT_EQUAL = Comparison::NotEqual->value;
    /**
     * Like operator
     *
     * @deprecated Use {@see Comparison::Like} instead.
     */
    public const LIKE = Comparison::Like->value;
    /**
     * Not Like operator
     *
     * @deprecated Use {@see Comparison::NotLike} instead.
     */
    public const NOT_LIKE = Comparison::NotLike->value;
    /**
     * The TABLEs that are part of the query
     *
     * @var list<TableEntry>
     */
    protected array $tables = [];
    /**
     * The COLUMNs that are part of the query
     *
     * @var list<ColumnEntry>
     */
    protected array $columns = [];
    /**
     * The COLUMNs that are part of the DELETE FROM clause
     *
     * @var list<string>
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
        $normalizer = new ConditionNormalizer($comparisons, $this->valueFormatter);
        $this->whereClause = new WhereClause(
            $comparisons,
            $normalizer,
            $this->valueFormatter,
            $this->identifierQuoter
        );
        $this->havingClause = new HavingClause(
            $comparisons,
            $normalizer,
            $this->valueFormatter,
            $this->identifierQuoter
        );
        $this->joinClause = new JoinClause($this->identifierQuoter);
        $this->groupByClause = new GroupByClause($this->identifierQuoter);
        $this->orderByClause = new OrderByClause($comparisons, $this->identifierQuoter);
        $this->limitOffsetClause = new LimitOffsetClause();
    }

    /**
     * Read-only access to the query's internal stacks.
     *
     * Only the documented properties are exposed; anything else is a
     * programming error and throws rather than leaking an internal object.
     *
     * @param string $var
     * @return mixed
     * @throws LogicException when the property is not a documented reader
     */
    public function __get(string $var)
    {
        $readers = array(
            'tables' => fn(): array => $this->tables,
            'columns' => fn(): array => $this->columns,
            'deleteFroms' => fn(): array => $this->deleteFroms,
            'wheres' => fn(): array => $this->whereClause->all(),
            'joins' => fn(): array => $this->joinClause->all(),
            'havings' => fn(): array => $this->havingClause->all(),
            'groupBys' => fn(): array => $this->groupByClause->all(),
            'orderBys' => fn(): array => $this->orderByClause->all(),
            'limit' => fn(): ?int => $this->limitOffsetClause->getLimit(),
            'offset' => fn(): ?int => $this->limitOffsetClause->getOffset(),
            'quoteIdentifiers' => fn(): bool => $this->identifierQuoter->isEnabled(),
        );
        if (!array_key_exists($var, $readers)) {
            throw new LogicException(
                'Unknown query property "' . $var . '". Readable properties are: '
                . implode(', ', array_keys($readers))
            );
        }
        return $readers[$var]();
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
        $this->tables[] = $this->tableEntry($table, $alias);
        return $this;
    }

    /**
     * Add a table described by a raw SQL expression (a subquery, say).
     *
     * The expression is inserted verbatim: only use this with SQL you control.
     *
     * @param string $expression the table expression, e.g. "(SELECT ...) AS t"
     * @return QueryBuilder
     */
    public function rawTable(string $expression): QueryBuilder
    {
        $this->tables[] = array(
            'table' => $this->assertNotEmpty($expression, 'Table expression'),
            'alias' => null,
            'raw' => true,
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
        $this->columns[] = $this->columnEntry($column, $alias, false);
        return $this;
    }

    /**
     * Add a column described by a raw SQL expression, e.g. "COUNT(*)".
     *
     * The expression is inserted verbatim and is not affected by identifier
     * quoting: only use this with SQL you control.
     *
     * @param string $expression the column expression
     * @param ?string $alias the alias of this column
     * @return QueryBuilder
     */
    public function rawColumn(string $expression, ?string $alias = null): QueryBuilder
    {
        $this->columns[] = $this->columnEntry($expression, $alias, true);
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
     * @throws LogicException when no table has been added
     */
    public function buildSelect(): string
    {
        $this->assertTables();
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
     * @throws LogicException when no table has been added
     */
    public function buildDelete(): string
    {
        $this->assertTables();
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
        $filter = $this->assertNotEmpty($filter, 'GROUP BY field');
        $this->validateIdentifier($filter);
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
        $column = $this->assertNotEmpty($column, 'ORDER BY column');
        $this->validateIdentifier($column);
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
     * Render OFFSET even when no LIMIT is set.
     *
     * The default dialect (MySQL) requires a LIMIT before an OFFSET. Enable
     * this for SQL-standard / PostgreSQL style queries.
     *
     * @param boolean $allow
     * @return QueryBuilder
     */
    public function allowOffsetWithoutLimit(bool $allow = true): QueryBuilder
    {
        $this->limitOffsetClause->allowOffsetWithoutLimit($allow);
        return $this;
    }

    /**
     * Add a TABLE to the list of TABLEs to delete from
     * @param string $deleteFrom
     * @return QueryBuilder
     */
    public function deleteFrom(string $deleteFrom): QueryBuilder
    {
        $deleteFrom = $this->assertNotEmpty($deleteFrom, 'Delete target');
        $this->validateIdentifier($deleteFrom);
        $this->deleteFroms[] = $deleteFrom;
        return $this;
    }

    /**
     * Build the COLUMN string part of the query
     * @return string
     */
    private function buildColumnString(): string
    {
        if ($this->columns === []) {
            return '*';
        }
        $columns = [];
        foreach ($this->columns as $entry) {
            $columns[] = $this->buildAliasedItem(
                $entry['column'],
                $entry['alias'],
                $entry['raw'] ?? false
            );
        }
        return implode(', ', $columns);
    }

    /**
     * Build the TABLE string part of the query
     * @return string
     */
    private function buildTableString(): string
    {
        $tables = [];
        foreach ($this->tables as $entry) {
            $tables[] = $this->buildAliasedItem(
                $entry['table'],
                $entry['alias'],
                $entry['raw'] ?? false
            );
        }
        return implode(', ', $tables);
    }

    /**
     * Render one identifier plus its optional alias.
     *
     * @param string $value
     * @param ?string $alias
     * @param boolean $raw whether the value is a trusted SQL expression
     * @return string
     */
    private function buildAliasedItem(string $value, ?string $alias, bool $raw): string
    {
        $item = $raw ? $value : (string) $this->identifierQuoter->quote($value);
        if ($alias !== null && $alias !== '') {
            $item .= ' AS ' . $this->identifierQuoter->quote($alias);
        }
        return $item;
    }

    /**
     * Build a table stack entry.
     *
     * @param string $table
     * @param ?string $alias
     * @return TableEntry
     */
    private function tableEntry(string $table, ?string $alias): array
    {
        $table = $this->assertNotEmpty($table, 'Table name');
        $this->validateIdentifier($table);
        $this->validateIdentifier($alias);
        return array(
            'table' => $table,
            'alias' => $alias,
        );
    }

    /**
     * Build a column stack entry.
     *
     * @param mixed $column
     * @param ?string $alias
     * @param boolean $raw whether the column is a trusted SQL expression
     * @return ColumnEntry
     */
    private function columnEntry(mixed $column, ?string $alias, bool $raw): array
    {
        if ($raw) {
            $value = $this->assertNotEmpty((string) $column, 'Column expression');
        } else {
            $value = $this->assertNotEmpty($this->valueFormatter->filter($column), 'Column name');
            $this->validateIdentifier($value);
        }
        $this->validateIdentifier($alias);
        $entry = array(
            'column' => $value,
            'alias' => $alias,
        );
        if ($raw) {
            $entry['raw'] = true;
        }
        return $entry;
    }

    /**
     * Fail fast when identifier quoting is enabled and the value is not a
     * simple identifier.
     *
     * @param ?string $identifier
     * @return void
     */
    private function validateIdentifier(?string $identifier): void
    {
        if ($identifier === null || $identifier === '') {
            return;
        }
        if ($this->identifierQuoter->isEnabled()) {
            $this->identifierQuoter->quote($identifier);
        }
    }

    /**
     * Reject empty identifiers/expressions before they become broken SQL.
     *
     * @param string $value
     * @param string $label
     * @return string
     * @throws InvalidArgumentException
     */
    private function assertNotEmpty(string $value, string $label): string
    {
        if (trim($value) === '') {
            throw new InvalidArgumentException($label . ' must not be empty');
        }
        return $value;
    }

    /**
     * Reject a query that has no FROM table.
     *
     * @return void
     * @throws LogicException
     */
    private function assertTables(): void
    {
        if ($this->tables === []) {
            throw new LogicException(
                'Cannot build a query without a table: call table() first'
            );
        }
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
