# Componenta Error Renderer Whoops

Whoops renderer integration for `componenta/error-handler`. It adapts `filp/whoops` to `ErrorRendererInterface`.

Use this package when a development HTTP error page should be rendered by Whoops. It does not register an error handler by itself.

## Installation

```bash
composer require componenta/error-renderer-whoops
```

## Main API

```php
use Componenta\Error\Renderer\WhoopsRenderer;

$renderer = new WhoopsRenderer();
$error = (new \Componenta\Error\ErrorOccurrenceFactory())->create($exception);
$result = $renderer->render($error, $context);
$html = (string) $result;
$contentType = $result->contentType;
```

`WhoopsRenderer` always supports the passed exception/context pair. For HTTP contexts it chooses JSON or HTML output from request headers; for other contexts it falls back to plain text.

When supplying a `runFactory`, return a fresh unregistered `RunInterface` for each render. The renderer owns its handler stack for that call and disables output, status emission, and exit. Whoops diagnostic representations may include exception details, paths, and ambient PHP request data.

HTML from `PrettyPageHandler` uses PHP cycle collection to release its internal template data after rendering.

## Boundary

The package only provides `WhoopsRenderer`. Reporting contracts and HTTP/CLI handlers are provided by `componenta/error-handler`; application renderer/listener wiring is provided by `componenta/error-handler-app`.

`render()` returns the core `RenderedError` value, with `content`, `contentType`, and explicit string conversion. The adapter uses `RenderBuffer` from `componenta/error-handler ^2.1` to isolate output during rendering.
