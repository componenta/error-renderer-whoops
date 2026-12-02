<?php

declare(strict_types=1);

namespace Componenta\Error\Renderer;

use Closure;
use Componenta\Error\Context\HttpErrorContextInterface;
use Componenta\Error\ErrorContextInterface;
use Componenta\Error\ErrorOccurrence;
use Componenta\Error\Http\ErrorContentNegotiator;
use Throwable;
use Whoops\Handler\HandlerInterface;
use Whoops\Handler\JsonResponseHandler;
use Whoops\Handler\PlainTextHandler;
use Whoops\Handler\PrettyPageHandler;
use Whoops\Run;
use Whoops\RunInterface;

/** Development renderer; creates a request-local Whoops runner. */
final readonly class WhoopsRenderer implements ErrorRendererInterface
{
    /** @param (Closure(): RunInterface)|null $runFactory Creates an unregistered runner owned by one render. */
    public function __construct(private ?Closure $runFactory = null)
    {
    }

    public function render(ErrorOccurrence $error, ErrorContextInterface $context): RenderedError
    {
        $exception = $error->exception;
        if (!$context instanceof HttpErrorContextInterface) {
            return new RenderedError(
                $this->renderWith($exception, new PlainTextHandler()),
                'text/plain; charset=utf-8',
            );
        }

        $json = ErrorContentNegotiator::prefersJson($context->request->getHeaderLine('Accept'));

        $handler = $json ? new JsonResponseHandler() : new PrettyPageHandler();
        if ($handler instanceof PrettyPageHandler) {
            $handler->handleUnconditionally(true);
        }

        return new RenderedError(
            $this->renderWith($exception, $handler),
            $json ? 'application/json; charset=utf-8' : 'text/html; charset=utf-8',
        );
    }

    public function supports(ErrorOccurrence $error, ErrorContextInterface $context): bool
    {
        return true;
    }

    private function renderWith(Throwable $exception, HandlerInterface $handler): string
    {
        $run = $this->runFactory === null ? new Run() : ($this->runFactory)();
        $run->allowQuit(false);
        $run->writeToOutput(false);
        $run->sendHttpCode(false);
        $run->clearHandlers();
        $run->pushHandler($handler);

        try {
            return $run->handleException($exception);
        } finally {
            $run->popHandler();
        }
    }
}
