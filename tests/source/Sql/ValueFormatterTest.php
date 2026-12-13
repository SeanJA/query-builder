<?php

declare(strict_types=1);

namespace Tests\SeanJA\Sql;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use SeanJA\Sql\ValueFormatter;
use Tests\SeanJA\Db;

class ValueFormatterTest extends TestCase
{
    /**
     * @var ValueFormatter
     */
    private ValueFormatter $formatter;

    protected function setUp(): void
    {
        $this->formatter = new ValueFormatter(new Db());
    }

    public function testFilterMapsLiterals(): void
    {
        $this->assertSame('NULL', $this->formatter->filter(null));
        $this->assertSame('TRUE', $this->formatter->filter(true));
        $this->assertSame('FALSE', $this->formatter->filter(false));
        $this->assertSame('abc', $this->formatter->filter('abc'));
        $this->assertSame('1', $this->formatter->filter(1));
        $this->assertSame('1.5', $this->formatter->filter(1.5));
    }

    public function testFilterRejectsNonScalar(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->formatter->filter(array('nope'));
    }

    public function testFormatQuotesWhenEscaping(): void
    {
        $this->assertSame("'abc'", $this->formatter->format('abc', true));
    }

    public function testFormatLeavesValueWhenNotEscaping(): void
    {
        $this->assertSame('TRUE', $this->formatter->format('TRUE', false));
    }
}
