<?php

declare(strict_types=1);

namespace Sabberworm\CSS\Tests\Functional\Value;

use PHPUnit\Framework\TestCase;
use Sabberworm\CSS\OutputFormat;
use Sabberworm\CSS\Parsing\ParserState;
use Sabberworm\CSS\Parsing\SourceException;
use Sabberworm\CSS\Settings;
use Sabberworm\CSS\Value\Size;
use TRegx\PhpUnit\DataProviders\DataProvider;

/**
 * @covers \Sabberworm\CSS\Value\Size
 */
final class SizeTest extends TestCase
{
    /**
     * @param array<non-empty-string> $units
     *
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    private static function mapUnitListForDataProvider(array $units): array
    {
        return \array_combine(
            $units,
            \array_map(
                static function (string $unit): array {
                    return [$unit];
                },
                $units
            )
        );
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public static function provideLengthUnit(): array
    {
        return self::mapUnitListForDataProvider([
            'px',
            'pt',
            'pc',
            'cm',
            'mm',
            'mozmm',
            'in',
            'vh',
            'dvh',
            'svh',
            'lvh',
            'vw',
            'dvw',
            'svw',
            'lvw',
            'vi',
            'dvi',
            'svi',
            'lvi',
            'vb',
            'dvb',
            'svb',
            'lvb',
            'vmin',
            'dvmin',
            'svmin',
            'lvmin',
            'vmax',
            'dvmax',
            'svmax',
            'lvmax',
            'rem',
            'rex',
            'rch',
            'rcap',
            'ric',
            'rlh',
            '%',
            'em',
            'ex',
            'ch',
            'cap',
            'ic',
            'lh',
            'fr',
            'cqw',
            'cqh',
            'cqi',
            'cqb',
            'cqmin',
            'cqmax',
            'Q',
        ]);
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public static function provideNonLengthUnit(): array
    {
        return self::mapUnitListForDataProvider([
            'deg',
            'grad',
            'rad',
            's',
            'ms',
            'turn',
            'Hz',
            'kHz',
            'dpi',
            'dpcm',
            'dppx',
            'x',
        ]);
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public static function provideUncategorizedUnit(): array
    {
        return self::mapUnitListForDataProvider([
            'zz', // lowercase, but undefined
            'Z', // uppercase, but undefined
            'μm', // not likely to ever be valid, but uses Unicode
        ]);
    }

    /**
     * @test
     *
     * @param non-empty-string $unit
     *
     * @dataProvider provideLengthUnit
     * @dataProvider provideNonLengthUnit
     * @dataProvider provideUncategorizedUnit
     */
    public function parsesUnit(string $unit): void
    {
        $parsedSize = Size::parse(new ParserState('1' . $unit, Settings::create()));

        self::assertSame($unit, $parsedSize->getUnit());
    }

    /**
     * @test
     *
     * @param non-empty-string $unit
     *
     * @dataProvider provideLengthUnit
     */
    public function isLengthReturnsTrueForLengthUnit(string $unit): void
    {
        $parsedSize = Size::parse(new ParserState('1' . $unit, Settings::create()));

        self::assertTrue($parsedSize->isLength());
    }

    /**
     * @test
     *
     * @param non-empty-string $unit
     *
     * @dataProvider provideNonLengthUnit
     */
    public function isLengthReturnsFalseForNonLengthUnit(string $unit): void
    {
        $parsedSize = Size::parse(new ParserState('1' . $unit, Settings::create()));

        self::assertFalse($parsedSize->isLength());
    }

    /**
     * @return array<non-empty-string, array{0: float, 1: non-empty-string}>
     */
    public static function provideNumberAndExpectedRendering(): array
    {
        return [
            '1e-7' => [1e-7, '.0000001'],
            '-1e-7' => [-1e-7, '-.0000001'],
            '1.23456789e-5' => [1.23456789e-5, '.0000123456789'],
            '-2.5e-8' => [-2.5e-8, '-.000000025'],
            '1e-5' => [1e-5, '.00001'],
            '1e-15' => [1e-15, '.000000000000001'],
            '1e-18' => [1e-18, '.000000000000000001'],
            '1e-40' => [1e-40, '.0000000000000000000000000000000000000001'],
            '10000000000000000000000' => [10000000000000000000000, '10000000000000000000000'],
            // TODO: the expected rendering may vary depending on the precision of the FPU
            '3.0418206565232E+21' => [3.0418206565232E+21, '3041820656523200167936'],
        ];
    }

    /**
     * @test
     *
     * @dataProvider provideNumberAndExpectedRendering
     */
    public function renderWritesNumberInValidCssSyntaxWithoutLosingDigits(float $number, string $expected): void
    {
        $subject = new Size($number, 'px');

        self::assertSame($expected . 'px', $subject->render(OutputFormat::create()));
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public static function provideLocale(): array
    {
        return [
            'pt_PT' => ['pt_PT'],
            'pt_PT.UTF-8' => ['pt_PT.UTF-8'],
            'de_DE' => ['de_DE'],
            'de_DE.UTF-8' => ['de_DE.UTF-8'],
            'no' => ['no'],
        ];
    }

    /**
     * @return DataProvider<non-empty-string, array{0: float, 1: non-empty-string, 2: non-empty-string}>
     */
    public static function provideNumberAndExpectedRenderingAndLocale(): DataProvider
    {
        return DataProvider::cross(self::provideNumberAndExpectedRendering(), self::provideLocale());
    }

    /**
     * @test
     *
     * @dataProvider provideNumberAndExpectedRenderingAndLocale
     */
    public function renderWritesNumberLocaleIndependent(float $number, string $expected, string $locale): void
    {
        $subject = new Size($number, 'px');

        if (\setlocale(LC_ALL, $locale) === false) {
            self::markTestSkipped('The locale ' . $locale . ' is not available.');
        }

        try {
            $result = $subject->render(OutputFormat::create());
        } finally {
            \setlocale(LC_ALL, null); // restore default
        }

        self::assertSame($expected . 'px', $result);
    }

    /**
     * @test
     */
    public function parsesNegativeDecimal(): void
    {
        $parserState = new ParserState('-1.5px', Settings::create());

        $result = Size::parse($parserState);

        self::assertSame(-1.5, $result->getNumber());
        self::assertSame('px', $result->getUnit());
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string, 1: float, 2: ?non-empty-string}>
     */
    public static function provideNumberOrDimensionWithLeadingPlusSignAndExpectedRepresentation(): array
    {
        return [
            'integer with unit' => ['+5px', 5.0, 'px'],
            'decimal with unit' => ['+1.5em', 1.5, 'em'],
            'decimal without leading zero' => ['+.5em', 0.5, 'em'],
            'number without unit' => ['+2', 2.0, null],
            'scientific notation' => ['+1e3', 1000.0, null],
        ];
    }

    /**
     * @test
     *
     * @param non-empty-string $css
     * @param ?non-empty-string $expectedUnit
     *
     * @dataProvider provideNumberOrDimensionWithLeadingPlusSignAndExpectedRepresentation
     */
    public function parsesNumberWithLeadingPlusSign(string $css, float $expectedNumber, ?string $expectedUnit): void
    {
        $parserState = new ParserState($css, Settings::create());

        $result = Size::parse($parserState);

        self::assertSame($expectedNumber, $result->getNumber());
        self::assertSame($expectedUnit, $result->getUnit());
        self::assertTrue($parserState->isEnd());
    }

    /**
     * @test
     */
    public function parsesDecimalWithoutLeadingZero(): void
    {
        $parserState = new ParserState('.5em', Settings::create());

        $result = Size::parse($parserState);

        self::assertSame(0.5, $result->getNumber());
        self::assertSame('em', $result->getUnit());
    }

    /**
     * @test
     */
    public function parsesScientificNotationWithoutUnit(): void
    {
        $parserState = new ParserState('1e3', Settings::create());

        $result = Size::parse($parserState);

        self::assertSame(1000.0, $result->getNumber());
        self::assertNull($result->getUnit());
    }

    /**
     * @test
     */
    public function parsesScientificNotationWithNegativeExponentAndUnit(): void
    {
        $parserState = new ParserState('2E-2s', Settings::create());

        $result = Size::parse($parserState);

        self::assertSame(0.02, $result->getNumber());
        self::assertSame('s', $result->getUnit());
    }

    /**
     * @test
     */
    public function parsesUnitStartingWithE(): void
    {
        $parserState = new ParserState('1em', Settings::create());

        $result = Size::parse($parserState);

        self::assertSame(1.0, $result->getNumber());
        self::assertSame('em', $result->getUnit());
    }

    /**
     * @test
     */
    public function parsesUppercaseUnitToRecommendedCasing(): void
    {
        $parserState = new ParserState('3EM', Settings::create());

        $result = Size::parse($parserState);

        self::assertSame(3.0, $result->getNumber());
        self::assertSame('em', $result->getUnit());
    }

    /**
     * @test
     */
    public function parseThrowsIfNumberNotPresent(): void
    {
        $parserState = new ParserState('px', Settings::create());

        $this->expectException(SourceException::class);
        $this->expectExceptionMessage('Number not found when attempting to parse dimension');

        Size::parse($parserState);
    }
}
