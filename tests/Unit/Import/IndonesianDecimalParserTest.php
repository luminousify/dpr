<?php

namespace Tests\Unit\Import;

use App\Services\Import\IndonesianDecimalParser;
use PHPUnit\Framework\TestCase;

class IndonesianDecimalParserTest extends TestCase
{
    public function test_parses_indonesian_comma_decimals_and_thousand_separators(): void
    {
        $this->assertSame(1440.5, IndonesianDecimalParser::parse('1.440,5'));
        $this->assertSame(1234567.25, IndonesianDecimalParser::parse('1.234.567,25'));
        $this->assertSame(1440.0, IndonesianDecimalParser::parse('1.440'));
        $this->assertSame(10000.0, IndonesianDecimalParser::parse('10.000'));
        $this->assertSame(1234567.0, IndonesianDecimalParser::parse('1.234.567'));
    }

    public function test_parses_standard_dot_decimals_and_empty_inputs(): void
    {
        $this->assertSame(1440.5, IndonesianDecimalParser::parse('1440.5'));
        $this->assertSame(0.75, IndonesianDecimalParser::parse('0.75'));
        $this->assertSame(30.0, IndonesianDecimalParser::parse('30'));
        $this->assertSame(0.0, IndonesianDecimalParser::parse(''));
        $this->assertSame(0.0, IndonesianDecimalParser::parse(null));
    }
}
