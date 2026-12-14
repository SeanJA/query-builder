[![Tests](https://github.com/SeanJA/query-builder/actions/workflows/tests.yml/badge.svg?branch=master)](https://github.com/SeanJA/query-builder/actions/workflows/tests.yml)

Requirements
==

* PHP 8.2 + (the library)
* PHP 8.2 + and Composer 2 to run the test suite

Testing
==

Install dependencies and run the suite:

    composer install
    composer test

`composer build` runs the tests plus every quality gate: PSR-12 code style
(PHP_CodeSniffer), PHP Mess Detector, and PHPStan at level 8. `composer
analysis` runs just the last two.

Coverage requires a coverage driver (Xdebug or PCOV); CI runs it with PCOV.
`composer coverage` generates `clover.xml` and fails unless statement and
method coverage are both 100%:

    composer coverage

Run the same suite in a container (no local PHP required):

    docker compose run --rm tests

You can pass extra PHPUnit arguments after the service name, for example:

    docker compose run --rm tests vendor/bin/phpunit --filter QueryTest

Examples
==

    $q->table('test')
    ->column('test_2', 'test')
    ->table('test_3', 'test_2');
    //=> SELECT test_2 AS test FROM test, test_3 AS test_2

    $q->table('table')
    ->beginAnd()
    ->andWhere('col_1', 1)
    ->orWhere('col_2', 2)
    ->endAnd()
    ->orWhere('col_3', 3, '!=');
    //=> SELECT * FROM table WHERE ( col_1 = '1' OR col_2 = '2' ) OR col_3 != '3'

    $q->table('table')
    ->beginAnd()
    ->beginAnd()
    ->andWhere('col_1', 1)
    ->orWhere('col_2', 2)
    ->endAnd()
    ->endAnd()
    ->orWhere('col_3', 3, '!=');
    //=> SELECT * FROM table WHERE ( ( col_1 = '1' OR col_2 = '2' ) ) OR col_3 != '3'

Values, NULLs and operators
==

* Values are escaped and quoted through `DbInterface::escape()` / `quote()`.
  Pass `false` as the `$escape` argument to insert an expression verbatim.
* `NULL` values are rendered as `IS NULL` / `IS NOT NULL` for `=` / `!=`
  (`<>`) in both `WHERE` and `HAVING`.
* Comparison operators and `ORDER BY` directions are validated; unsupported
  values throw an `InvalidArgumentException`.
* `IS` / `IS NOT` only accept a `null` value, and `LIKE` / `NOT LIKE` require a
  non-null pattern. Anything else throws instead of emitting invalid SQL.
* Condition groups must be balanced: closing an unopened group, closing an
  empty group, or leaving a group open when the query is built throws a
  `LogicException`.
* `LIMIT` / `OFFSET` accept non-negative integers only. The default dialect is
  MySQL, which requires a `LIMIT` before an `OFFSET`; call
  `allowOffsetWithoutLimit()` for SQL-standard / PostgreSQL output:

      $q->allowOffsetWithoutLimit()->setOffset(40);
      //=> SELECT * FROM table OFFSET 40

Identifier quoting
==

Table and column names are treated as trusted SQL identifiers by default. If
they come from user input, enable identifier quoting:

    $q->setIdentifierQuoting()
      ->table('users', 'u')
      ->column('u.id', 'id')
      ->where('u.active', 1);
    //=> SELECT `u`.`id` AS `id` FROM `users` AS `u` WHERE `u`.`active` = '1'

When enabled, quoting is a strict allowlist: identifiers may only contain
letters, digits, `_`, `$` and `.` separators, plus a `*` wildcard segment.
Anything else — `COUNT(*)`, `1 = 1`, an identifier containing a quote or a
comment marker — throws an `InvalidArgumentException`. This is deliberate:
silently passing unknown strings through would reintroduce the injection risk
that quoting is meant to remove.

SQL expressions are therefore opt-in and are inserted verbatim. Only pass them
SQL you control:

    $q->setIdentifierQuoting()
      ->rawTable('(SELECT id FROM users) sub')
      ->rawColumn('COUNT(*)', 'total')
      ->column('sub.id');
    //=> SELECT COUNT(*) AS `total`, `sub`.`id` FROM (SELECT id FROM users) sub

The conditions passed to `join()` and friends are raw SQL as well, and are
never escaped or quoted.

Errors
==

Malformed input throws rather than producing broken SQL:

* `InvalidArgumentException` — invalid comparison, direction, identifier, empty
  name, non-integer or negative `LIMIT` / `OFFSET`, incompatible
  operator/value.
* `LogicException` — unbalanced or empty condition groups, building a query
  without a table, reading an unknown property.
