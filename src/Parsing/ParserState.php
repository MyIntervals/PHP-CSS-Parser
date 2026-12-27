<?php

declare(strict_types=1);

namespace Sabberworm\CSS\Parsing;

use Sabberworm\CSS\Comment\Comment;
use Sabberworm\CSS\Settings;

/**
 * @internal since 8.7.0
 */
class ParserState
{
    public const EOF = null;

    /**
     * @var Settings
     */
    private $parserSettings;

    /**
     * @var string
     */
    private $text;

    /**
     * @var array<int, string>
     */
    private $characters;

    /**
     * @var int<0, max>
     */
    private $currentPosition = 0;

    /**
     * will only be used if the CSS does not contain an `@charset` declaration
     *
     * @var string
     */
    private $charset;

    /**
     * whether `$charset` is UTF-8, so that the identifier check does not compare the charset for each character
     *
     * @var bool
     */
    private $charsetIsUtf8 = false;

    /**
     * @var int<1, max> $lineNumber
     */
    private $lineNumber;

    /**
     * @param string $text the complete CSS as text (i.e., usually the contents of a CSS file)
     * @param int<1, max> $lineNumber
     */
    public function __construct(string $text, Settings $parserSettings, int $lineNumber = 1)
    {
        $this->parserSettings = $parserSettings;
        $this->text = $text;
        $this->lineNumber = $lineNumber;
        $this->setCharset($this->parserSettings->getDefaultCharset());
    }

    /**
     * Sets the charset to be used if the CSS does not contain an `@charset` declaration.
     */
    public function setCharset(string $charset): void
    {
        $this->charset = $charset;
        $this->charsetIsUtf8 = $this->streql($this->charset, 'utf-8');
        $this->characters = $this->strsplit($this->text);
    }

    /**
     * @return int<1, max>
     */
    public function currentLine(): int
    {
        return $this->lineNumber;
    }

    /**
     * @return int<1, max> the 1-based column within the current line
     */
    public function currentColumn(): int
    {
        $lineStart = $this->currentPosition;
        while (($lineStart > 0) && ($this->characters[$lineStart - 1] !== "\n")) {
            --$lineStart;
        }

        return $this->currentPosition - $lineStart + 1;
    }

    /**
     * @return int<0, max> the offset from the start of the input
     */
    public function currentOffset(): int
    {
        return $this->currentPosition;
    }

    public function getSettings(): Settings
    {
        return $this->parserSettings;
    }

    public function anchor(): Anchor
    {
        return new Anchor($this->currentPosition, $this);
    }

    /**
     * @param int<0, max> $position
     */
    public function setPosition(int $position): void
    {
        $this->currentPosition = $position;
    }

    /**
     * @return non-empty-string
     *
     * @throws UnexpectedTokenException
     */
    public function parseIdentifier(bool $ignoreCase = true): string
    {
        if ($this->isEnd()) {
            throw new UnexpectedEOFException('', '', 'identifier', $this->lineNumber);
        }
        $result = $this->parseCharacter(true);
        if ($result === null) {
            throw new UnexpectedTokenException('', $this->peek(5), 'identifier', $this->lineNumber);
        }
        while (!$this->isEnd() && ($character = $this->parseCharacter(true)) !== null) {
            if ($this->isValidUnescapedCharacterForIdentifier($character)) {
                $result .= $character;
            } else {
                $result .= '\\' . $character;
            }
        }
        if ($ignoreCase) {
            $result = $this->strtolower($result);
        }

        return $result;
    }

    /**
     * @throws UnexpectedEOFException
     * @throws UnexpectedTokenException
     *
     * @phpstan-impure This method advances the parser state.
     */
    public function parseCharacter(bool $isForIdentifier): ?string
    {
        if ($this->peek() === '\\') {
            $this->consume('\\');
            if ($this->comes("\n") || $this->comes("\r") || $this->comes("\f")) {
                // In a string, an escaped newline is a line continuation and produces nothing.
                if (!$isForIdentifier) {
                    $this->consume($this->comes("\r\n") ? 2 : 1);
                }
                return '';
            }
            $matchResult = \preg_match('/[0-9a-fA-F]/S', $this->peek());
            if (!\is_int($matchResult)) {
                throw new \RuntimeException('The regular expression match failed.', 1795787523);
            }
            if ($matchResult === 0) {
                return $this->consume(1);
            }
            $hexCodePoint = $this->consumeExpression('/^[0-9a-fA-F]{1,6}+/', 6);
            if ($this->strlen($hexCodePoint) < 6) {
                // Consume whitespace after incomplete unicode escape
                $matchResult = \preg_match('/\\s/isS', $this->peek());
                if (!\is_int($matchResult)) {
                    throw new \RuntimeException('The regular expression match failed.', 1795787524);
                }
                if ($matchResult !== 0) {
                    if ($this->comes("\r\n")) {
                        $this->consume(2);
                    } else {
                        $this->consume(1);
                    }
                }
            }
            $codePoint = \intval($hexCodePoint, 16);
            // Zero, a surrogate or a code point beyond the Unicode range is replaced with U+FFFD.
            // See https://www.w3.org/TR/css-syntax-3/#consume-escaped-code-point
            if ($codePoint === 0 || ($codePoint >= 0xD800 && $codePoint <= 0xDFFF) || $codePoint > 0x10FFFF) {
                $codePoint = 0xFFFD;
            }
            $utf32EncodedCharacter = '';
            for ($i = 0; $i < 4; ++$i) {
                $utf32EncodedCharacter .= \chr($codePoint & 0xff);
                $codePoint = $codePoint >> 8;
            }
            // The suppression is needed because `\iconv` emits a notice, as well as returning `false`, on failure.
            $convertedCharacter = @\iconv('utf-32le', $this->charset, $utf32EncodedCharacter);
            if (!\is_string($convertedCharacter)) {
                throw new \RuntimeException(
                    'The Unicode escape sequence could not be converted to the target character set.',
                    1787112620
                );
            }
            return $convertedCharacter;
        }
        if ($isForIdentifier) {
            if ($this->isValidUnescapedCharacterForIdentifier($this->peek())) {
                return $this->consume(1);
            }
        } else {
            return $this->consume(1);
        }

        return null;
    }

    /**
     * Consumes whitespace and/or comments until the next non-whitespace character that isn't a slash opening a comment.
     *
     * @param list<Comment> $comments Any comments consumed will be appended to this array.
     *
     * @return string the whitespace consumed, without the comments
     *
     * @throws UnexpectedEOFException
     * @throws UnexpectedTokenException
     *
     * @phpstan-impure
     * This method may change the state of the object by advancing the internal position;
     * it does not simply 'get' a value.
     */
    public function consumeWhiteSpace(array &$comments = []): string
    {
        $consumed = '';
        do {
            while (true) {
                $matchResult = \preg_match('/\\s/isS', $this->peek());
                if (!\is_int($matchResult)) {
                    throw new \RuntimeException('The regular expression match failed.', 1795787521);
                }
                if ($matchResult !== 1) {
                    break;
                }
                $consumed .= $this->consume(1);
            }
            if ($this->parserSettings->usesLenientParsing()) {
                try {
                    $comment = $this->consumeComment();
                } catch (UnexpectedEOFException $e) {
                    $this->currentPosition = \count($this->characters);
                    break;
                }
            } else {
                $comment = $this->consumeComment();
            }
            if ($comment instanceof Comment) {
                $comments[] = $comment;
            }
        } while ($comment instanceof Comment);

        return $consumed;
    }

    /**
     * @param non-empty-string $string
     */
    public function comes(string $string, bool $caseInsensitive = false): bool
    {
        $peek = $this->peek(\strlen($string));

        return ($peek !== '') && $this->streql($peek, $string, $caseInsensitive);
    }

    /**
     * @param int<1, max> $length
     */
    public function peek(int $length = 1, int $offset = 0): string
    {
        $offset += $this->currentPosition;
        if ($offset >= \count($this->characters)) {
            return '';
        }

        return $this->substr($offset, $length);
    }

    /**
     * @param string|int<1, max> $value
     *
     * @throws UnexpectedEOFException
     * @throws UnexpectedTokenException
     */
    public function consume($value = 1): string
    {
        if (\is_string($value)) {
            $numberOfLines = \substr_count($value, "\n");
            $length = $this->strlen($value);
            if (!$this->streql($this->substr($this->currentPosition, $length), $value)) {
                throw new UnexpectedTokenException(
                    $value,
                    $this->peek(\max($length, 5)),
                    'literal',
                    $this->lineNumber
                );
            }

            $this->lineNumber += $numberOfLines;
            $this->currentPosition += $this->strlen($value);
            $result = $value;
        } else {
            if ($this->currentPosition + $value > \count($this->characters)) {
                throw new UnexpectedEOFException((string) $value, $this->peek(5), 'count', $this->lineNumber);
            }

            $result = $this->substr($this->currentPosition, $value);
            $numberOfLines = \substr_count($result, "\n");
            $this->lineNumber += $numberOfLines;
            $this->currentPosition += $value;
        }

        return $result;
    }

    /**
     * If the possibly-expected next content is next, consume it.
     *
     * @param non-empty-string $nextContent
     *
     * @return bool whether the possibly-expected content was found and consumed
     */
    public function consumeIfComes(string $nextContent): bool
    {
        $length = $this->strlen($nextContent);
        if (!$this->streql($this->substr($this->currentPosition, $length), $nextContent)) {
            return false;
        }

        $numberOfLines = \substr_count($nextContent, "\n");
        $this->lineNumber += $numberOfLines;
        $this->currentPosition += $this->strlen($nextContent);

        return true;
    }

    /**
     * @param string $expression
     * @param int<1, max>|null $maximumLength
     *
     * @throws UnexpectedEOFException
     * @throws UnexpectedTokenException
     */
    public function consumeExpression(string $expression, ?int $maximumLength = null): string
    {
        $matches = null;
        $input = ($maximumLength !== null) ? $this->peek($maximumLength) : $this->inputLeft();
        $matchResult = \preg_match($expression, $input, $matches, PREG_OFFSET_CAPTURE);
        if (!\is_int($matchResult)) {
            throw new \RuntimeException('The CSS is not valid UTF-8.', 1787112622);
        }
        if ($matchResult !== 1) {
            throw new UnexpectedTokenException($expression, $this->peek(5), 'expression', $this->lineNumber);
        }

        return $this->consume($matches[0][0]);
    }

    /**
     * @return Comment|false
     */
    public function consumeComment()
    {
        $lineNumber = $this->lineNumber;
        $comment = null;

        if ($this->comes('/*')) {
            $this->consume(1);
            $comment = '';
            while (($char = $this->consume(1)) !== '') {
                $comment .= $char;
                if ($this->comes('*/')) {
                    $this->consume(2);
                    break;
                }
            }
        }

        // We skip the * which was included in the comment.
        return \is_string($comment) ? new Comment(\substr($comment, 1), $lineNumber) : false;
    }

    public function isEnd(): bool
    {
        return $this->currentPosition >= \count($this->characters);
    }

    /**
     * @param list<string|self::EOF>|string|self::EOF $stopCharacters
     * @param list<Comment> $comments
     *
     * @throws UnexpectedEOFException
     * @throws UnexpectedTokenException
     */
    public function consumeUntil(
        $stopCharacters,
        bool $includeEnd = false,
        bool $consumeEnd = false,
        array &$comments = []
    ): string {
        $stopCharacters = \is_array($stopCharacters) ? $stopCharacters : [$stopCharacters];
        $consumedCharacters = '';
        $start = $this->currentPosition;

        $comments = \array_merge($comments, $this->consumeComments());
        while (!$this->isEnd()) {
            $character = $this->consume(1);
            if (\in_array($character, $stopCharacters, true)) {
                if ($includeEnd) {
                    $consumedCharacters .= $character;
                } elseif (!$consumeEnd) {
                    $this->currentPosition -= $this->strlen($character);
                }
                return $consumedCharacters;
            }
            $consumedCharacters .= $character;
            $comments = \array_merge($comments, $this->consumeComments());
        }

        if (\in_array(self::EOF, $stopCharacters, true)) {
            return $consumedCharacters;
        }

        $this->currentPosition = $start;
        throw new UnexpectedEOFException(
            'One of ("' . \implode('","', $stopCharacters) . '")',
            $this->peek(5),
            'search',
            $this->lineNumber
        );
    }

    private function inputLeft(): string
    {
        return $this->substr($this->currentPosition, -1);
    }

    /**
     * @internal
     */
    public function usesUtf8Charset(): bool
    {
        return $this->streql($this->charset, 'utf-8');
    }

    public function streql(string $string1, string $string2, bool $caseInsensitive = true): bool
    {
        return $caseInsensitive
            ? ($this->strtolower($string1) === $this->strtolower($string2))
            : ($string1 === $string2);
    }

    /**
     * @param int<1, max> $numberOfCharacters
     */
    public function backtrack(int $numberOfCharacters): void
    {
        $this->currentPosition -= $numberOfCharacters;
    }

    /**
     * @return int<0, max>
     */
    public function strlen(string $string): int
    {
        if ($this->parserSettings->hasMultibyteSupport()) {
            return \mb_strlen($string, $this->charset);
        }

        return $this->streql($this->charset, 'utf-8') ? \count($this->strsplit($string)) : \strlen($string);
    }

    /**
     * @param int<0, max> $offset
     */
    private function substr(int $offset, int $length): string
    {
        if ($length < 0) {
            $length = \count($this->characters) - $offset + $length;
        }
        if ($offset + $length > \count($this->characters)) {
            $length = \count($this->characters) - $offset;
        }
        $result = '';
        while ($length > 0) {
            $result .= $this->characters[$offset];
            $offset++;
            $length--;
        }

        return $result;
    }

    /**
     * @return ($string is non-empty-string ? non-empty-string : string)
     */
    private function strtolower(string $string): string
    {
        return $this->parserSettings->hasMultibyteSupport()
            ? \mb_strtolower($string, $this->charset)
            : \strtolower($string);
    }

    /**
     * @return list<string>
     */
    private function strsplit(string $string): array
    {
        // UTF-8 is natively supported by PCRE, so it does not need `mbstring`.
        if ($this->streql($this->charset, 'utf-8')) {
            $result = \preg_split('//u', $string, -1, PREG_SPLIT_NO_EMPTY);
            if (!\is_array($result)) {
                throw new \RuntimeException('The CSS is not valid UTF-8.', 1787112623);
            }
        } elseif ($this->parserSettings->hasMultibyteSupport()) {
            $length = \mb_strlen($string, $this->charset);
            $result = [];
            for ($i = 0; $i < $length; ++$i) {
                $result[] = \mb_substr($string, $i, 1, $this->charset);
            }
        } else {
            $result = ($string !== '') ? \str_split($string) : [];
        }

        return $result;
    }

    private function isValidUnescapedCharacterForIdentifier(string $character): bool
    {
        // Ranges: a-z A-Z 0-9 _ - and code points from U+00A0 upwards,
        // or bytes from 0xA0 upwards if the characters are not split as UTF-8.
        $pattern = $this->charsetIsUtf8
            ? '/^[a-zA-Z0-9_\\x{00A0}-\\x{10FFFF}-]/u'
            : '/^[a-zA-Z0-9_\\xA0-\\xFF-]/';

        $matchResult = \preg_match($pattern, $character);
        if (!\is_int($matchResult)) {
            throw new \RuntimeException('The regular expression match failed.', 1795797859);
        }

        return $matchResult === 1;
    }

    /**
     * @return list<Comment>
     */
    private function consumeComments(): array
    {
        $comments = [];

        while (true) {
            $comment = $this->consumeComment();
            if ($comment instanceof Comment) {
                $comments[] = $comment;
            } else {
                return $comments;
            }
        }
    }
}
