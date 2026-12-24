<?php

declare(strict_types=1);

namespace Sabberworm\CSS\Tests\Unit\CSSList;

use PHPUnit\Framework\TestCase;
use Sabberworm\CSS\Comment\Commentable;
use Sabberworm\CSS\CSSList\CSSBlockList;
use Sabberworm\CSS\CSSList\CSSList;
use Sabberworm\CSS\CSSList\Document;
use Sabberworm\CSS\Property\Charset;
use Sabberworm\CSS\Renderable;
use Sabberworm\CSS\RuleSet\AtRuleSet;
use Sabberworm\CSS\Value\CSSString;

/**
 * @covers \Sabberworm\CSS\CSSList\CSSBlockList
 * @covers \Sabberworm\CSS\CSSList\CSSList
 * @covers \Sabberworm\CSS\CSSList\Document
 */
final class DocumentTest extends TestCase
{
    /**
     * @test
     */
    public function implementsRenderable(): void
    {
        self::assertInstanceOf(Renderable::class, new Document());
    }

    /**
     * @test
     */
    public function implementsCommentable(): void
    {
        self::assertInstanceOf(Commentable::class, new Document());
    }

    /**
     * @test
     */
    public function isCSSBlockList(): void
    {
        $subject = new Document();

        self::assertInstanceOf(CSSBlockList::class, $subject);
    }

    /**
     * @test
     */
    public function isCSSList(): void
    {
        $subject = new Document();

        self::assertInstanceOf(CSSList::class, $subject);
    }

    /**
     * @test
     */
    public function isRootListAlwaysReturnsTrue(): void
    {
        $subject = new Document();

        self::assertTrue($subject->isRootList());
    }

    /**
     * @test
     */
    public function getArrayRepresentationIncludesClassName(): void
    {
        $subject = new Document();

        $result = $subject->getArrayRepresentation();

        self::assertSame('Document', $result['class']);
    }

    /**
     * @test
     */
    public function getArrayRepresentationInitiallyReturnsEmptyContents(): void
    {
        $subject = new Document();

        $result = $subject->getArrayRepresentation();

        self::assertSame([], $result['contents']);
    }

    /**
     * @test
     */
    public function getArrayRepresentationIncludesRepresentationsOfContentsInOrder(): void
    {
        $charset = 'UTF-8';
        $atRuleName = 'font-face';
        $subject = new Document();
        $subject->setContents([
            new Charset(new CSSString($charset)),
            new AtRuleSet($atRuleName),
        ]);

        $result = $subject->getArrayRepresentation();

        self::assertSame(
            [
                [
                    'class' => 'Charset',
                    'charset' => [
                        'class' => 'CSSString',
                        'contents' => $charset,
                    ],
                ],
                [
                    'class' => 'AtRuleSet',
                    'declarations' => [],
                    'atRuleName' => $atRuleName,
                    'arguments' => '',
                ],
            ],
            $result['contents']
        );
    }
}
