<?php

namespace MrCatz\DataTable\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EscapeFormulaTest extends TestCase
{
    public static function cells(): array
    {
        return [
            'formula xlsx'            => ['=1+1', 'xlsx', "'=1+1"],
            'formula excel alias'     => ['=1+1', 'excel', "'=1+1"],
            'leading space'           => [' =1+1', 'xlsx', "'=1+1"],
            'leading nbsp'            => ["\u{00A0}=1+1", 'xlsx', "'=1+1"],
            'leading tab csv'         => ["\t=1+1", 'csv', "'=1+1"],
            'at sign csv'             => ['@SUM(1)', 'csv', "'@SUM(1)"],
            'plus csv'                => ['+cmd|x', 'csv', "'+cmd|x"],
            'minus text csv'          => ['-1+2', 'csv', "'-1+2"],
            'minus text xlsx'         => ['- item', 'xlsx', '- item'],
            'negative number'         => ['-5', 'csv', '-5'],
            'phone number'            => ['+62812345', 'csv', '+62812345'],
            'dash placeholder'        => ['-', 'csv', '-'],
            'plain text'              => ['a = b', 'csv', 'a = b'],
            'empty'                   => ['', 'csv', ''],
            'invalid utf-8'           => ["=\xff1", 'xlsx', "'=\xff1"],
            'integer'                 => [-5, 'csv', -5],
            'null'                    => [null, 'csv', null],
        ];
    }

    #[DataProvider('cells')]
    public function test_escape_formula(mixed $input, string $format, mixed $expected): void
    {
        $this->assertSame($expected, mrcatz_escape_formula($input, $format));
    }
}
