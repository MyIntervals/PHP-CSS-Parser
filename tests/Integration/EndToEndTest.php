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
            'empty' => ['own/empty.css'],
        ];
    }
    /**
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public static function provideThirdPartyCssFixtures(): array
    {
        return [
            'Simple.css (un-minified)' => ['3rd-party/simple.css'],
            'Simple.css (minified)' => ['3rd-party/simple.min.css'],
        ];
    }

    /**
     * @test
     *
     * @param non-empty-string $fixture
     * @dataProvider provideOwnCssFixtures
     * @dataProvider provideThirdPartyCssFixtures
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
     * @dataProvider provideThirdPartyCssFixtures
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
     * @dataProvider provideThirdPartyCssFixtures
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
     * @dataProvider provideThirdPartyCssFixtures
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
     * @dataProvider provideThirdPartyCssFixtures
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
     * @dataProvider provideThirdPartyCssFixtures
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
