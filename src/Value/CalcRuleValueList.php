<?php

declare(strict_types=1);

namespace Sabberworm\CSS\Value;

use Sabberworm\CSS\OutputFormat;

class CalcRuleValueList extends RuleValueList
{
    /**
     * @param int<1, max>|null $lineNumber
     */
    public function __construct(?int $lineNumber = null)
    {
        parent::__construct(',', $lineNumber);
    }

    public function render(OutputFormat $outputFormat): string
    {
        return $outputFormat->getFormatter()->implode(' ', $this->components);
    }

    /**
     * @return array<string, bool|int|float|string|array<mixed>|null>
     *
     * @internal
     */
    public function getArrayRepresentation(): array
    {
        // `CalcRuleValueList` has no additional properties beyond `RuleValueList`.
        // The only difference is the class name, which is taken care of by the parent implementation.
        // However, the `$separator` property of `RuleValueList` is not applicable, so is removed.
        $representation = parent::getArrayRepresentation();
        unset($representation['separator']);

        return $representation;
    }
}
