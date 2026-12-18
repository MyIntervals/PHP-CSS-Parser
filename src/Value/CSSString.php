<?php

declare(strict_types=1);

namespace Sabberworm\CSS\Value;

use Sabberworm\CSS\OutputFormat;
use Sabberworm\CSS\Parsing\ParserState;
use Sabberworm\CSS\Parsing\SourceException;
use Sabberworm\CSS\Parsing\UnexpectedEOFException;
use Sabberworm\CSS\Parsing\UnexpectedTokenException;
use Sabberworm\CSS\ShortClassNameProvider;

/**
 * This class is a wrapper for quoted strings to distinguish them from keywords.
 *
 * `CSSString`s always output with double quotes.
 */
class CSSString extends PrimitiveValue
{
    use ShortClassNameProvider;

    /**
     * @var string
     */
    private $string;

    /**
     * @param int<1, max>|null $lineNumber
     */
    public function __construct(string $string, ?int $lineNumber = null)
    {
        $this->string = $string;
        parent::__construct($lineNumber);
    }

    /**
     * @throws SourceException
     * @throws UnexpectedEOFException
     * @throws UnexpectedTokenException
     *
     * @internal since V8.8.0
     */
    public static function parse(ParserState $parserState): CSSString
    {
        $begin = $parserState->peek();
        $quote = null;
        if ($begin === "'") {
            $quote = "'";
        } elseif ($begin === '"') {
            $quote = '"';
        }
        if ($quote !== null) {
            $parserState->consume($quote);
        }
        $result = '';
        if ($quote === null) {
            // Unquoted strings end in whitespace or with braces, brackets, parentheses
            while (true) {
                $matchResult = \preg_match('/[\\s{}()<>\\[\\]]/is', $parserState->peek());
                if (!\is_int($matchResult)) {
                    throw new \RuntimeException('The regular expression match failed.', 1795787522);
                }
                if ($matchResult !== 0) {
                    break;
                }
                $result .= $parserState->parseCharacter(false);
            }
        } else {
            while (!$parserState->comes($quote)) {
                $content = $parserState->parseCharacter(false);
                if ($content === null) {
                    throw new SourceException(
                        "Non-well-formed quoted string {$parserState->peek(3)}",
                        $parserState->currentLine()
                    );
                }
                $result .= $content;
            }
            $parserState->consume($quote);
        }
        return new CSSString($result, $parserState->currentLine());
    }

    public function setString(string $string): void
    {
        $this->string = $string;
    }

    public function getString(): string
    {
        return $this->string;
    }

    /**
     * @return non-empty-string
     */
    public function render(OutputFormat $outputFormat): string
    {
        return $outputFormat->getStringQuotingType()
            . $this->escape($this->string, $outputFormat)
            . $outputFormat->getStringQuotingType();
    }

    /**
     * @return array<string, bool|int|float|string|array<mixed>|null>
     *
     * @internal
     */
    public function getArrayRepresentation(): array
    {
        return [
            'class' => $this->getShortClassName(),
            // We're using the term "contents" here to make the difference to the class more clear.
            'contents' => $this->string,
        ];
    }

    private function escape(string $string, OutputFormat $outputFormat): string
    {
        $charactersToEscape = '\\';
        $charactersToEscape .= ($outputFormat->getStringQuotingType() === '"' ? '"' : "'");
        $withEscapedQuotes = \addcslashes($string, $charactersToEscape);

        // CSS does not allow any newline character (LF, CR or FF) unescaped in a string.
        // The space ends the escape, so that a following hex digit is not taken as part of it.
        $withNewlineEncoded = \str_replace(["\n", "\r", "\f"], ['\\A ', '\\D ', '\\C '], $withEscapedQuotes);

        return $withNewlineEncoded;
    }
}
