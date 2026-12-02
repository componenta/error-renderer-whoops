<?php

declare(strict_types=1);

namespace Componenta\Error\Renderer\Whoops\Tests\Renderer;

use Componenta\Error\ErrorOccurrence;
use Componenta\Error\Context\CliContext;
use Componenta\Error\Renderer\WhoopsRenderer;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use WeakReference;
use Whoops\Run;
use Whoops\RunInterface;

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

    public function testRenderReleasesItsHandlerAndException(): void
    {
        $runner = new Run();
        $renderer = new WhoopsRenderer(runFactory: static fn (): Run => $runner);
        $exception = new RuntimeException('Request-local fixture');
        $reference = WeakReference::create($exception);
        $context = CliContext::fromArgv();
        self::assertTrue($renderer->supports(new ErrorOccurrence($exception, 'ERR-local'), $context));

        $level = ob_get_level();
        ob_start();
        try {
            echo 'caller output';
            $renderer->render(new ErrorOccurrence($exception, 'ERR-local'), $context);
            self::assertSame($level + 1, ob_get_level());
            self::assertTrue(ob_get_contents() === 'caller output');
        } finally {
            ob_end_clean();
        }
        unset($exception);

        self::assertTrue($reference->get() === null);
        self::assertCount(0, $runner->getHandlers());
        self::assertFalse($runner->allowQuit());
        self::assertFalse($runner->sendHttpCode());
        self::assertFalse($runner->writeToOutput());
    }

    public function testRenderFailureRemovesItsHandler(): void
    {
        $exception = new RuntimeException('Ordinary runner failure');
        $runner = $this->createMock(RunInterface::class);
        $runner->method('handleException')->willThrowException($exception);
        $runner->expects(self::once())->method('popHandler');
        $renderer = new WhoopsRenderer(runFactory: static fn (): RunInterface => $runner);
        $this->expectExceptionObject($exception);

        $renderer->render(new ErrorOccurrence($exception, 'ERR-runner'), CliContext::fromArgv());
    }
}
