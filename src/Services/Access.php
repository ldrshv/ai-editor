<?php

namespace AiEditor\Services;

use AiEditor\Exceptions\ApiException;

/**
 * Доступ к API: ключ, IP и работа на закрытом сайте (site_status = Нет).
 */
class Access
{
    private const PREFIX = 'api/ai-editor';

    /** @var bool Сайт закрыт, но открыт для этого запроса к API */
    private static $offlineBypassed = false;

    /**
     * Проверяет ключ и IP. Бросает ApiException, если доступа нет.
     */
    public static function check(\modX $modx): void
    {
        $expected = trim((string) $modx->getOption('ai_editor.api_key', null, ''));

        if ($expected === '') {
            throw new ApiException('UNAUTHORIZED', 'Ключ ai_editor.api_key не настроен', 401);
        }

        $token = self::bearerToken();

        if ($token === null || !hash_equals($expected, $token)) {
            throw new ApiException('UNAUTHORIZED', 'Неверный ключ доступа', 401);
        }

        $allowed = array_filter(array_map(
            'trim',
            explode(',', (string) $modx->getOption('ai_editor.allowed_ips', null, ''))
        ));

        if ($allowed !== [] && !in_array((string) ($_SERVER['REMOTE_ADDR'] ?? ''), $allowed, true)) {
            throw new ApiException('FORBIDDEN_IP', 'Доступ с этого IP запрещён', 403);
        }
    }

    /**
     * Открывает закрытый сайт на время запроса к API с верным ключом и разрешённым IP.
     * Вызывается из elements.php — до проверки site_status в ZoomX.
     * Настройка в базе не меняется: посетители по-прежнему видят 503.
     * Отключается системной настройкой ai_editor.allow_offline = Нет.
     */
    public static function allowOffline(\modX $modx): void
    {
        if ($modx->getOption('site_status', null, true)) {
            return;
        }

        if (!$modx->getOption('ai_editor.allow_offline', null, true)) {
            return;
        }

        if (!self::isApiRequest($modx)) {
            return;
        }

        try {
            self::check($modx);
        } catch (ApiException $exception) {
            return;
        }

        $modx->config['site_status'] = '1';
        self::$offlineBypassed = true;
    }

    /**
     * Сайт закрыт для посетителей, API работает в обход site_status.
     */
    public static function offlineBypassed(): bool
    {
        return self::$offlineBypassed;
    }

    /**
     * Запрос адресован API модуля (api/ai-editor/...).
     */
    private static function isApiRequest(\modX $modx): bool
    {
        $candidates = [];
        $alias = (string) $modx->getOption('request_param_alias', null, 'q');

        if (isset($_GET[$alias]) && is_string($_GET[$alias])) {
            $candidates[] = $_GET[$alias];
        }

        $uri = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $base = (string) $modx->getOption('base_url', null, '/');

        if ($base !== '' && strpos($uri, $base) === 0) {
            $uri = substr($uri, strlen($base));
        }

        $candidates[] = $uri;

        foreach ($candidates as $candidate) {
            $path = trim((string) $candidate, '/');

            if ($path === self::PREFIX || strpos($path, self::PREFIX . '/') === 0) {
                return true;
            }
        }

        return false;
    }

    private static function bearerToken(): ?string
    {
        $header = '';

        foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION'] as $key) {
            if (!empty($_SERVER[$key])) {
                $header = (string) $_SERVER[$key];
                break;
            }
        }

        if ($header === '' && function_exists('getallheaders')) {
            foreach ((array) getallheaders() as $name => $value) {
                if (strcasecmp((string) $name, 'Authorization') === 0) {
                    $header = (string) $value;
                    break;
                }
            }
        }

        if (preg_match('/^Bearer\s+(.+)$/i', trim($header), $matches) !== 1) {
            return null;
        }

        return trim($matches[1]);
    }
}
