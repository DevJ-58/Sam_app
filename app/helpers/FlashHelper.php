<?php

namespace App\Helpers;

class FlashHelper
{
    public static function set(string $type, string $message): void
    {
        if (!isset($_SESSION['flash'])) {
            $_SESSION['flash'] = [];
        }
        $_SESSION['flash'][] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    public static function getAll(): array
    {
        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $messages;
    }

    public static function render(): void
    {
        $messages = self::getAll();
        foreach ($messages as $message) {
            $type = $message['type'] === 'error' ? 'error' : ($message['type'] === 'warning' ? 'warning' : 'success');
            $class = 'alert-' . $type;
            echo '<div class="alert ' . $class . '">' . htmlspecialchars($message['message']) . '</div>';
        }
    }
}
