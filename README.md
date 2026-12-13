[![Tests](https://github.com/SeanJA/query-builder/actions/workflows/tests.yml/badge.svg?branch=master)](https://github.com/SeanJA/query-builder/actions/workflows/tests.yml)
[![Code coverage](https://codecov.io/gh/SeanJA/query-builder/branch/master/graph/badge.svg)](https://codecov.io/gh/SeanJA/query-builder)

Requirements
==

* PHP 8.2 + (the library)
* PHP 8.2 + and Composer 2 to run the test suite

Testing
==

Install dependencies and run the suite:

    composer install
    composer test

`composer build` runs the tests and the PSR2 code-style check. `composer analysis`
runs PHP Mess Detector (advisory).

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

Escaping and identifier quoting
==

* Values are escaped and quoted through `DbInterface::escape()` / `quote()`.
  Pass `false` as the `$escape` argument to insert an expression verbatim.
* `NULL` values are rendered as `IS NULL` / `IS NOT NULL` for `=` / `!=`.
* Comparison operators and `ORDER BY` directions are validated; unsupported
  values throw an `InvalidArgumentException`.
* Table and column names (and join/delete targets) are treated as trusted SQL
  identifiers. If they come from user input, enable identifier quoting, which
  wraps simple identifiers using `DbInterface::fieldQuote()` while leaving
  expressions such as `COUNT(*)` untouched:

      $q->setIdentifierQuoting()
        ->table('users', 'u')
        ->column('u.id', 'id')
        ->where('u.active', 1);
      //=> SELECT `u`.`id` AS `id` FROM `users` AS `u` WHERE `u`.`active` = '1'
