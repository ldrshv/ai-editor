<?php

namespace AiEditor\Controllers;

use AiEditor\Services\Access;
use AiEditor\Services\ProcessorRunner;
use AiEditor\Services\Settings;
use AiEditor\Services\SiteSchema;

class Site extends Controller
{
    /** GET /api/ai-editor/ping */
    public function ping()
    {
        return $this->handle(function () {
            return [
                'module' => 'ai-editor',
                'version' => (string) Settings::get('version', '1.0.0'),
                'time' => date('c'),
                // true — сайт закрыт для посетителей (site_status = Нет), API работает в обход
                'site_closed' => Access::offlineBypassed(),
                // От кого пишем и какие права есть в mgr; ошибка настройки не ломает ping
                'user' => (new ProcessorRunner($this->modx))->diagnostics(),
                // Что нужно для загрузки картинок (op=file)
                'media' => [
                    'gd' => extension_loaded('gd'),
                    'webp' => function_exists('imagewebp'),
                    'curl' => function_exists('curl_init'),
                ],
            ];
        });
    }

    /** GET /api/ai-editor/site */
    public function site()
    {
        return $this->handle(function () {
            return (new SiteSchema($this->modx))->site();
        });
    }

    /** GET /api/ai-editor/templates/{id} */
    public function template($id)
    {
        return $this->handle(function () use ($id) {
            return (new SiteSchema($this->modx))->template((int) $id);
        });
    }
}
