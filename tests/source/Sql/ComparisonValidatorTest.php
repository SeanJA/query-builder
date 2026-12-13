<?php

declare(strict_types=1);

namespace Tests\SeanJA\Sql;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use SeanJA\Sql\Comparison;
use SeanJA\Sql\ComparisonType;
use SeanJA\Sql\ComparisonValidator;
use SeanJA\Sql\SortDirection;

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

    public function testEveryComparisonEnumIsAccepted(): void
    {
        foreach (Comparison::cases() as $comparison) {
            $this->assertSame(
                $comparison->value,
                $this->validator->comparison($comparison->value)
            );
        }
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

    public function testEveryComparisonTypeEnumIsAccepted(): void
    {
        foreach (ComparisonType::cases() as $type) {
            $this->assertSame($type->value, $this->validator->type($type->value));
        }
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

    public function testEverySortDirectionEnumIsAccepted(): void
    {
        foreach (SortDirection::cases() as $direction) {
            $this->assertSame(
                $direction->value,
                $this->validator->direction($direction->value)
            );
        }
    }

    public function testInvalidDirectionIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->validator->direction('ASC; DROP TABLE users');
    }

    public function testIsWithNullIsAllowed(): void
    {
        $this->validator->assertValue('IS', true);
        $this->validator->assertValue('IS NOT', true);

        $this->expectNotToPerformAssertions();
    }

    public function testIsWithoutNullIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->validator->assertValue('IS', false);
    }

    public function testLikeWithNullIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->validator->assertValue('LIKE', true);
    }

    public function testLikeWithValueIsAllowed(): void
    {
        $this->validator->assertValue('LIKE', false);
        $this->validator->assertValue('NOT LIKE', false);
        $this->validator->assertValue('=', true);
        $this->validator->assertValue('<=', false);

        $this->expectNotToPerformAssertions();
    }
}
