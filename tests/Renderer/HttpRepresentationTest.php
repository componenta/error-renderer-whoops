<?php

declare(strict_types=1);

namespace Componenta\Error\Renderer\Whoops\Tests\Renderer;

use Componenta\Error\ErrorOccurrence;
use Componenta\Error\Context\HttpContext;
use Componenta\Error\Renderer\WhoopsRenderer;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class HttpRepresentationTest extends TestCase
{
    public function testRepresentationFollowsNegotiatedFormatOnSuccessiveCalls(): void
    {
        $renderer = new WhoopsRenderer();
        $error = new RuntimeException('failure');
        $json = $renderer->render(new ErrorOccurrence($error, 'ERR-test'), new HttpContext(new ServerRequest('GET', '/', ['Accept' => 'application/json'])));
        $html = $renderer->render(new ErrorOccurrence($error, 'ERR-test'), new HttpContext(new ServerRequest('GET', '/', ['Accept' => 'application/json;q=0, text/html'])));
        self::assertSame('application/json; charset=utf-8', $json->contentType);
        self::assertIsArray(json_decode($json->content, true, flags: JSON_THROW_ON_ERROR));
        self::assertSame('text/html; charset=utf-8', $html->contentType);
        self::assertStringContainsString('<html', strtolower($html->content));
        self::assertSame($json->content, (string) $json);
        self::assertSame($html->content, (string) $html);
    }
}
