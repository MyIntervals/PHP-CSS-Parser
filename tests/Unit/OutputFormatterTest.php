<?php

declare(strict_types=1);

namespace Sabberworm\CSS\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Sabberworm\CSS\OutputFormat;
use Sabberworm\CSS\OutputFormatter;
use Sabberworm\CSS\Parsing\OutputException;

/**
 * @covers \Sabberworm\CSS\OutputFormatter
 */
final class OutputFormatterTest extends TestCase
{
    /**
     * @test
     */
    public function spaceThrowsInvalidArgumentExceptionWithUnknownSpaceType(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown space type: Unknown');
        $this->expectExceptionCode(1740049248);

        (new OutputFormatter(new OutputFormat()))->space('Unknown');
    }

    /**
     * @test
     */
    public function safelyReturnsNullForOutputExceptionWhenExceptionsAreIgnored(): void
    {
        $subject = new OutputFormatter(OutputFormat::create()->setIgnoreExceptions(true));

        $result = $subject->safely(static function (): string {
            throw new OutputException('foo');
        });

        self::assertNull($result);
    }
}
