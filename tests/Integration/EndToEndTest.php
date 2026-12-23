<?php

declare(strict_types=1);

namespace Sabberworm\CSS\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Sabberworm\CSS\OutputFormat;
use Sabberworm\CSS\Parser;
use Sabberworm\CSS\Settings;
use Sabberworm\CSS\Tests\Support\Traits\AssertCss;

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
    public static function cssFixturesDataProvider(): array
    {
        return [
            'empty' => ['empty.css'],
        ];
    }

    /**
     * @test
     *
     * @param non-empty-string $fixture
     * @dataProvider cssFixturesDataProvider
     */
    public function parseAndRenderWithStrictRenderingAndDefaultOutputFormatCreatesFunctionallyEquivalentCss(
        string $fixture
    ): void {
        $fixturePath = self::FIXTURES_PATH . '/' . $fixture;
        $originalCss = file_get_contents($fixturePath);

        $settings = Settings::create()->beStrict();
        $parser = new Parser($originalCss, $settings);
        $parser->parse();
        $document = $parser->parse();

        $outputFormat = OutputFormat::create();
        $renderedCss = $document->render($outputFormat);

        self::assertEquivalentCss($originalCss, $renderedCss);
    }

    /**
     * @test
     *
     * @param non-empty-string $fixture
     * @dataProvider cssFixturesDataProvider
     */
    public function parseAndRenderWithLenientRenderingAndDefaultOutputFormatCreatesFunctionallyEquivalentCss(
        string $fixture
    ): void {
        $fixturePath = self::FIXTURES_PATH . '/' . $fixture;
        $originalCss = file_get_contents($fixturePath);

        $settings = Settings::create()->withLenientParsing();
        $parser = new Parser($originalCss, $settings);
        $parser->parse();
        $document = $parser->parse();

        $outputFormat = OutputFormat::create();
        $renderedCss = $document->render($outputFormat);

        self::assertEquivalentCss($originalCss, $renderedCss);
    }

    /**
     * @test
     *
     * @param non-empty-string $fixture
     * @dataProvider cssFixturesDataProvider
     */
    public function parseAndRenderWithStrictRenderingAndCompactOutputFormatCreatesFunctionallyEquivalentCss(
        string $fixture
    ): void {
        $fixturePath = self::FIXTURES_PATH . '/' . $fixture;
        $originalCss = file_get_contents($fixturePath);

        $settings = Settings::create()->beStrict();
        $parser = new Parser($originalCss, $settings);
        $parser->parse();
        $document = $parser->parse();

        $outputFormat = OutputFormat::createCompact();
        $renderedCss = $document->render($outputFormat);

        self::assertEquivalentCss($originalCss, $renderedCss);
    }

    /**
     * @test
     *
     * @param non-empty-string $fixture
     * @dataProvider cssFixturesDataProvider
     */
    public function parseAndRenderWithLenientRenderingAndCompactOutputFormatCreatesFunctionallyEquivalentCss(
        string $fixture
    ): void {
        $fixturePath = self::FIXTURES_PATH . '/' . $fixture;
        $originalCss = file_get_contents($fixturePath);

        $settings = Settings::create()->withLenientParsing();
        $parser = new Parser($originalCss, $settings);
        $parser->parse();
        $document = $parser->parse();

        $outputFormat = OutputFormat::createCompact();
        $renderedCss = $document->render($outputFormat);

        self::assertEquivalentCss($originalCss, $renderedCss);
    }

    /**
     * @test
     *
     * @param non-empty-string $fixture
     * @dataProvider cssFixturesDataProvider
     */
    public function parseAndRenderWithStrictRenderingAndPrettyOutputFormatCreatesFunctionallyEquivalentCss(
        string $fixture
    ): void {
        $fixturePath = self::FIXTURES_PATH . '/' . $fixture;
        $originalCss = file_get_contents($fixturePath);

        $settings = Settings::create()->beStrict();
        $parser = new Parser($originalCss, $settings);
        $parser->parse();
        $document = $parser->parse();

        $outputFormat = OutputFormat::createPretty();
        $renderedCss = $document->render($outputFormat);

        self::assertEquivalentCss($originalCss, $renderedCss);
    }

    /**
     * @test
     *
     * @param non-empty-string $fixture
     * @dataProvider cssFixturesDataProvider
     */
    public function parseAndRenderWithLenientRenderingAndPrettyOutputFormatCreatesFunctionallyEquivalentCss(
        string $fixture
    ): void {
        $fixturePath = self::FIXTURES_PATH . '/' . $fixture;
        $originalCss = file_get_contents($fixturePath);

        $settings = Settings::create()->withLenientParsing();
        $parser = new Parser($originalCss, $settings);
        $parser->parse();
        $document = $parser->parse();

        $outputFormat = OutputFormat::createPretty();
        $renderedCss = $document->render($outputFormat);

        self::assertEquivalentCss($originalCss, $renderedCss);
    }
}
