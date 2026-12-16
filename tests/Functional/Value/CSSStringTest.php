<?php

declare(strict_types=1);

namespace Sabberworm\CSS\Tests\Functional\Value;

use PHPUnit\Framework\TestCase;
use Sabberworm\CSS\OutputFormat;
use Sabberworm\CSS\Parsing\ParserState;
use Sabberworm\CSS\Settings;
use Sabberworm\CSS\Value\CSSString;

/**
 * @covers \Sabberworm\CSS\Value\CSSString
 */
final class CSSStringTest extends TestCase
{
    /**
     * @return array<non-empty-string, array{0: bool}>
     */
    public static function provideMultibyteSupportFlag(): array
    {
        return [
            'with multibyte support' => [true],
            'without multibyte support' => [false],
        ];
    }

    /**
     * @test
     *
     * @dataProvider provideMultibyteSupportFlag
     */
    public function parseThrowsForUnquotedStringThatIsNotValidUtf8(bool $multibyteSupport): void
    {
        if (\PHP_VERSION_ID < 70304) {
            // https://bugs.php.net/76127
            self::markTestSkipped('Before PHP 7.3.4 preg_split did not return false for invalid UTF-8');
        }

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('The CSS is not valid UTF-8.');
        $this->expectExceptionCode(1787112623);

        $parserState = new ParserState("\xFF", Settings::create()->withMultibyteSupport($multibyteSupport));
        CSSString::parse($parserState);
    }

    /**
     * @test
     *
     * @dataProvider provideMultibyteSupportFlag
     */
    public function parseParsesUnquotedStringWithUtf8Character(bool $multibyteSupport): void
    {
        $parserState = new ParserState('café cd', Settings::create()->withMultibyteSupport($multibyteSupport));

        $result = CSSString::parse($parserState);

        self::assertSame('café', $result->getString());
    }

    /**
     * @test
     */
    public function parseParsesUnquotedStringWithSingleByteCharsetCharacter(): void
    {
        $parserState = new ParserState(
            "caf\xE9 cd",
            Settings::create()->withMultibyteSupport(true)->withDefaultCharset('ISO-8859-1')
        );

        $result = CSSString::parse($parserState);

        self::assertSame("caf\xE9", $result->getString());
    }

    /**
     * @test
     */
    public function doesNotEscapeSingleQuotesThatDoNotNeedToBeEscaped(): void
    {
        $input = "data:image/svg+xml,%3Csvg width='24' height='24' viewBox='0 0 24 24' fill='none'"
            . " xmlns='http://www.w3.org/2000/svg'%3E%3Cpath fill-rule='evenodd' clip-rule='evenodd'"
            . " d='M14.3145 2 3V11.9987H17.5687L18 8.20761H14.3145L14.32 6.31012C14.32 5.32134 14.4207"
            . ' 4.79153 15.9426 4.79153H17.977V1H14.7223C10.8129 1 9.43687 2.83909 9.43687 '
            . " 5.93187V8.20804H7V11.9991H9.43687V23H14.3145Z' fill='black'/%3E%3C/svg%3E%0A";

        $outputFormat = OutputFormat::createPretty();

        self::assertSame("\"{$input}\"", (new CSSString($input))->render($outputFormat));

        $outputFormat->setStringQuotingType("'");

        $expected = str_replace("'", "\\'", $input);

        self::assertSame("'{$expected}'", (new CSSString($input))->render($outputFormat));
    }

    /**
     * @test
     */
    public function doesNotEscapeDoubleQuotesThatDoNotNeedToBeEscaped(): void
    {
        $input = '"Hello World"';

        $outputFormat = OutputFormat::createPretty();

        self::assertSame('"\\"Hello World\\""', (new CSSString($input))->render($outputFormat));

        $outputFormat->setStringQuotingType("'");

        self::assertSame("'{$input}'", (new CSSString($input))->render($outputFormat));
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public static function provideStringWithNewline(): array
    {
        return [
            'newline before hex digit' => ["1\n2"],
            'newline before space' => ["1\n 2"],
        ];
    }

    /**
     * @test
     *
     * @param non-empty-string $string
     *
     * @dataProvider provideStringWithNewline
     */
    public function renderedNewlineIsParsedAsNewline(string $string): void
    {
        $rendered = (new CSSString($string))->render(OutputFormat::create());

        $result = CSSString::parse(new ParserState($rendered, Settings::create()));

        self::assertSame($string, $result->getString());
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string, 1: non-empty-string}>
     */
    public static function provideStringWithOtherNewlineCharacter(): array
    {
        return [
            'carriage return' => ["1\r2", '"1\\D 2"'],
            'form feed' => ["1\f2", '"1\\C 2"'],
        ];
    }

    /**
     * @test
     *
     * @param non-empty-string $string
     * @param non-empty-string $expected
     *
     * @dataProvider provideStringWithOtherNewlineCharacter
     */
    public function rendersOtherNewlineCharacterEscaped(string $string, string $expected): void
    {
        $result = (new CSSString($string))->render(OutputFormat::create());

        self::assertSame($expected, $result);
    }

    /**
     * @test
     *
     * @param non-empty-string $string
     *
     * @dataProvider provideStringWithOtherNewlineCharacter
     */
    public function renderedOtherNewlineCharacterIsParsedAsSameCharacter(string $string): void
    {
        $rendered = (new CSSString($string))->render(OutputFormat::create());

        $result = CSSString::parse(new ParserState($rendered, Settings::create()));

        self::assertSame($string, $result->getString());
    }

    /**
     * @test
     */
    public function parseParsesSingleQuotedStringWithWhitespace(): void
    {
        $parserState = new ParserState("'a b'", Settings::create());

        $result = CSSString::parse($parserState);

        self::assertSame('a b', $result->getString());
    }

    /**
     * @test
     */
    public function parseParsesDoubleQuotedStringWithWhitespace(): void
    {
        $parserState = new ParserState('"a b"', Settings::create());

        $result = CSSString::parse($parserState);

        self::assertSame('a b', $result->getString());
    }

    /**
     * @test
     *
     * @dataProvider provideUnquotedStringTerminators
     */
    public function parseParsesUnquotedStringEndingAtTerminator(string $terminator): void
    {
        $parserState = new ParserState('ab' . $terminator . 'cd', Settings::create());

        $result = CSSString::parse($parserState);

        self::assertSame('ab', $result->getString());
    }

    /**
     * @test
     */
    public function parseReplacesEscapedZeroSurrogateAndOutOfRangeCodePointsWithReplacementCharacter(): void
    {
        $parserState = new ParserState('"a\\0 b\\D800 c\\110000"', Settings::create());

        $result = CSSString::parse($parserState);

        self::assertSame("a\u{FFFD}b\u{FFFD}c\u{FFFD}", $result->getString());
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public static function provideUnquotedStringTerminators(): array
    {
        return [
            'space' => [' '],
            'tab' => ["\t"],
            'line feed' => ["\n"],
            'opening brace' => ['{'],
            'closing brace' => ['}'],
            'opening parenthesis' => ['('],
            'closing parenthesis' => [')'],
            'less-than sign' => ['<'],
            'greater-than sign' => ['>'],
            'opening bracket' => ['['],
            'closing bracket' => [']'],
        ];
    }
}
