<?php

declare(strict_types=1);

namespace Sabberworm\CSS\Property\Selector;

use Sabberworm\CSS\Comment\Comment;
use Sabberworm\CSS\OutputFormat;
use Sabberworm\CSS\Parsing\ParserState;
use Sabberworm\CSS\Parsing\UnexpectedTokenException;
use Sabberworm\CSS\ShortClassNameProvider;

/**
 * Class representing a CSS compound selector.
 * Selectors have to be split at combinators (space, `>`, `+`, `~`) before being passed to this class.
 */
class CompoundSelector implements Component
{
    use ShortClassNameProvider;

    private const PARSER_STOP_CHARACTERS = [
        '{',
        '}',
        '\'',
        '"',
        '(',
        ')',
        '[',
        ']',
        ',',
        ' ',
        "\t",
        "\n",
        "\r",
        '>',
        '+',
        '~',
        ParserState::EOF,
        '', // `ParserState::peek()` returns empty string rather than `ParserState::EOF` when end of string is reached
    ];

    private const SELECTOR_VALIDATION_RX = '/
        ^
            # not starting with whitespace
            (?!\\s)
            (?:
                (?:
                    # any sequence of valid unescaped characters, except quotes
                    [a-zA-Z0-9\\x{00A0}-\\x{FFFF}_^$|*=~\\[\\]()\\-\\s\\.:#+>,]++
                    |
                    # one or more escaped characters
                    (?:\\\\.)++
                    |
                    # quoted text, like in `[id="example"]`
                    (?:
                        # opening quote
                        ([\'"])
                        (?:
                            # sequence of characters except closing quote or backslash
                            (?:(?!\\g{-1}|\\\\).)++
                            |
                            # one or more escaped characters
                            (?:\\\\.)++
                        )*+ # zero or more times
                        # closing quote or end (unmatched quote is currently allowed)
                        (?:\\g{-1}|$)
                    )
                )++ # one or more times
                |
                # keyframe animation progress percentage (e.g. 50%)
                (?:\\d++%)
            )
            # not ending with whitespace
            (?<!\\s)
        $
        /ux';

    /**
     * The same as `SELECTOR_VALIDATION_RX`, but for single-byte charsets, where the CSS is not valid UTF-8 and the
     * characters are not split as UTF-8.  The `u` modifier cannot be used, and the high characters are the bytes
     * U+00A0 to U+00FF instead of the code points U+00A0 upwards.
     */
    private const SELECTOR_VALIDATION_RX_SINGLE_BYTE = '/
        ^
            # not starting with whitespace
            (?!\\s)
            (?:
                (?:
                    # any sequence of valid unescaped characters, except quotes
                    [a-zA-Z0-9\\xA0-\\xFF_^$|*=~\\[\\]()\\-\\s\\.:#+>,]++
                    |
                    # one or more escaped characters
                    (?:\\\\.)++
                    |
                    # quoted text, like in `[id="example"]`
                    (?:
                        # opening quote
                        ([\'"])
                        (?:
                            # sequence of characters except closing quote or backslash
                            (?:(?!\\g{-1}|\\\\).)++
                            |
                            # one or more escaped characters
                            (?:\\\\.)++
                        )*+ # zero or more times
                        # closing quote or end (unmatched quote is currently allowed)
                        (?:\\g{-1}|$)
                    )
                )++ # one or more times
                |
                # keyframe animation progress percentage (e.g. 50%)
                (?:\\d++%)
            )
            # not ending with whitespace
            (?<!\\s)
        $
        /x';

    /**
     * @var non-empty-string
     */
    private $value;

    /**
     * @param non-empty-string $value
     * @param bool $isUtf8 whether `$value` is encoded in UTF-8, as opposed to a single-byte charset
     */
    public function __construct(string $value, bool $isUtf8 = true)
    {
        $this->setValue($value, $isUtf8);
    }

    /**
     * @param list<Comment> $comments
     *
     * @throws UnexpectedTokenException
     *
     * @internal
     */
    public static function parse(ParserState $parserState, array &$comments = []): self
    {
        $selectorParts = [];
        $stringWrapperCharacter = null;
        $functionNestingLevel = 0;
        $isWithinAttribute = false;

        while (true) {
            $selectorParts[] = $parserState->consumeUntil(self::PARSER_STOP_CHARACTERS, false, false, $comments);
            $nextCharacterIsEscaped = self::isCharacterEscaped($selectorParts[\count($selectorParts) - 1]);
            $nextCharacter = $parserState->peek();
            switch ($nextCharacter) {
                case '':
                    // EOF
                    break 2;
                case '\'':
                    // The fallthrough is intentional.
                case '"':
                    if (!$nextCharacterIsEscaped) {
                        if (!\is_string($stringWrapperCharacter)) {
                            $stringWrapperCharacter = $nextCharacter;
                        } elseif ($stringWrapperCharacter === $nextCharacter) {
                            $stringWrapperCharacter = null;
                        }
                    }
                    break;
                case '(':
                    if (!$nextCharacterIsEscaped && !\is_string($stringWrapperCharacter)) {
                        ++$functionNestingLevel;
                    }
                    break;
                case ')':
                    if (!$nextCharacterIsEscaped && !\is_string($stringWrapperCharacter)) {
                        if ($functionNestingLevel <= 0) {
                            throw new UnexpectedTokenException(
                                'anything but',
                                ')',
                                'literal',
                                $parserState->currentLine()
                            );
                        }
                        --$functionNestingLevel;
                    }
                    break;
                case '[':
                    if (!$nextCharacterIsEscaped && !\is_string($stringWrapperCharacter)) {
                        if ($isWithinAttribute) {
                            throw new UnexpectedTokenException(
                                'anything but',
                                '[',
                                'literal',
                                $parserState->currentLine()
                            );
                        }
                        $isWithinAttribute = true;
                    }
                    break;
                case ']':
                    if (!$nextCharacterIsEscaped && !\is_string($stringWrapperCharacter)) {
                        if (!$isWithinAttribute) {
                            throw new UnexpectedTokenException(
                                'anything but',
                                ']',
                                'literal',
                                $parserState->currentLine()
                            );
                        }
                        $isWithinAttribute = false;
                    }
                    break;
                case '{':
                    // The fallthrough is intentional.
                case '}':
                    if (!$nextCharacterIsEscaped && !\is_string($stringWrapperCharacter)) {
                        break 2;
                    }
                    break;
                // A backslash followed by a line break is not a CSS escape.
                case "\n":
                    // The fallthrough is intentional.
                case "\r":
                    if (
                        !\is_string($stringWrapperCharacter)
                        && $functionNestingLevel === 0
                        && !$isWithinAttribute
                    ) {
                        break 2;
                    }
                    break;
                case ',':
                    // The fallthrough is intentional.
                case ' ':
                    // The fallthrough is intentional.
                case "\t":
                    // The fallthrough is intentional.
                case '>':
                    // The fallthrough is intentional.
                case '+':
                    // The fallthrough is intentional.
                case '~':
                    if (
                        !$nextCharacterIsEscaped
                        && !\is_string($stringWrapperCharacter)
                        && $functionNestingLevel === 0
                        && !$isWithinAttribute
                    ) {
                        break 2;
                    }
                    break;
            }
            $selectorParts[] = $parserState->consume(1);
        }

        if ($functionNestingLevel !== 0) {
            throw new UnexpectedTokenException(')', $nextCharacter, 'literal', $parserState->currentLine());
        }
        if (\is_string($stringWrapperCharacter)) {
            throw new UnexpectedTokenException(
                $stringWrapperCharacter,
                $nextCharacter,
                'literal',
                $parserState->currentLine()
            );
        }

        $value = \implode('', $selectorParts);
        if ($value === '') {
            throw new UnexpectedTokenException('selector', $nextCharacter, 'literal', $parserState->currentLine());
        }
        if (!self::isValid($value, $parserState->usesUtf8Charset())) {
            throw new UnexpectedTokenException(
                'Selector component is not valid:',
                '`' . $value . '`',
                'custom',
                $parserState->currentLine()
            );
        }

        return new self($value, $parserState->usesUtf8Charset());
    }

    /**
     * @return non-empty-string
     */
    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * @param non-empty-string $value
     * @param bool $isUtf8 whether `$value` is encoded in UTF-8, as opposed to a single-byte charset
     *
     * @throws \UnexpectedValueException if `$value` contains invalid characters or has surrounding whitespce
     */
    public function setValue(string $value, bool $isUtf8 = true): void
    {
        if (!self::isValid($value, $isUtf8)) {
            throw new \UnexpectedValueException('`' . $value . '` is not a valid compound selector.');
        }

        $this->value = $value;
    }

    /**
     * @return int<0, max>
     */
    public function getSpecificity(): int
    {
        return SpecificityCalculator::calculate($this->value);
    }

    public function render(OutputFormat $outputFormat): string
    {
        return $this->getValue();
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
            'value' => $this->value,
        ];
    }

    private static function isValid(string $value, bool $isUtf8 = true): bool
    {
        $numberOfMatches = \preg_match(
            $isUtf8 ? self::SELECTOR_VALIDATION_RX : self::SELECTOR_VALIDATION_RX_SINGLE_BYTE,
            $value
        );
        if (!\is_int($numberOfMatches)) {
            throw new \RuntimeException('The selector is not valid UTF-8.', 1787283476);
        }

        return $numberOfMatches === 1;
    }

    /**
     * A stop character is escaped when an odd number of backslashes immediately precedes it.
     * `\[` is a literal bracket, and `\\[` is an escaped backslash followed by a real bracket.
     */
    private static function isCharacterEscaped(string $lastPart): bool
    {
        return \strspn(\strrev($lastPart), '\\') % 2 === 1;
    }
}
