<?php

declare(strict_types=1);

namespace Sabberworm\CSS\Tests\Unit\CSSList;

use PHPUnit\Framework\TestCase;
use Sabberworm\CSS\Comment\Commentable;
use Sabberworm\CSS\CSSList\AtRuleBlockList;
use Sabberworm\CSS\CSSList\CSSBlockList;
use Sabberworm\CSS\CSSList\CSSList;
use Sabberworm\CSS\CSSList\CSSListItem;
use Sabberworm\CSS\Property\AtRule;
use Sabberworm\CSS\Renderable;

/**
 * @covers \Sabberworm\CSS\CSSList\AtRuleBlockList
 * @covers \Sabberworm\CSS\CSSList\CSSBlockList
 * @covers \Sabberworm\CSS\CSSList\CSSList
 */
final class AtRuleBlockListTest extends TestCase
{
    /**
     * @test
     */
    public function implementsAtRule(): void
    {
        $subject = new AtRuleBlockList('supports');

        self::assertInstanceOf(AtRule::class, $subject);
    }

    /**
     * @test
     */
    public function implementsRenderable(): void
    {
        $subject = new AtRuleBlockList('supports');

        self::assertInstanceOf(Renderable::class, $subject);
    }

    /**
     * @test
     */
    public function implementsCommentable(): void
    {
        $subject = new AtRuleBlockList('supports');

        self::assertInstanceOf(Commentable::class, $subject);
    }

    /**
     * @test
     */
    public function implementsCSSListItem(): void
    {
        $subject = new AtRuleBlockList('supports');

        self::assertInstanceOf(CSSListItem::class, $subject);
    }

    /**
     * @test
     */
    public function isCSSBLockList(): void
    {
        $subject = new AtRuleBlockList('supports');

        self::assertInstanceOf(CSSBlockList::class, $subject);
    }

    /**
     * @test
     */
    public function isCSSList(): void
    {
        $subject = new AtRuleBlockList('supports');

        self::assertInstanceOf(CSSList::class, $subject);
    }

    /**
     * @test
     */
    public function atRuleNameReturnsTypeProvidedToConstructor(): void
    {
        $type = 'keyframes';

        $subject = new AtRuleBlockList($type);

        self::assertSame($type, $subject->atRuleName());
    }

    /**
     * @test
     */
    public function atRuleArgsByDefaultReturnsEmptyString(): void
    {
        $subject = new AtRuleBlockList('supports');

        self::assertSame('', $subject->atRuleArgs());
    }

    /**
     * @test
     */
    public function atRuleArgsReturnsArgumentsProvidedToConstructor(): void
    {
        $arguments = 'bar';

        $subject = new AtRuleBlockList('media', $arguments);

        self::assertSame($arguments, $subject->atRuleArgs());
    }

    /**
     * @test
     */
    public function getLineNumberByDefaultReturnsNull(): void
    {
        $subject = new AtRuleBlockList('media');

        self::assertNull($subject->getLineNumber());
    }

    /**
     * @test
     */
    public function getLineNumberReturnsLineNumberProvidedToConstructor(): void
    {
        $lineNumber = 42;
        $subject = new AtRuleBlockList('media', '', $lineNumber);

        self::assertSame($lineNumber, $subject->getLineNumber());
    }

    /**
     * @test
     */
    public function isRootListAlwaysReturnsFalse(): void
    {
        $subject = new AtRuleBlockList('supports');

        self::assertFalse($subject->isRootList());
    }

    /**
     * @test
     */
    public function getArrayRepresentationIncludesClassName(): void
    {
        $subject = new AtRuleBlockList('media');

        $result = $subject->getArrayRepresentation();

        self::assertSame('AtRuleBlockList', $result['class']);
    }

    /**
     * @test
     */
    public function getArrayRepresentationIncludesEmptyContents(): void
    {
        $subject = new AtRuleBlockList('media');

        $result = $subject->getArrayRepresentation();

        self::assertSame([], $result['contents']);
    }

    /**
     * @test
     */
    public function getArrayRepresentationIncludesContentsInOrder(): void
    {
        $firstType = 'supports';
        $firstItem = new AtRuleBlockList($firstType, 'display: grid');
        $secondType = 'container';
        $secondItem = new AtRuleBlockList($secondType, 'sidebar');
        $subject = new AtRuleBlockList('media');
        $subject->setContents([$firstItem, $secondItem]);

        $result = $subject->getArrayRepresentation();

        self::assertSame(
            [
                [
                    'class' => 'AtRuleBlockList',
                    'contents' => [],
                    'type' => $firstType,
                    'arguments' => 'display: grid',
                ],
                [
                    'class' => 'AtRuleBlockList',
                    'contents' => [],
                    'type' => $secondType,
                    'arguments' => 'sidebar',
                ],
            ],
            $result['contents']
        );
    }

    /**
     * @test
     */
    public function getArrayRepresentationIncludesype(): void
    {
        $type = 'supports';
        $subject = new AtRuleBlockList($type);

        $result = $subject->getArrayRepresentation();

        self::assertSame($type, $result['type']);
    }

    /**
     * @test
     */
    public function getArrayRepresentationIncludesEmptyArgumentsByDefault(): void
    {
        $subject = new AtRuleBlockList('supports');

        $result = $subject->getArrayRepresentation();

        self::assertSame('', $result['arguments']);
    }

    /**
     * @test
     */
    public function getArrayRepresentationIncludesArguments(): void
    {
        $arguments = 'display: grid';
        $subject = new AtRuleBlockList('supports', $arguments);

        $result = $subject->getArrayRepresentation();

        self::assertSame($arguments, $result['arguments']);
    }
}
