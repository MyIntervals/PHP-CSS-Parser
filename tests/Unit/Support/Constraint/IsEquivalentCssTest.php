<?php

declare(strict_types=1);

namespace Sabberworm\CSS\Tests\Unit\Support\Constraint;

use Sabberworm\CSS\Tests\Support\Constraint\IsEquivalentCss;
use Sabberworm\CSS\Tests\Support\Traits\CssDataProviders;
use Sabberworm\CSS\Tests\Support\Traits\TestStringConstraint;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Sabberworm\CSS\Tests\Support\Constraint\IsEquivalentCss
 */
final class IsEquivalentCssTest extends TestCase
{
    use CssDataProviders;
    use TestStringConstraint;

    protected function setUp(): void
    {
        $this->subject = new IsEquivalentCss('');
    }

    /**
     * @test
     *
     * @param non-empty-string $css
     * @param non-empty-string $otherCss
     *
     * @dataProvider provideEquivalentCss
     */
    public function matchesEquivalentCss(string $css, string $otherCss): void
    {
        $subject = new IsEquivalentCss($css);

        $result = $subject->evaluate($otherCss, '', true);

        self::assertTrue($result);
    }

    /**
     * @test
     *
     * @param non-empty-string $css
     * @param non-empty-string $otherCss
     *
     * @dataProvider provideNonEquivalentCss
     */
    public function notMatchesNonEquivalentCss(string $css, string $otherCss): void
    {
        $subject = new IsEquivalentCss($css);

        $result = $subject->evaluate($otherCss, '', true);

        self::assertFalse($result);
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string, 1: non-empty-string}>
     */
    public function provideNonEquivalentCss(): array
    {
        $datasets = $this->provideCssNeedleNotFoundInHaystack() + $this->provideCssNeedleFoundInLargerHaystack();

        $transposedDatasets = [];
        foreach ($datasets as $description => $dataset) {
            $transposedDatasets[$description . ' (transposed)'] = [$dataset[1], $dataset[0]];
        }

        return $datasets + $transposedDatasets;
    }
}
