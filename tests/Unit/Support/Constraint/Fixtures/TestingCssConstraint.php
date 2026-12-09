<?php

declare(strict_types=1);

namespace Sabberworm\CSS\Tests\Unit\Support\Constraint\Fixtures;

use Sabberworm\CSS\Tests\Support\Constraint\CssConstraint;

/**
 * Extends the `CssConstraint` class to provide indirect access to protected method(s) for testing.
 */
abstract class TestingCssConstraint extends CssConstraint
{
    /**
     * Chains on to {@see getCssRegularExpressionMatcher} for testing the protected method.
     */
    public static function getCssRegularExpressionMatcherForTesting(string $css): string
    {
        return self::getCssRegularExpressionMatcher($css);
    }
}
