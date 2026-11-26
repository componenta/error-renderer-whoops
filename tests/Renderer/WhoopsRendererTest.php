<?php

declare(strict_types=1);

namespace Componenta\Error\Renderer\Whoops\Tests\Renderer;

use Componenta\Error\ErrorOccurrence;
use Componenta\Error\Context\CliContext;
use Componenta\Error\Renderer\WhoopsRenderer;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[TestDox('WhoopsRenderer')]
final class WhoopsRendererTest extends TestCase
{
    public function testRenderReturnsExceptionOutput(): void
    {
        $renderer = new WhoopsRenderer();
        $exception = new RuntimeException('Whoops renderer test');

        $output = $renderer->render(new ErrorOccurrence($exception, 'ERR-test'), CliContext::fromArgv());
        self::assertSame('text/plain; charset=utf-8', $output->contentType);
        self::assertSame($output->content, (string) $output);

        self::assertStringContainsString('Whoops renderer test', $output->content);
    }
}
