<?php

declare(strict_types=1);

namespace SeanJA;

interface DbInterface
{
    /**
     * Escape a value
     *
     * @param string $value The value to be escaped
     *
     * @return string
     */
    public function escape(mixed $value): string;

    /**
     * Quote a string
     *
     * @param string $value The value to be quoted
     *
     * @return string
     */
    public function quote(mixed $value): string;

    /**
     * Quote a field
     *
     * @param string $field The field to be quoted
     *
     * @return string
     */
    public function fieldQuote(mixed $field): string;
}
