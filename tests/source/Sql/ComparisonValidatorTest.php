<?php

declare(strict_types=1);

namespace Tests\SeanJA\Sql;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use SeanJA\Sql\ComparisonValidator;

class ComparisonValidatorTest extends TestCase
{
    /**
     * @var ComparisonValidator
     */
    private ComparisonValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new ComparisonValidator();
    }

    public function testComparisonIsNormalized(): void
    {
        $this->assertSame('IS NOT', $this->validator->comparison(' is not '));
        $this->assertSame('<=', $this->validator->comparison('<='));
    }

    public function testInvalidComparisonIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->validator->comparison('= 1 OR 1 = 1');
    }

    public function testTypeIsNormalized(): void
    {
        $this->assertSame('AND', $this->validator->type('and'));
        $this->assertSame('OR', $this->validator->type(' OR '));
    }

    public function testInvalidTypeIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->validator->type('XOR');
    }

    public function testDirectionIsNormalized(): void
    {
        $this->assertSame('ASC', $this->validator->direction('asc'));
        $this->assertSame('DESC', $this->validator->direction(' desc '));
    }

    public function testInvalidDirectionIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->validator->direction('ASC; DROP TABLE users');
    }
}
