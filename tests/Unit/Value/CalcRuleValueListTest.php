<?php

declare(strict_types=1);

namespace Sabberworm\CSS\Tests\Unit\Value;

use PHPUnit\Framework\TestCase;
use Sabberworm\CSS\Value\CalcRuleValueList;
use Sabberworm\CSS\Value\RuleValueList;
use Sabberworm\CSS\Value\Size;

/**
 * @covers \Sabberworm\CSS\Value\CalcRuleValueList
 * @covers \Sabberworm\CSS\Value\RuleValueList
 * @covers \Sabberworm\CSS\Value\Value
 * @covers \Sabberworm\CSS\Value\ValueList
 */
final class CalcRuleValueListTest extends TestCase
{
    /**
     * @test
     */
    public function isRuleValueList(): void
    {
        $subject = new CalcRuleValueList();

        self::assertInstanceOf(RuleValueList::class, $subject);
    }

    /**
     * @test
     */
    public function getLineNumberByDefaultReturnsNull(): void
    {
        $subject = new CalcRuleValueList();

        self::assertNull($subject->getLineNumber());
    }

    /**
     * @test
     */
    public function getLineNumberReturnsLineNumberProvidedToConstructor(): void
    {
        $lineNumber = 42;
        $subject = new CalcRuleValueList($lineNumber);

        self::assertSame($lineNumber, $subject->getLineNumber());
    }

    /**
     * @test
     */
    public function separatorAlwaysIsComma(): void
    {
        $subject = new CalcRuleValueList();

        self::assertSame(',', $subject->getListSeparator());
    }

    /**
     * @test
     */
    public function getArrayRepresentationIncludesClassName(): void
    {
        $subject = new CalcRuleValueList();

        $result = $subject->getArrayRepresentation();

        self::assertSame('CalcRuleValueList', $result['class']);
    }

    /**
     * @test
     */
    public function getArrayRepresentationIncludesOnlyClassAndComponents(): void
    {
        $subject = new CalcRuleValueList();

        $result = $subject->getArrayRepresentation();

        self::assertSame(['class', 'components'], \array_keys($result));
    }

    /**
     * @test
     */
    public function getArrayRepresentationHasFirstOperandAtFirstComponentIndex(): void
    {
        $subject = new CalcRuleValueList();
        $subject->addListComponent(new Size(50, '%'));
        $subject->addListComponent('-');
        $subject->addListComponent(new Size(1, 'px'));

        $result = $subject->getArrayRepresentation();

        self::assertEquals(50, $result['components'][0]['number'] ?? null);
        self::assertSame('%', $result['components'][0]['unit'] ?? null);
    }

    /**
     * @test
     */
    public function getArrayRepresentationHasOperatorAtSecondComponentIndex(): void
    {
        $subject = new CalcRuleValueList();
        $subject->addListComponent(new Size(50, '%'));
        $subject->addListComponent('-');
        $subject->addListComponent(new Size(1, 'px'));

        $result = $subject->getArrayRepresentation();

        self::assertSame('-', $result['components'][1]['value'] ?? null);
    }

    /**
     * @test
     */
    public function getArrayRepresentationHasSecondOperandAtThirdComponentIndex(): void
    {
        $subject = new CalcRuleValueList();
        $subject->addListComponent(new Size(50, '%'));
        $subject->addListComponent('-');
        $subject->addListComponent(new Size(1, 'px'));

        $result = $subject->getArrayRepresentation();

        self::assertEquals(1, $result['components'][2]['number'] ?? null);
        self::assertSame('px', $result['components'][2]['unit'] ?? null);
    }
}
