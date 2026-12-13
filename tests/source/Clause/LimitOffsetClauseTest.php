<?php

declare(strict_types=1);

namespace Tests\SeanJA\Clause;

use PHPUnit\Framework\TestCase;
use SeanJA\Clause\LimitOffsetClause;

class LimitOffsetClauseTest extends TestCase
{
    /**
     * @var LimitOffsetClause
     */
    private LimitOffsetClause $clause;

    protected function setUp(): void
    {
        $this->clause = new LimitOffsetClause();
    }

    public function testLimitAndOffsetRender(): void
    {
        $this->clause->setLimit(10);
        $this->clause->setOffset(20);

        $this->assertSame(10, $this->clause->getLimit());
        $this->assertSame(20, $this->clause->getOffset());
        $this->assertSame(' LIMIT 10 OFFSET 20', $this->clause->toSql());
    }

    public function testLimitAcceptsIntegerStrings(): void
    {
        $this->clause->setLimit('5');

        $this->assertSame(5, $this->clause->getLimit());
    }

    public function testNonIntegerLimitIsRejected(): void
    {
        $this->clause->setLimit(10);
        $this->clause->setLimit('2.4');

        $this->assertNull($this->clause->getLimit());
    }

    public function testOffsetRequiresLimit(): void
    {
        $this->clause->setOffset(5);

        $this->assertSame('', $this->clause->toSql());
    }

    public function testNullClearsLimit(): void
    {
        $this->clause->setLimit(1);
        $this->clause->setLimit(null);

        $this->assertNull($this->clause->getLimit());
        $this->assertSame('', $this->clause->toSql());
    }

    public function testClearMethods(): void
    {
        $this->clause->setLimit(1);
        $this->clause->setOffset(2);
        $this->clause->clearLimit();
        $this->clause->clearOffset();

        $this->assertNull($this->clause->getLimit());
        $this->assertNull($this->clause->getOffset());
    }

    public function testNullClearsOffset(): void
    {
        $this->clause->setLimit(1);
        $this->clause->setOffset(2);
        $this->clause->setOffset(null);

        $this->assertNull($this->clause->getOffset());
        $this->assertSame(' LIMIT 1', $this->clause->toSql());
    }
}
