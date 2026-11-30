<?php

namespace AiEditor\Controllers;

use AiEditor\Exceptions\ApiException;
use AiEditor\Services\Access;
use Throwable;

/**
 * Базовый контроллер: проверка доступа, разбор JSON, единый формат ответов.
 */
abstract class Controller extends \Zoomx\Controllers\Controller
{
    /** @var array|null */
    private $body = null;

    /**
     * Выполняет действие с проверкой доступа и обработкой ошибок.
     */
    protected function handle(callable $action)
    {
        zoomx()->autoloadResource(false);

        try {
            Access::check($this->modx);
            $result = $action();

            $data = is_array($result) && array_key_exists('data', $result)
                ? $result
                : ['data' => $result];

            return $this->json(['ok' => true] + $data);
        } catch (ApiException $exception) {
            return $this->json([
                'ok' => false,
                'error' => array_filter([
                    'code' => $exception->errorCode(),
                    'message' => $exception->getMessage(),
                    'details' => $exception->details() ?: null,
                ], static function ($value) {
                    return $value !== null;
                }),
            ], $exception->status());
        } catch (Throwable $exception) {
            $this->modx->log(
                \modX::LOG_LEVEL_ERROR,
                '[ai-editor] ' . $exception->getMessage() . ' in ' . $exception->getFile() . ':' . $exception->getLine()
            );

            return $this->json([
                'ok' => false,
                'error' => [
                    'code' => 'INTERNAL_ERROR',
                    'message' => 'Внутренняя ошибка, подробности в журнале ошибок MODX',
                ],
            ], 500);
        }
    }

    /**
     * Тело запроса JSON.
     */
    protected function body(): array
    {
        if ($this->body !== null) {
            return $this->body;
        }

        $raw = (string) file_get_contents('php://input');

        if (trim($raw) === '') {
            return $this->body = [];
        }

        $data = json_decode($raw, true);

        if (!is_array($data)) {
            throw ApiException::validation('Тело запроса должно быть JSON-объектом');
        }

        return $this->body = $data;
    }

    protected function query(string $key, $default = null)
    {
        return $_GET[$key] ?? $default;
    }

    private function json(array $data, int $status = 200)
    {
        $headers = [];

        if (!empty($_SERVER['HTTP_X_REQUEST_ID'])) {
            $headers['X-Request-Id'] = substr(preg_replace('/[^A-Za-z0-9._-]/', '', (string) $_SERVER['HTTP_X_REQUEST_ID']), 0, 64);
        }

        return jsonx($data, $headers, $status);
    }
}
