<?php
/**
 * Модуль ai-editor: API для правки сайта ИИ через MCP-коннектор E3 Editor.
 * Подключается в core/config/elements.php.
 */
zoomx()->getLoader()->addPsr4('AiEditor\\', __DIR__ . '/src/');

// Закрытый сайт (site_status = Нет): ZoomX отдаёт 503 до маршрутов модуля.
// Запросу к API с верным ключом и разрешённым IP открываем сайт на время этого запроса.
try {
    $aiEditorModx = (isset($modx) && $modx instanceof \modX) ? $modx : zoomx('modx');

    if ($aiEditorModx instanceof \modX) {
        \AiEditor\Services\Access::allowOffline($aiEditorModx);
    }
} catch (\Throwable $aiEditorError) {
    // Ошибка здесь не должна ломать сайт: API просто останется закрытым
}

unset($aiEditorModx, $aiEditorError);
