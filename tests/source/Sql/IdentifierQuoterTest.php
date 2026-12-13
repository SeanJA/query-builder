<?php

declare(strict_types=1);

namespace Tests\SeanJA\Sql;

use InvalidArgumentException;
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

    public function testWildcardSegmentIsQuotedAroundTheTable(): void
    {
        $this->quoter->setEnabled(true);

        $this->assertSame('`table`.*', $this->quoter->quote('table.*'));
    }

    public function testLiteralsAreNotQuoted(): void
    {
        $this->quoter->setEnabled(true);

        $this->assertSame('NULL', $this->quoter->quote('NULL'));
        $this->assertSame('TRUE', $this->quoter->quote('TRUE'));
        $this->assertSame('FALSE', $this->quoter->quote('FALSE'));
    }

    public function testExpressionsAreRejected(): void
    {
        $this->quoter->setEnabled(true);

        $this->expectException(InvalidArgumentException::class);
        $this->quoter->quote('COUNT(*)');
    }

    public function testInjectionAttemptIsRejected(): void
    {
        $this->quoter->setEnabled(true);

        $this->expectException(InvalidArgumentException::class);
        $this->quoter->quote('id) , (SELECT password FROM users) AS leak -- ');
    }

    public function testEmptyIdentifierIsRejected(): void
    {
        $this->quoter->setEnabled(true);

        $this->expectException(InvalidArgumentException::class);
        $this->quoter->quote('');
    }

    public function testHyphenatedIdentifierIsRejected(): void
    {
        $this->quoter->setEnabled(true);

        $this->expectException(InvalidArgumentException::class);
        $this->quoter->quote('my-table');
    }

    public function testNonStringIsReturnedUnchanged(): void
    {
        $this->quoter->setEnabled(true);

        $this->assertSame(42, $this->quoter->quote(42));
    }
}
