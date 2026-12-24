<?php

declare(strict_types=1);

namespace Componenta\Error\Renderer\Whoops\Tests\Renderer;

use Componenta\Error\ErrorOccurrence;
use Componenta\Error\Context\CliContext;
use Componenta\Error\Context\HttpContext;
use Componenta\Error\Renderer\WhoopsRenderer;
use Nyholm\Psr7\ServerRequest;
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

    public function testBufferedDiagnosticsCannotCorruptTheRunnersJsonResult(): void
    {
        $runner = $this->createStub(RunInterface::class);
        $runner->method('handleException')->willReturnCallback(static function (): string {
            echo 'diagnostic noise';
            return '{"error":"failed"}';
        });
        $runner->method('popHandler')->willReturnCallback(static function (): null {
            echo 'cleanup noise';
            return null;
        });
        $renderer = new WhoopsRenderer(runFactory: static function () use ($runner): RunInterface {
            echo 'factory noise';
            return $runner;
        });
        $context = new HttpContext(new ServerRequest('GET', '/', ['Accept' => 'application/json']));
        ob_start();
        try {
            $result = $renderer->render(new ErrorOccurrence(new RuntimeException(), 'ERR-json'), $context);

            self::assertSame('', ob_get_contents());
            self::assertSame('{"error":"failed"}', $result->content);
        } finally {
            ob_end_clean();
        }
    }

    public function testRunnerFailureRestoresTheCallerBufferAndPreservesTheFailure(): void
    {
        $failure = new RuntimeException('Runner failed');
        $runner = $this->createMock(RunInterface::class);
        $runner->method('handleException')->willReturnCallback(static function () use ($failure): never {
            ob_start();
            echo 'partial page';
            throw $failure;
        });
        $runner->expects(self::once())->method('popHandler')->willThrowException(new RuntimeException('Cleanup failed'));
        $renderer = new WhoopsRenderer(runFactory: static fn (): RunInterface => $runner);
        $level = ob_get_level();
        ob_start();
        try {
            echo 'caller';
            try {
                $renderer->render(new ErrorOccurrence(new RuntimeException(), 'ERR-runner'), CliContext::fromArgv());
                self::fail('The runner failure must propagate.');
            } catch (RuntimeException $caught) {
                self::assertSame($failure, $caught);
            }
            self::assertSame($level + 1, ob_get_level());
            self::assertSame('caller', ob_get_contents());
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    public function testCleanupFailurePropagatesAfterSuccessfulRendering(): void
    {
        $failure = new RuntimeException('Cleanup failed');
        $runner = $this->createStub(RunInterface::class);
        $runner->method('handleException')->willReturn('rendered');
        $runner->method('popHandler')->willThrowException($failure);
        $renderer = new WhoopsRenderer(runFactory: static fn (): RunInterface => $runner);
        $this->expectExceptionObject($failure);

        $renderer->render(new ErrorOccurrence(new RuntimeException(), 'ERR-cleanup'), CliContext::fromArgv());
    }
}
