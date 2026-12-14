<?php

declare(strict_types=1);

namespace Tests\SeanJA;

use PHPUnit\Framework\TestCase;
use SeanJA\QueryBuilder;

class QueryTest extends TestCase
{

    /**
     * @var QueryBuilder
     */
    protected QueryBuilder $q;

    /**
     * Sets up the fixture, for example, opens a network connection.
     * This method is called before a test is executed.
     */
    protected function setUp(): void
    {
        $db = new Db();
        $this->q = new QueryBuilder($db);
    }

    /**
     * Tears down the fixture, for example, closes a network connection.
     * This method is called after a test is executed.
     */
    protected function tearDown(): void
    {
        unset($this->q);
    }
    /**
     * Test adding a single table to the query
     */
    public function testAddTable(): void
    {
        $this->q->table('test');
        $this->assertSame(array('table'=>'test', 'alias'=>null), $this->q->tables[0]);
    }
    public function testAddColumn(): void
    {
        $this->q->column('test');
        $expected = array(
            'column'=>'test',
            'alias'=>null
        );
        $this->assertSame($expected, $this->q->columns[0]);
    }
    public function testNULLColumn(): void
    {
        $this->q->column(null);
        $expected = array(
            'column'=>'NULL',
            'alias'=>null
        );
        $this->assertSame($expected, $this->q->columns[0]);
    }
    public function testFALSEColumn(): void
    {
        $this->q->column(false);
        $expected = array(
            'column'=>'FALSE',
            'alias'=>null
        );
        $this->assertSame($expected, $this->q->columns[0]);
    }
    public function testTRUEColumn(): void
    {
        $this->q->column(true);
        $expected = array(
            'column'=>'TRUE',
            'alias'=>null
        );
        $this->assertSame($expected, $this->q->columns[0]);
    }
    public function testMathColumn(): void
    {
        $this->q->column('1 = 1');
        $expected = array(
            'column'=>'1 = 1',
            'alias'=>null
        );
        $this->assertSame($expected, $this->q->columns[0]);
    }
    public function testFunctionColumn(): void
    {
        $this->q->column('COUNT(*)');
        $expected = array(
            'column'=>'COUNT(*)',
            'alias'=>null
        );
        $this->assertSame($expected, $this->q->columns[0]);
    }
    /**
     * Test chaining of functions
     */
    public function testChaining(): void
    {
        $this->q->table('test')
                ->column('test_2', 'test')
                ->table('test_3', 'test_2');

        $expectedTables = array(
            array(
                'table'=>'test',
                'alias'=>null
            ),
            array(
                'table'=>'test_3',
                'alias'=>'test_2'
            )
        );
        $expectedColumns = array(
            array(
                'column'=>'test_2',
                'alias'=>'test'
            )
        );
        $this->assertSame($expectedTables, $this->q->tables);
        $this->assertSame($expectedColumns, $this->q->columns);
    }
    public function testFirstWhere(): void
    {
        $this->q->where('1', '1');
        $expected = array(
            'column'=>'1',
            'value'=>'1',
            'comparison'=>'=',
            'type'=>null,
            'escape'=>true,
        );
        $this->assertSame($expected, $this->q->wheres[0]);
    }
    public function testClearWhere(): void
    {
        $this->q->where('1', '1')->where('2', '2');
        $expected = array(
            'column'=>'2',
            'value'=>'2',
            'comparison'=>'=',
            'type'=>null,
            'escape'=>true,
        );
        $this->assertSame($expected, $this->q->wheres[0]);
    }
    public function testAndWhere(): void
    {
        $this->q->where('1', '1')->andWhere('2', '2');
        $expected =  array(
            array(
                'column'=>'1',
                'value'=>'1',
                'comparison'=>'=',
                'type'=>null,
                'escape'=>true,
            ),
            array(
                'column'=>'2',
                'value'=>'2',
                'comparison'=>'=',
                'type'=>'AND',
                'escape'=>true,
            )
        );
        $this->assertSame($expected, $this->q->wheres);
    }
    public function testOrWhere(): void
    {
        $this->q->where('1', '1')->orWhere('2', '2');
        $expected =  array(
            array(
                'column'=>'1',
                'value'=>'1',
                'comparison'=>'=',
                'type'=>null,
                'escape'=>true,
            ),
            array(
                'column'=>'2',
                'value'=>'2',
                'comparison'=>'=',
                'type'=>'OR',
                'escape'=>true,
            )
        );
        $this->assertSame($expected, $this->q->wheres);
    }
    public function testAndWhereOrWhere(): void
    {
        $this->q->where('1', '1')
                ->andWhere(true, true)
                ->andWhere(null, null, 'iS')
                ->orWhere('2', '2', '=', false);
        $expected =  array(
            array(
                'column'=>'1',
                'value'=>'1',
                'comparison'=>'=',
                'type'=>null,
                'escape'=>true,
            ),
            array(
                'column'=>'TRUE',
                'value'=>'TRUE',
                'comparison'=>'=',
                'type'=>'AND',
                'escape'=>false,
            ),
            array(
                'column'=>'NULL',
                'value'=>'NULL',
                'comparison'=>'IS',
                'type'=>'AND',
                'escape'=>false,
            ),
            array(
                'column'=>'2',
                'value'=>'2',
                'comparison'=>'=',
                'type'=>'OR',
                'escape'=>false,
            )
        );
        $this->assertSame($expected, $this->q->wheres);
    }
    public function testBrackets(): void
    {
        $this->q->where('1', '1')
                ->beginAnd()
                ->andWhere(true, true)
                ->beginOr()
                ->andWhere(null, null, 'iS')
                ->endOr()
                ->endAnd()
                ->orWhere('2', '2', '=', false);
        $expected =  array(
            array(
                'column'=>'1',
                'value'=>'1',
                'comparison'=>'=',
                'type'=>null,
                'escape'=>true,
            ),
            array(
                'bracket'=>'OPEN',
                'type'=>'AND'
            ),
            array(
                'column'=>'TRUE',
                'value'=>'TRUE',
                'comparison'=>'=',
                'type'=>'AND',
                'escape'=>false,
            ),
            array(
                'bracket'=>'OPEN',
                'type'=>'OR'
            ),
            array(
                'column'=>'NULL',
                'value'=>'NULL',
                'comparison'=>'IS',
                'type'=>'AND',
                'escape'=>false,
            ),
            array(
                'bracket'=>'CLOSE',
            ),
            array(
                'bracket'=>'CLOSE',
            ),
            array(
                'column'=>'2',
                'value'=>'2',
                'comparison'=>'=',
                'type'=>'OR',
                'escape'=>false,
            )
        );
        $this->assertSame($expected, $this->q->wheres);
    }
    public function testBuildSelect(): void
    {
        $this->q->column('column')
                ->column('column')
                ->table('table')
                ->where(true, true);
        $expected = 'SELECT column, column FROM table WHERE TRUE = TRUE';
        $this->assertSame($expected, $this->q->buildSelect());
    }
    public function testBuildSelectWithTableAlias(): void
    {
        $this->q->column('column', 'col')
                ->column('column', 'pink')
                ->table('table', 'Table')
                ->where(true, 1);
        $expected = "SELECT column AS col, column AS pink FROM table AS Table WHERE TRUE = '1'";
        $this->assertSame($expected, $this->q->buildSelect());
    }
    public function testSelectStar(): void
    {
        $this->q->table('table', 'Table')
                ->where(true, 'true');
        $expected = "SELECT * FROM table AS Table WHERE TRUE = 'true'";
        $this->assertSame($expected, $this->q->buildSelect());
    }
    public function testWhereGroup(): void
    {
        $this->q->table('table', 'Table')
                ->beginAnd()
                ->andWhere(true, 'true')
                ->endAnd();
        $expected = "SELECT * FROM table AS Table WHERE ( TRUE = 'true' )";
        $this->assertSame($expected, $this->q->buildSelect());
    }
    public function testMultiWhereGroup(): void
    {
        $this->q->table('table', 'Table')
                ->beginAnd()
                ->andWhere(true, 'true')
                ->orWhere('2', false)
                ->endAnd();
        $expected = "SELECT * FROM table AS Table WHERE ( TRUE = 'true' OR 2 = FALSE )";
        $this->assertSame($expected, $this->q->buildSelect());
    }

    public function testMultiWhere(): void
    {
        $this->q->table('table')
                ->beginAnd()
                ->andWhere('col_1', 1)
                ->orWhere('col_2', 2)
                ->endAnd()
                ->orWhere('col_3', 3, '!=');
        $expected = "SELECT * FROM table WHERE ( col_1 = '1' OR col_2 = '2' ) OR col_3 != '3'";
        $this->assertSame($expected, $this->q->buildSelect());
    }

    public function testMultiWhereGrouping(): void
    {
        $this->q->table('table')
                ->beginAnd()
                ->beginAnd()
                ->andWhere('col_1', 1)
                ->orWhere('col_2', 2)
                ->endAnd()
                ->endAnd()
                ->orWhere('col_3', 3, '!=');
        $expected = "SELECT * FROM table WHERE ( ( col_1 = '1' OR col_2 = '2' ) ) OR col_3 != '3'";
        $this->assertSame($expected, $this->q->buildSelect());
    }

    public function testJoin(): void
    {
        $this->q->table('table')
                ->join('table_2', 'table.id = table_2.id');
        $expected = array(
            'table'=>'table_2',
            'conditions'=>'table.id = table_2.id',
            'type'=>'JOIN',
        );
        $this->assertSame($expected, $this->q->joins[0]);
    }

    public function testRightJoin(): void
    {
        $this->q->table('table')
                ->rightJoin('table_2', 'table.id = table_2.id');
        $expected = array(
            'table'=>'table_2',
            'conditions'=>'table.id = table_2.id',
            'type'=>'RIGHT JOIN',
        );
        $this->assertSame($expected, $this->q->joins[0]);
    }

    public function testLeftJoin(): void
    {
        $this->q->table('table')
                ->leftJoin('table_2', 'table.id = table_2.id');
        $expected = array(
            'table'=>'table_2',
            'conditions'=>'table.id = table_2.id',
            'type'=>'LEFT JOIN',
        );
        $this->assertSame($expected, $this->q->joins[0]);
    }

    public function testStraifghtJoin(): void
    {
        $this->q->table('table')
                ->straightJoin('table_2', 'table.id = table_2.id');
        $expected = array(
            'table'=>'table_2',
            'conditions'=>'table.id = table_2.id',
            'type'=>'STRAIGHT JOIN',
        );
        $this->assertSame($expected, $this->q->joins[0]);
    }

    public function testInnerJoin(): void
    {
        $this->q->table('table')
                ->innerJoin('table_2', 'table.id = table_2.id');
        $expected = array(
            'table'=>'table_2',
            'conditions'=>'table.id = table_2.id',
            'type'=>'INNER JOIN',
        );
        $this->assertSame($expected, $this->q->joins[0]);
    }

    public function testCrossJoin(): void
    {
        $this->q->table('table')
                ->crossJoin('table_2', 'table.id = table_2.id');
        $expected = array(
            'table'=>'table_2',
            'conditions'=>'table.id = table_2.id',
            'type'=>'CROSS JOIN',
        );
        $this->assertSame($expected, $this->q->joins[0]);
    }

    public function testMultipleJoinOrder(): void
    {
        $this->q->table('table')
                ->join('join_table', 'id')
                ->rightJoin('right_table', 'id')
                ->leftJoin('left_table', 'id')
                ->innerJoin('inner_table', 'id')
                ->straightJoin('straight_table', 'id')
                ->crossJoin('cross_table', 'id');

        //make sure there are 6 joins
        $this->assertSame(6, count($this->q->joins));

        //make sure they are in the right order
        $this->assertSame('JOIN', $this->q->joins[0]['type']);
        $this->assertSame('RIGHT JOIN', $this->q->joins[1]['type']);
        $this->assertSame('LEFT JOIN', $this->q->joins[2]['type']);
        $this->assertSame('INNER JOIN', $this->q->joins[3]['type']);
        $this->assertSame('STRAIGHT JOIN', $this->q->joins[4]['type']);
        $this->assertSame('CROSS JOIN', $this->q->joins[5]['type']);
    }

    public function testJoinQuery(): void
    {
        $this->q->table('table')
                ->join('join_table', 'id');
        $expected = 'SELECT * FROM table JOIN join_table ON (id)';
        $this->assertSame($expected, $this->q->buildSelect());
    }

    public function testTwoJoinQuery(): void
    {
        $this->q->table('table')
                ->column('table.column')
                ->join('join_table', 'id')
                ->rightJoin('right_table', 'id2')
                ->where('column', '1', '!=');
        $expected = "SELECT table.column FROM table JOIN join_table ON (id) RIGHT JOIN right_table ON (id2) WHERE column != '1'";
        $this->assertSame($expected, $this->q->buildSelect());
    }

    public function testOneGroupBy(): void
    {
        $this->q->table('table')
                ->groupBy('test_1');
        $expected = array('filter'=>'test_1');
        $this->assertSame($expected, $this->q->groupBys[0]);
        $sqlExpected = 'SELECT * FROM table GROUP BY test_1';
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testMultipleGroupBy(): void
    {
        $this->q->table('table')
                ->groupBy('test_1')
                ->groupBy('test_2');
        $expected = array(
            array(
                'filter'=>'test_1'
            ),
            array(
                'filter'=>'test_2'
            ),
        );
        $this->assertSame($expected, $this->q->groupBys);
        $sqlExpected = 'SELECT * FROM table GROUP BY test_1, test_2';
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testClearGroupBy(): void
    {
        $this->q->table('table')
                ->groupBy('test_1')
                ->groupBy('test_2')
                ->clearGroupBy();
        $expected = array();
        $this->assertSame($expected, $this->q->groupBys);
        $sqlExpected = 'SELECT * FROM table';
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testOneOrderBy(): void
    {
        $this->q->table('table')
                ->orderBy('test_1');
        $expected = array(
            'column'=>'test_1',
            'order'=>'ASC'
        );
        $this->assertSame($expected, $this->q->orderBys[0]);
        $sqlExpected = 'SELECT * FROM table ORDER BY test_1 ASC';
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testMultipleOrderBy(): void
    {
        $this->q->table('table')
                ->orderBy('test_1')
                ->orderBy('test_2', 'DESC');
        $expected = array(
            array(
                'column'=>'test_1',
                'order'=>'ASC'
            ),
            array(
                'column'=>'test_2',
                'order'=>'DESC'
            ),
        );
        $this->assertSame($expected, $this->q->orderBys);
        $sqlExpected = 'SELECT * FROM table ORDER BY test_1 ASC, test_2 DESC';
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testClearOrderBy(): void
    {
        $this->q->table('table')
                ->orderBy('test_1')
                ->orderBy('test_2', 'DESC')
                ->clearOrderBy();
        $expected = array();
        $this->assertSame($expected, $this->q->orderBys);
        $sqlExpected = 'SELECT * FROM table';
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testOneHaving(): void
    {
        $this->q->table('table')
                ->having('test_1', 'test_2');
        $expected = array(
            'column'=>'test_1',
            'value'=>'test_2',
            'comparison'=>'=',
            'type'=>'AND',
            'escape'=>true
        );
        $this->assertSame($expected, $this->q->havings[0]);

        $sqlExpected = "SELECT * FROM table HAVING test_1 = 'test_2'";
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testMultipleHaving(): void
    {
        $this->q->table('table')
                ->having('test_1', 'test_2')
                ->andHaving('test_3', 'test_4', '<>')
                ->orHaving('test_5', null, 'IS NOT');
        $expected = array(
            array(
                'column'=>'test_1',
                'value'=>'test_2',
                'comparison'=>'=',
                'type'=>'AND',
                'escape'=>true
            ),
            array(
                'column'=>'test_3',
                'value'=>'test_4',
                'comparison'=>'<>',
                'type'=>'AND',
                'escape'=>true
            ),
            array(
                'column'=>'test_5',
                'value'=>'NULL',
                'comparison'=>'IS NOT',
                'type'=>'OR',
                'escape'=>false
            ),
        );
        $this->assertSame($expected, $this->q->havings);

        $sqlExpected = "SELECT * FROM table HAVING test_1 = 'test_2' AND test_3 <> 'test_4' OR test_5 IS NOT NULL";
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testHavingNullUsesIs(): void
    {
        $this->q->table('table')
                ->having('a', null);

        $this->assertSame('SELECT * FROM table HAVING a IS NULL', $this->q->buildSelect());
    }

    public function testLimit(): void
    {
        $this->q->table('table')
                ->setLimit(1);
        $expected = 1;
        $this->assertSame($expected, $this->q->limit);

        $this->q->setLimit(2);
        $expected = 2;
        $this->assertSame($expected, $this->q->limit);

        $this->q->clearLimit();
        $expected = null;
        $this->assertSame($expected, $this->q->limit);

        $this->q->setLimit(40);

        $sqlExpected = "SELECT * FROM table LIMIT 40";
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testNonIntegerLimitIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->q->setLimit('2.4');
    }

    public function testNegativeLimitIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->q->setLimit(-5);
    }

    public function testNonIntegerOffsetIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->q->setOffset('abc');
    }

    public function testOffset(): void
    {
        $this->q->table('table')
                ->setOffset(1);
        $expected = 1;
        $this->assertSame($expected, $this->q->offset);

        $this->q->setOffset(2);
        $expected = 2;
        $this->assertSame($expected, $this->q->offset);

        $this->q->clearOffset();
        $expected = null;
        $this->assertSame($expected, $this->q->offset);

        $this->q->setLimit(10)->setOffset(40);

        $sqlExpected = "SELECT * FROM table LIMIT 10 OFFSET 40";
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testOffsetWithoutLimitIsOmitted(): void
    {
        $this->q->table('table')
                ->setOffset(40);

        $sqlExpected = 'SELECT * FROM table';
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testOffsetWithoutLimitCanBeRendered(): void
    {
        $this->q->table('table')
                ->allowOffsetWithoutLimit()
                ->setOffset(40);

        $sqlExpected = 'SELECT * FROM table OFFSET 40';
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testDelete(): void
    {
        $expected = "DELETE FROM test WHERE t1 = 'foo' AND t2 = 'foo_2'";
        $this->q->table('test')
                ->where('t1', 'foo')
                ->andWhere('t2', 'foo_2');
        $this->assertSame($expected, $this->q->buildDelete());
    }

    public function testDeleteDuplicateEntries(): void
    {
        //http://dev.mysql.com/doc/refman/5.0/en/delete.html#c5206 (deleting duplicate entries example)
        $expected = 'DELETE t1 FROM tbl_name AS t1, tbl_name AS t2 WHERE t1.userID = t2.userID AND t1.eventID = t2.eventID AND t1.ueventID < t2.ueventID';
        $this->q->deleteFrom('t1')
                ->table('tbl_name', 't1')
                ->table('tbl_name', 't2')
                ->where('t1.userID', 't2.userID', QueryBuilder::EQUAL, false)
                ->andWhere('t1.eventID', 't2.eventID', QueryBuilder::EQUAL, false)
                ->andWhere('t1.ueventID', 't2.ueventID', QueryBuilder::LESS_THAN, false);
        $this->assertSame($expected, $this->q->buildDelete());
    }

    public function testDeleteSelect(): void
    {
        $expectedDelete = "DELETE FROM test WHERE t1 = 'foo' AND t2 = 'foo_2'";
        $expectedSelect = "SELECT * FROM test WHERE t1 = 'foo' AND t2 = 'foo_2'";
        $this->q->table('test')
                ->where('t1', 'foo')
                ->andWhere('t2', 'foo_2');
        $this->assertSame($expectedDelete, $this->q->buildDelete());
        $this->assertSame($expectedSelect, $this->q->buildSelect());
    }

    public function testHavingBeforeOrderBy(): void
    {
        $this->q->table('table')
                ->groupBy('group_col')
                ->having('count_col', 1)
                ->orderBy('order_col', 'DESC');

        $sqlExpected = "SELECT * FROM table GROUP BY group_col HAVING count_col = '1' ORDER BY order_col DESC";
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testBuildSelectIsRepeatable(): void
    {
        $this->q->table('table')
                ->having('a', 1)
                ->andHaving('b', 2);

        $sqlExpected = "SELECT * FROM table HAVING a = '1' AND b = '2'";
        $this->assertSame($sqlExpected, $this->q->buildSelect());
        $this->assertSame($sqlExpected, $this->q->buildSelect());
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testGroupAfterConditionUsesOrConnector(): void
    {
        $this->q->table('table')
                ->where('a', 1)
                ->beginOr()
                ->andWhere('b', 2)
                ->endOr();

        $sqlExpected = "SELECT * FROM table WHERE a = '1' OR ( b = '2' )";
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testGroupAfterConditionUsesAndConnector(): void
    {
        $this->q->table('table')
                ->where('a', 1)
                ->beginAnd()
                ->orWhere('b', 2)
                ->endAnd();

        $sqlExpected = "SELECT * FROM table WHERE a = '1' AND ( b = '2' )";
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testLimitZeroIsRendered(): void
    {
        $this->q->table('table')
                ->setLimit(0);

        $sqlExpected = 'SELECT * FROM table LIMIT 0';
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testWhereNullUsesIs(): void
    {
        $this->q->table('table')
                ->where('a', null);

        $sqlExpected = 'SELECT * FROM table WHERE a IS NULL';
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testWhereNullNotEqualToUsesIsNot(): void
    {
        $this->q->table('table')
                ->where('a', null, '!=');

        $sqlExpected = 'SELECT * FROM table WHERE a IS NOT NULL';
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testZeroColumnIsRendered(): void
    {
        $this->q->table('table')
                ->column('0');

        $sqlExpected = 'SELECT 0 FROM table';
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testIdentifierQuoting(): void
    {
        $this->q->setIdentifierQuoting()
                ->table('table', 't')
                ->column('t.col', 'c')
                ->where('t.id', 1)
                ->groupBy('t.col')
                ->having('t.count', 2)
                ->orderBy('t.col');

        $sqlExpected = "SELECT `t`.`col` AS `c` FROM `table` AS `t` WHERE `t`.`id` = '1' " .
            "GROUP BY `t`.`col` HAVING `t`.`count` = '2' ORDER BY `t`.`col` ASC";
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testRawColumnSkipsIdentifierQuoting(): void
    {
        $this->q->setIdentifierQuoting()
                ->table('table')
                ->rawColumn('COUNT(*)', 'total');

        $sqlExpected = 'SELECT COUNT(*) AS `total` FROM `table`';
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testIdentifierQuotingRejectsExpressions(): void
    {
        $this->q->setIdentifierQuoting()->table('table');

        $this->expectException(\InvalidArgumentException::class);
        $this->q->column('COUNT(*)');
    }

    public function testIdentifierQuotingRejectsInjectionAttempt(): void
    {
        $this->q->setIdentifierQuoting();

        $this->expectException(\InvalidArgumentException::class);
        $this->q->table('users')->column('id) , (SELECT password FROM users) AS leak -- ');
    }

    public function testRawTableIsInsertedVerbatim(): void
    {
        $this->q->setIdentifierQuoting()
                ->rawTable('(SELECT id FROM t) sub')
                ->column('sub.id');

        $sqlExpected = 'SELECT `sub`.`id` FROM (SELECT id FROM t) sub';
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testIdentifierQuotingLeavesLiteralsAlone(): void
    {
        $this->q->setIdentifierQuoting()
                ->table('table')
                ->column(null)
                ->where('active', true);

        $sqlExpected = 'SELECT NULL FROM `table` WHERE `active` = TRUE';
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testWhereRejectsInvalidComparison(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->q->where('a', 1, '= 1 OR 1 = 1');
    }

    // public function testWhereRejectsEmptyColumn(): void
    // {
    //     $this->expectException(\InvalidArgumentException::class);
    //     $this->q->where('', 1);
    // }

    // public function testJoinRejectsEmptyTable(): void
    // {
    //     $this->expectException(\InvalidArgumentException::class);
    //     $this->q->join('', 'a.id = b.id');
    // }

    // public function testJoinRejectsEmptyConditions(): void
    // {
    //     $this->expectException(\InvalidArgumentException::class);
    //     $this->q->join('b', '   ');
    // }

    public function testHavingRejectsInvalidComparisonType(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->q->having('a', 1, '=', 'XOR');
    }

    public function testOrderByRejectsInvalidDirection(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->q->orderBy('a', 'ASC; DROP TABLE users');
    }

    public function testOrderByNormalizesDirection(): void
    {
        $this->q->table('table')
                ->orderBy('a', 'desc');

        $sqlExpected = 'SELECT * FROM table ORDER BY a DESC';
        $this->assertSame($sqlExpected, $this->q->buildSelect());
    }

    public function testClearWheres(): void
    {
        $this->q->table('table')
                ->where('a', 1);
        $this->q->clearWheres();

        $this->assertSame(array(), $this->q->wheres);
        $this->assertSame('SELECT * FROM table', $this->q->buildSelect());
    }

    public function testClearHavings(): void
    {
        $this->q->table('table')
                ->having('a', 'b');
        $this->q->clearHavings();

        $this->assertSame(array(), $this->q->havings);
        $this->assertSame('SELECT * FROM table', $this->q->buildSelect());
    }

    public function testHavingWithBooleanLiteralIsUnquoted(): void
    {
        $this->q->table('table')
                ->having('a', true);

        $this->assertSame('SELECT * FROM table HAVING a = TRUE', $this->q->buildSelect());
    }

    public function testIdentifierQuotingAccessor(): void
    {
        $this->assertFalse($this->q->quoteIdentifiers);

        $this->q->setIdentifierQuoting();

        $this->assertTrue($this->q->quoteIdentifiers);
    }

    public function testClosingUnopenedGroupIsRejected(): void
    {
        $this->q->table('table')->where('a', 1);

        $this->expectException(\LogicException::class);
        $this->q->endOr();
    }

    public function testEmptyConditionGroupIsRejected(): void
    {
        $this->q->table('table')->beginAnd();

        $this->expectException(\LogicException::class);
        $this->q->endAnd();
    }

    public function testUnclosedConditionGroupIsRejectedAtBuildTime(): void
    {
        $this->q->table('table')->beginAnd()->andWhere('a', 1);

        $this->expectException(\LogicException::class);
        $this->q->buildSelect();
    }

    public function testNestedGroupCountsAsGroupContent(): void
    {
        $this->q->table('table')
                ->beginAnd()
                ->beginAnd()
                ->andWhere('a', 1)
                ->endAnd()
                ->endAnd();

        $this->assertSame('SELECT * FROM table WHERE ( ( a = \'1\' ) )', $this->q->buildSelect());
    }

    public function testBuildSelectRequiresTable(): void
    {
        $this->expectException(\LogicException::class);
        $this->q->buildSelect();
    }

    public function testBuildDeleteRequiresTable(): void
    {
        $this->expectException(\LogicException::class);
        $this->q->buildDelete();
    }

    public function testZeroAliasIsPreserved(): void
    {
        $this->q->table('table', '0')->column('column', '0');

        $this->assertSame('SELECT column AS 0 FROM table AS 0', $this->q->buildSelect());
    }

    public function testEmptyTableNameIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->q->table('   ');
    }

    public function testEmptyColumnNameIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->q->column('');
    }

    public function testNullColumnStillRendersAsLiteral(): void
    {
        $this->q->table('table')->column(null);

        $this->assertSame('SELECT NULL FROM table', $this->q->buildSelect());
    }

    public function testUnknownPropertyIsRejected(): void
    {
        $this->expectException(\LogicException::class);
        $this->q->notAProperty;
    }

    public function testInternalClauseIsNotExposed(): void
    {
        $this->expectException(\LogicException::class);
        $this->q->whereClause;
    }

    public function testIsComparisonRequiresNull(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->q->where('a', 'value', 'IS');
    }

    public function testLikeComparisonRequiresValue(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->q->where('a', null, 'LIKE');
    }

    public function testLikeComparisonRendersPattern(): void
    {
        $this->q->table('table')->where('a', 'foo%', 'LIKE');

        $this->assertSame(
            "SELECT * FROM table WHERE a LIKE 'foo%'",
            $this->q->buildSelect()
        );
    }

    public function testLegacyComparisonConstantsMatchEnum(): void
    {
        $constants = array(
            'LESS_THAN' => \SeanJA\Sql\Comparison::LessThan,
            'LESS_THAN_OR_EQUALS' => \SeanJA\Sql\Comparison::LessThanOrEquals,
            'GREATER_THAN' => \SeanJA\Sql\Comparison::GreaterThan,
            'GREATER_THAN_OR_EQUALS' => \SeanJA\Sql\Comparison::GreaterThanOrEquals,
            'IS' => \SeanJA\Sql\Comparison::Is,
            'IS_NOT' => \SeanJA\Sql\Comparison::IsNot,
            'EQUAL' => \SeanJA\Sql\Comparison::Equal,
            'NOT_EQUAL' => \SeanJA\Sql\Comparison::NotEqual,
            'LIKE' => \SeanJA\Sql\Comparison::Like,
            'NOT_LIKE' => \SeanJA\Sql\Comparison::NotLike,
        );
        foreach ($constants as $name => $case) {
            $this->assertSame($case->value, constant(QueryBuilder::class . '::' . $name));
        }
    }
}
