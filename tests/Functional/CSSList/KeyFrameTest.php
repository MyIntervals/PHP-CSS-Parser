<?php

declare(strict_types=1);

namespace Sabberworm\CSS\Tests\Functional\CSSList;

use PHPUnit\Framework\TestCase;
use Sabberworm\CSS\CSSList\CSSList;
use Sabberworm\CSS\CSSList\KeyFrame;
use Sabberworm\CSS\OutputFormat;
use Sabberworm\CSS\Parser;
use Sabberworm\CSS\Parsing\ParserState;
use Sabberworm\CSS\Settings;

/**
 * @covers \Sabberworm\CSS\CSSList\KeyFrame
 */
final class KeyFrameTest extends TestCase
{
    /**
     * @test
     */
    public function renderRendersVendorKeyFrameAndAnimationName(): void
    {
        $subject = new KeyFrame();
        $subject->setVendorKeyFrame('-webkit-keyframes');
        $subject->setAnimationName('spin');

        self::assertSame('@-webkit-keyframes spin {}', $subject->render(OutputFormat::create()));
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public static function provideKeyframeSelector(): array
    {
        return [
            'from' => ['from'],
            'to' => ['to'],
            'integer percentage' => ['50%'],
            'decimal percentage' => ['33.3%'],
            'decimal percentage without integer part' => ['.5%'],
            'list with decimal percentage' => ['33.3%, 66.6%'],
        ];
    }

    /**
     * @test
     *
     * @param non-empty-string $selector
     *
     * @dataProvider provideKeyframeSelector
     */
    public function keyframeSelectorIsPreserved(string $selector): void
    {
        $css = '@keyframes spin {' . $selector . ' {top: 0;}}';

        $document = (new Parser($css))->parse();

        self::assertSame($css, $document->render(OutputFormat::create()));
    }

    /**
     * @test
     *
     * @param non-empty-string $selector
     *
     * @dataProvider provideKeyframeSelector
     */
    public function parseListPreservesKeyframeSelector(string $selector): void
    {
        $css = $selector . ' {top: 0;}';
        $subject = new KeyFrame();

        CSSList::parseList(new ParserState($css, Settings::create()), $subject);

        self::assertSame('@keyframes none {' . $css . '}', $subject->render(OutputFormat::create()));
    }
}
