<?php

declare(strict_types=1);

namespace Sabberworm\CSS\Tests\Unit\CSSList;

use PHPUnit\Framework\TestCase;
use Sabberworm\CSS\Comment\Commentable;
use Sabberworm\CSS\CSSList\CSSList;
use Sabberworm\CSS\CSSList\CSSListItem;
use Sabberworm\CSS\CSSList\KeyFrame;
use Sabberworm\CSS\Property\AtRule;
use Sabberworm\CSS\Renderable;
use Sabberworm\CSS\RuleSet\AtRuleSet;

/**
 * @covers \Sabberworm\CSS\CSSList\CSSList
 * @covers \Sabberworm\CSS\CSSList\KeyFrame
 */
final class KeyFrameTest extends TestCase
{
    /**
     * @test
     */
    public function implementsAtRule(): void
    {
        $subject = new KeyFrame();

        self::assertInstanceOf(AtRule::class, $subject);
    }

    /**
     * @test
     */
    public function implementsRenderable(): void
    {
        $subject = new KeyFrame();

        self::assertInstanceOf(Renderable::class, $subject);
    }

    /**
     * @test
     */
    public function implementsCommentable(): void
    {
        $subject = new KeyFrame();

        self::assertInstanceOf(Commentable::class, $subject);
    }

    /**
     * @test
     */
    public function implementsCSSListItem(): void
    {
        $subject = new KeyFrame();

        self::assertInstanceOf(CSSListItem::class, $subject);
    }

    /**
     * @test
     */
    public function isCSSList(): void
    {
        $subject = new KeyFrame();

        self::assertInstanceOf(CSSList::class, $subject);
    }

    /**
     * @test
     */
    public function getLineNumberByDefaultReturnsNull(): void
    {
        $subject = new KeyFrame();

        self::assertNull($subject->getLineNumber());
    }

    /**
     * @test
     */
    public function getLineNumberReturnsLineNumberProvidedToConstructor(): void
    {
        $lineNumber = 42;
        $subject = new KeyFrame($lineNumber);

        self::assertSame($lineNumber, $subject->getLineNumber());
    }

    /**
     * @test
     */
    public function getAnimationNameByDefaultReturnsNone(): void
    {
        $subject = new KeyFrame();

        self::assertSame('none', $subject->getAnimationName());
    }

    /**
     * @test
     */
    public function getVendorKeyFrameByDefaultReturnsKeyframes(): void
    {
        $subject = new KeyFrame();

        self::assertSame('keyframes', $subject->getVendorKeyFrame());
    }

    /**
     * @test
     */
    public function getArrayRepresentationIncludesClassName(): void
    {
        $subject = new KeyFrame();

        $result = $subject->getArrayRepresentation();

        self::assertSame('KeyFrame', $result['class']);
    }

    /**
     * @test
     */
    public function getArrayRepresentationIncludesContentsInOrder(): void
    {
        $atSetType1 = 'supports';
        $atSetType2 = 'font-face';
        $subject = new KeyFrame();
        $subject->setContents([new AtRuleSet($atSetType1), new AtRuleSet($atSetType2),]);

        $result = $subject->getArrayRepresentation();

        self::assertSame(
            [
                [
                    'class' => 'AtRuleSet',
                    'declarations' => [],
                    'atRuleName' => $atSetType1,
                    'arguments' => '',
                ],
                [
                    'class' => 'AtRuleSet',
                    'declarations' => [],
                    'atRuleName' => $atSetType2,
                    'arguments' => '',
                ],
            ],
            $result['contents']
        );
    }

    /**
     * @test
     */
    public function getArrayRepresentationIncludesVendorKeyFrame(): void
    {
        $vendorKeyFrame = '-webkit-keyframes';
        $subject = new KeyFrame();
        $subject->setVendorKeyFrame($vendorKeyFrame);

        $result = $subject->getArrayRepresentation();

        self::assertSame($vendorKeyFrame, $result['vendorKeyFrame']);
    }

    /**
     * @test
     */
    public function getArrayRepresentationIncludesAnimationName(): void
    {
        $animationName = 'spin';
        $subject = new KeyFrame();
        $subject->setAnimationName($animationName);

        $result = $subject->getArrayRepresentation();

        self::assertSame($animationName, $result['animationName']);
    }

    /**
     * @test
     */
    public function setAnimationNameSetsAnimationName(): void
    {
        $subject = new KeyFrame();

        $animationName = 'spin';

        $subject->setAnimationName($animationName);

        self::assertSame($animationName, $subject->getAnimationName());
    }

    /**
     * @test
     */
    public function setVendorKeyFrameSetsVendorKeyFrame(): void
    {
        $subject = new KeyFrame();

        $vendorKeyFrame = '-webkit-keyframes';

        $subject->setVendorKeyFrame($vendorKeyFrame);

        self::assertSame($vendorKeyFrame, $subject->getVendorKeyFrame());
    }

    /**
     * @test
     */
    public function isNotRootList(): void
    {
        self::assertFalse((new KeyFrame())->isRootList());
    }

    /**
     * @test
     */
    public function atRuleNameReturnsVendorKeyFrame(): void
    {
        $subject = new KeyFrame();
        $vendorKeyFrame = '-webkit-keyframes';
        $subject->setVendorKeyFrame($vendorKeyFrame);

        self::assertSame($vendorKeyFrame, $subject->atRuleName());
    }

    /**
     * @test
     */
    public function atRuleArgsReturnsAnimationName(): void
    {
        $subject = new KeyFrame();
        $animationName = 'spin';
        $subject->setAnimationName($animationName);

        self::assertSame($animationName, $subject->atRuleArgs());
    }
}
