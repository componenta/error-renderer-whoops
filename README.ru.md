# Componenta Error Renderer Whoops

Интеграция рендерера Whoops для `componenta/error-handler`. Пакет адаптирует `filp/whoops` к `ErrorRendererInterface`.

Используйте пакет, когда страница HTTP-ошибки в разработке должна рендериться через Whoops. Сам обработчик ошибок пакет не регистрирует.

## Установка

```bash
composer require componenta/error-renderer-whoops
```

## Основной API

```php
use Componenta\Error\Renderer\WhoopsRenderer;

$renderer = new WhoopsRenderer();
$error = (new \Componenta\Error\ErrorOccurrenceFactory())->create($exception);
$result = $renderer->render($error, $context);
$html = (string) $result;
$contentType = $result->contentType;
```

`WhoopsRenderer` поддерживает любую переданную пару исключения и контекста. Для HTTP-контекста он выбирает JSON или HTML по заголовкам запроса, для остальных контекстов использует обычный текст.

Фабрика `runFactory` должна возвращать новый незарегистрированный `RunInterface` на каждый вызов. Рендерер владеет стеком обработчиков этого экземпляра и отключает прямой вывод, отправку статуса и завершение процесса. Диагностические представления Whoops могут содержать детали исключения, пути и данные текущего запроса из окружения PHP.

Внутренние данные HTML-шаблона `PrettyPageHandler` освобождает сборщик циклических ссылок PHP.

## Граница пакета

Пакет предоставляет только `WhoopsRenderer`. Контракты отчётов об ошибках и HTTP/CLI-обработчики находятся в `componenta/error-handler`; настройку рендереров приложения и слушателей выполняет `componenta/error-handler-app`.

Метод `render()` возвращает объект `RenderedError` из ядра с полями `content`, `contentType` и преобразованием в строку. Для изоляции вывода адаптер использует `RenderBuffer` из `componenta/error-handler ^2.1`.
