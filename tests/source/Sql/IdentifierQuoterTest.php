<?php

declare(strict_types=1);

namespace Tests\SeanJA\Sql;

use PHPUnit\Framework\TestCase;
use SeanJA\Sql\IdentifierQuoter;
use Tests\SeanJA\Db;

class IdentifierQuoterTest extends TestCase
{
    /**
     * @var IdentifierQuoter
     */
    private IdentifierQuoter $quoter;

    protected function setUp(): void
    {
        $this->quoter = new IdentifierQuoter(new Db());
    }

    public function testDisabledByDefault(): void
    {
        $this->assertFalse($this->quoter->isEnabled());
        $this->assertSame('table.column', $this->quoter->quote('table.column'));
    }

    public function testEnabledQuotesSimpleIdentifiers(): void
    {
        $this->quoter->setEnabled(true);

        $this->assertSame('`table`.`column`', $this->quoter->quote('table.column'));
    }

    public function testWildcardIsNotQuoted(): void
    {
        $this->quoter->setEnabled(true);

        $this->assertSame('*', $this->quoter->quote('*'));
    }

    public function testWildcardSegmentIsNotQuoted(): void
    {
        $this->quoter->setEnabled(true);

        $this->assertSame('table.*', $this->quoter->quote('table.*'));
    }

    public function testLiteralsAreNotQuoted(): void
    {
        $this->quoter->setEnabled(true);

        $this->assertSame('NULL', $this->quoter->quote('NULL'));
        $this->assertSame('TRUE', $this->quoter->quote('TRUE'));
        $this->assertSame('FALSE', $this->quoter->quote('FALSE'));
    }

    public function testExpressionsAreNotQuoted(): void
    {
        $this->quoter->setEnabled(true);

        $this->assertSame('COUNT(*)', $this->quoter->quote('COUNT(*)'));
        $this->assertSame('1 = 1', $this->quoter->quote('1 = 1'));
    }

    public function testNonStringIsReturnedUnchanged(): void
    {
        $this->quoter->setEnabled(true);

        $this->assertSame(42, $this->quoter->quote(42));
    }
}
