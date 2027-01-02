<?php

declare(strict_types=1);

namespace Sabberworm\CSS\Tests\Unit\Value;

use PHPUnit\Framework\TestCase;
use Sabberworm\CSS\Value\CalcFunction;
use Sabberworm\CSS\Value\CalcRuleValueList;
use Sabberworm\CSS\Value\RuleValueList;
use Sabberworm\CSS\Value\Size;

/**
 * @covers \Sabberworm\CSS\Value\CalcFunction
 */
final class CalcFunctionTest extends TestCase
{
    /**
     * Currently `parse()` wraps `CalcRuleValueList` in a `RuleValueList` with one element.
     * This assembles a realistic `CalcFunction` mimicking that arrangement, but without using the parser.
     */
    private static function createAuthenticCalcFunction(): CalcFunction
    {
        $calcRuleValueList = new CalcRuleValueList();
        $calcRuleValueList->addListComponent(new Size(50, '%'));
        $calcRuleValueList->addListComponent('-');
        $calcRuleValueList->addListComponent(new Size(1, 'px'));

        $wrapper = new RuleValueList();
        $wrapper->addListComponent($calcRuleValueList);

        return new CalcFunction('calc', $wrapper);
    }

    /**
     * @test
     */
    public function getArrayRepresentationIncludesClassName(): void
    {
        $subject = self::createAuthenticCalcFunction();

        $result = $subject->getArrayRepresentation();

        self::assertSame('CalcFunction', $result['class']);
    }

    /**
     * @test
     */
    public function getArrayRepresentationIncludesFunctionName(): void
    {
        $subject = self::createAuthenticCalcFunction();

        $result = $subject->getArrayRepresentation();

        self::assertSame('calc', $result['name']);
    }


    /**
     * @test
     */
    public function getArrayRepresentationIncludesOnlyClassAndFunctionNameAndComponents(): void
    {
        $subject = self::createAuthenticCalcFunction();

        $result = $subject->getArrayRepresentation();

        self::assertSame(['class', 'name', 'components'], \array_keys($result));
    }

    /**
     * @test
     */
    public function getArrayRepresentationHasFirstOperandAtFirstComponentIndex(): void
    {
        $subject = self::createAuthenticCalcFunction();

        $result = $subject->getArrayRepresentation();

        self::assertEquals(50, $result['components'][0]['number'] ?? null);
        self::assertSame('%', $result['components'][0]['unit'] ?? null);
    }

    /**
     * @test
     */
    public function getArrayRepresentationHasOperatorAtSecondComponentIndex(): void
    {
        $subject = self::createAuthenticCalcFunction();

        $result = $subject->getArrayRepresentation();

        self::assertSame('-', $result['components'][1]['value'] ?? null);
    }

    /**
     * @test
     */
    public function getArrayRepresentationHasSecondOperandAtThirdComponentIndex(): void
    {
        $subject = self::createAuthenticCalcFunction();

        $result = $subject->getArrayRepresentation();

        self::assertEquals(1, $result['components'][2]['number'] ?? null);
        self::assertSame('px', $result['components'][2]['unit'] ?? null);
    }

    /**
     * Note that this is testing a construction that will produce invalid CSS,
     * in this case `calc(50% - 1px, -1%)` (regardless of the negative percentage), upon rendering.
     *
     * @test
     */
    public function getArrayRepresentationKeepsWrapperIfComponentAddedToWrapper(): void
    {
        $subject = self::createAuthenticCalcFunction();
        $subject->addListComponent(new Size(-1, '%'));

        $result = $subject->getArrayRepresentation();

        $components = $result['components'] ?? null;
        self::assertIsArray($components);
        self::assertCount(2, $components);
        self::assertSame('CalcRuleValueList', $result['components'][0]['class'] ?? null);
        self::assertCount(3, $result['components'][0]['components'] ?? null);
    }
}
