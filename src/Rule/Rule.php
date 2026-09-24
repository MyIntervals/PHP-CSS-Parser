<?php

declare(strict_types=1);

namespace Sabberworm\CSS\Rule;

use Sabberworm\CSS\Property\Declaration;

// @phpstan-ignore function.impossibleType
if (!\class_exists(Rule::class, false) && !\interface_exists(Rule::class, false)) {
    $aliasWasCreated = \class_alias(Declaration::class, Rule::class);
    \assert($aliasWasCreated);
    // The test is expected to evaluate to false,
    // but allows for the deprecation notice to be picked up by IDEs like PhpStorm.
    // @phpstan-ignore function.impossibleType
    if (!\class_exists(Rule::class, false) && !\interface_exists(Rule::class, false)) {
        /**
         * @deprecated in v9.2, will be removed in v10.0.  Use `Property\Declaration` instead, which is a direct
         *             replacement.
         */
        class Rule {}
    }
}
