<?php

declare(strict_types=1);

namespace Sabberworm\CSS\Tests\Unit\Property;

use PHPUnit\Framework\TestCase;
use Sabberworm\CSS\Parsing\ParserState;
use Sabberworm\CSS\Parsing\UnexpectedTokenException;
use Sabberworm\CSS\Property\KeyframeSelector;
use Sabberworm\CSS\Property\Selector\CompoundSelector;
use Sabberworm\CSS\Settings;

/**
 * @covers \Sabberworm\CSS\Property\KeyframeSelector
 * @covers \Sabberworm\CSS\Property\Selector
 */
final class KeyframeSelectorTest extends TestCase
{
    /**
     * @test
     */
    public function getArrayRepresentationIncludesClassName(): void
    {
        $subject = new KeyframeSelector('50%');

        $result = $subject->getArrayRepresentation();

        self::assertSame('KeyframeSelector', $result['class']);
    }

    /**
     * @test
     */
    public function getArrayRepresentationIncludesComponent(): void
    {
        $subject = new KeyframeSelector([new CompoundSelector('50%')]);

        $result = $subject->getArrayRepresentation();

        self::assertSame('50%', $result['components'][0]['value'] ?? null);
    }

    /**
     * @test
     */
    public function isValidThrowsForSelectorThatIsNotValidUtf8(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('The selector is not valid UTF-8.');
        $this->expectExceptionCode(1787284398);

        KeyframeSelector::isValid("a\xFF");
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public static function provideValidKeyframeSelector(): array
    {
        return [
            'from' => ['from'],
            'to' => ['to'],
            'integer percentage' => ['50%'],
            'decimal percentage' => ['50.5%'],
            'decimal percentage without integer part' => ['.5%'],
            'decimal percentage with surrounding whitespace' => [' 50.5% '],
        ];
    }

    /**
     * @test
     *
     * @dataProvider provideValidKeyframeSelector
     */
    public function isValidReturnsTrueForValidSelector(string $selector): void
    {
        self::assertTrue(KeyframeSelector::isValid($selector));
    }

    /**
     * @test
     *
     * @param non-empty-string $selector
     *
     * @dataProvider provideValidKeyframeSelector
     */
    public function parsesValidSelector(string $selector): void
    {
        $subject = KeyframeSelector::parse(new ParserState($selector, Settings::create()));

        $result = $subject->getArrayRepresentation();

        self::assertCount(1, $result['components']);
        self::assertSame(\trim($selector), $result['components'][0]['value'] ?? null);
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public static function provideInvalidKeyframeSelector(): array
    {
        return [
            'percent sign only' => ['%'],
            'decimal point without fractional part' => ['50.%'],
            'two decimal points' => ['5.0.5%'],
        ];
    }

    /**
     * `parse()` currently accepts these, as it takes the whitespace as a descendant combinator.
     *
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public static function provideInvalidKeyframeSelectorForIsValid(): array
    {
        return [
            'whitespace before percent sign' => ['50 %'],
            'two percentages' => ['50% 60%'],
        ];
    }

    /**
     * @test
     *
     * @dataProvider provideInvalidKeyframeSelector
     * @dataProvider provideInvalidKeyframeSelectorForIsValid
     */
    public function isValidReturnsFalseForInvalidSelector(string $selector): void
    {
        self::assertFalse(KeyframeSelector::isValid($selector));
    }

    /**
     * @test
     *
     * @param non-empty-string $selector
     *
     * @dataProvider provideInvalidKeyframeSelector
     */
    public function parseThrowsExceptionWithInvalidSelector(string $selector): void
    {
        $this->expectException(UnexpectedTokenException::class);

        KeyframeSelector::parse(new ParserState($selector, Settings::create()));
    }
}
