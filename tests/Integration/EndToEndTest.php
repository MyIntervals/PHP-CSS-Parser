<?php

declare(strict_types=1);

namespace Sabberworm\CSS\Tests\Integration;

use Pelago\CssTestHelpers\Traits\AssertCss;
use PHPUnit\Framework\TestCase;
use Sabberworm\CSS\OutputFormat;
use Sabberworm\CSS\Parser;
use Sabberworm\CSS\Settings;

use function Safe\file_get_contents;

/**
 * @coversNothing
 */
final class EndToEndTest extends TestCase
{
    use AssertCss;

    public const FIXTURES_PATH = __DIR__ . '/Fixtures';

    /**
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public static function provideOwnCssFixtures(): array
    {
        return [
            'IE hacks' => ['own/ie.css'],
            'Unicode range' => ['own/unicode-range.css'],
            'WebKit vendor prefix' => ['own/webkit.css'],
            'declarations with values' => ['own/values.css'],
            'different specificities' => ['own/specificity.css'],
            'empty' => ['own/empty.css'],
            'escaped identifier' => ['own/identifier-escapes.css'],
            'example 1 from the README' => ['own/1readme.css'],
            'example 2 from the README' => ['own/2readme.css'],
            'functions' => ['own/functions.css'],
            'inner color' => ['own/inner-color.css'],
            'keyframe selector' => ['own/keyframe-selector-validation.css'],
            'nested CSS' => ['own/nested.css'],
            'selector escaping' => ['own/selector-escapes.css'],
            'trailing whitespace' => ['own/trailing-whitespace.css'],
            // '!important' => ['own/important.css'], // fails
            // 'URLs' => ['own/url.css'], // fails
            // 'Unicode characters' => ['own/unicode.css'], // fails
            // 'at-rules' => ['own/atrules.css'], // fails
            // 'calc()' => ['own/calc.css'], // fails
            // 'case insensitivity' => ['own/case-insensitivity.css'], // fails
            // 'colors' => ['own/colortest.css'], // fails
            // 'comments in different places' => ['own/comments.css'], // fails
            // 'escaped tokens' => ['own/escaped-tokens.css'], // fails
            // 'grid with line names' => ['own/grid-linename.css'], // fails
            // 'large z index' => ['own/large-z-index.css'], // fails
            // 'line numbers' => ['own/line-numbers.css'], // fails
            // 'lonely import' => ['own/lonely-import.css'], // fails
            // 'namespaces' => ['own/namespaces.css'], // fails
            // 'nested calc()' => ['own/calc-nested.css'], // fails
            // 'scientific number notation' => ['own/scientific-notation-numbers.css'], // fails
            // 'selector ignores' => ['own/selector-ignores.css'], // fails
            // 'sizes with slashes' => ['own/slashed.css'], // fails
        ];
    }

    /**
     * @test
     *
     * @param non-empty-string $fixture
     * @dataProvider provideOwnCssFixtures
     */
    public function parseWithStrictParsingAndRenderWithDefaultOutputFormatCreatesFunctionallyEquivalentCss(
        string $fixture
    ): void {
        $fixturePath = self::FIXTURES_PATH . '/' . $fixture;
        $originalCss = file_get_contents($fixturePath);

        $settings = Settings::create()->beStrict();
        $parser = new Parser($originalCss, $settings);
        $document = $parser->parse();

        $outputFormat = OutputFormat::create();
        $renderedCss = $document->render($outputFormat);

        self::assertEquivalentCss($originalCss, $renderedCss);
    }

    /**
     * @test
     *
     * @param non-empty-string $fixture
     * @dataProvider provideOwnCssFixtures
     */
    public function parseWithLenientParsingAndRenderWithDefaultOutputFormatCreatesFunctionallyEquivalentCss(
        string $fixture
    ): void {
        $fixturePath = self::FIXTURES_PATH . '/' . $fixture;
        $originalCss = file_get_contents($fixturePath);

        $settings = Settings::create()->withLenientParsing();
        $parser = new Parser($originalCss, $settings);
        $document = $parser->parse();

        $outputFormat = OutputFormat::create();
        $renderedCss = $document->render($outputFormat);

        self::assertEquivalentCss($originalCss, $renderedCss);
    }

    /**
     * @test
     *
     * @param non-empty-string $fixture
     * @dataProvider provideOwnCssFixtures
     */
    public function parseWithStrictParsingAndRenderWithCompactOutputFormatCreatesFunctionallyEquivalentCss(
        string $fixture
    ): void {
        $fixturePath = self::FIXTURES_PATH . '/' . $fixture;
        $originalCss = file_get_contents($fixturePath);

        $settings = Settings::create()->beStrict();
        $parser = new Parser($originalCss, $settings);
        $document = $parser->parse();

        $outputFormat = OutputFormat::createCompact();
        $renderedCss = $document->render($outputFormat);

        self::assertEquivalentCss($originalCss, $renderedCss);
    }

    /**
     * @test
     *
     * @param non-empty-string $fixture
     * @dataProvider provideOwnCssFixtures
     */
    public function parseWithLenientParsingRenderWithCompactOutputFormatCreatesFunctionallyEquivalentCss(
        string $fixture
    ): void {
        $fixturePath = self::FIXTURES_PATH . '/' . $fixture;
        $originalCss = file_get_contents($fixturePath);

        $settings = Settings::create()->withLenientParsing();
        $parser = new Parser($originalCss, $settings);
        $document = $parser->parse();

        $outputFormat = OutputFormat::createCompact();
        $renderedCss = $document->render($outputFormat);

        self::assertEquivalentCss($originalCss, $renderedCss);
    }

    /**
     * @test
     *
     * @param non-empty-string $fixture
     * @dataProvider provideOwnCssFixtures
     */
    public function parseWithStrictParsingRenderWithPrettyOutputFormatCreatesFunctionallyEquivalentCss(
        string $fixture
    ): void {
        $fixturePath = self::FIXTURES_PATH . '/' . $fixture;
        $originalCss = file_get_contents($fixturePath);

        $settings = Settings::create()->beStrict();
        $parser = new Parser($originalCss, $settings);
        $document = $parser->parse();

        $outputFormat = OutputFormat::createPretty();
        $renderedCss = $document->render($outputFormat);

        self::assertEquivalentCss($originalCss, $renderedCss);
    }

    /**
     * @test
     *
     * @param non-empty-string $fixture
     * @dataProvider provideOwnCssFixtures
     */
    public function parseWithLenientParsingAndRenderWithPrettyOutputFormatCreatesFunctionallyEquivalentCss(
        string $fixture
    ): void {
        $fixturePath = self::FIXTURES_PATH . '/' . $fixture;
        $originalCss = file_get_contents($fixturePath);

        $settings = Settings::create()->withLenientParsing();
        $parser = new Parser($originalCss, $settings);
        $document = $parser->parse();

        $outputFormat = OutputFormat::createPretty();
        $renderedCss = $document->render($outputFormat);

        self::assertEquivalentCss($originalCss, $renderedCss);
    }
}
