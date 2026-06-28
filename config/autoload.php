<?php

function getGlobalStats(): array {
    try {
        $pdo = getDB();
        return [
            'inscriptions_attente' => (int)$pdo->query("SELECT COUNT(*) FROM etudiants WHERE statut = 'en_attente'")->fetchColumn()
        ];
    } catch (\Throwable $e) {
        return ['inscriptions_attente' => 0];
    }
}
$GLOBALS['app_stats'] = getGlobalStats();

spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../app/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});
