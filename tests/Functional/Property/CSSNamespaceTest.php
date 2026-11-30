<?php

declare(strict_types=1);

namespace Sabberworm\CSS\Tests\Functional\Property;

use PHPUnit\Framework\TestCase;
use Sabberworm\CSS\Comment\Comment;
use Sabberworm\CSS\OutputFormat;
use Sabberworm\CSS\Property\CSSNamespace;
use Sabberworm\CSS\Value\CSSString;

/**
 * @covers \Sabberworm\CSS\Property\CSSNamespace
 */
final class CSSNamespaceTest extends TestCase
{
    /**
     * @var CSSNamespace
     */
    private $subject;

    protected function setUp(): void
    {
        $this->subject = new CSSNamespace(new CSSString('http://www.w3.org/2000/svg'));
    }

    /**
     * @return array<non-empty-string, array{0: list<non-empty-string>, 1: non-empty-string}>
     */
    public static function provideCommentsAndExpectedRendering(): array
    {
        return [
            'one comment' => [['Hello'], '/*Hello*/@namespace "http://www.w3.org/2000/svg";'],
            'two comments' => [['Hello', 'World'], '/*Hello*//*World*/@namespace "http://www.w3.org/2000/svg";'],
        ];
    }

    /**
     * @test
     *
     * @param list<non-empty-string> $commentTexts
     *
     * @dataProvider provideCommentsAndExpectedRendering
     */
    public function renderIncludesComments(array $commentTexts, string $expected): void
    {
        $this->subject->addComments(\array_map(static function (string $text): Comment {
            return new Comment($text);
        }, $commentTexts));

        $result = $this->subject->render(OutputFormat::createCompact()->setRenderComments(true));

        self::assertSame($expected, $result);
    }

    /**
     * @return array<non-empty-string, array{0: list<non-empty-string>, 1: non-empty-string}>
     */
    public static function provideCommentsAndExpectedPrettyRendering(): array
    {
        return [
            'one comment' => [['Hello'], "/*Hello*/\n@namespace \"http://www.w3.org/2000/svg\";"],
            'two comments' => [
                ['Hello', 'World'],
                "/*Hello*/\n\n/*World*/\n@namespace \"http://www.w3.org/2000/svg\";",
            ],
        ];
    }

    /**
     * @test
     *
     * @param list<non-empty-string> $commentTexts
     *
     * @dataProvider provideCommentsAndExpectedPrettyRendering
     */
    public function renderWithPrettyOutputFormatPutsCommentsOnSeparateLines(array $commentTexts, string $expected): void
    {
        $this->subject->addComments(\array_map(static function (string $text): Comment {
            return new Comment($text);
        }, $commentTexts));

        $result = $this->subject->render(OutputFormat::createPretty());

        self::assertSame($expected, $result);
    }
}
