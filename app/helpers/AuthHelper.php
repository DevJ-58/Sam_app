<?php

namespace App\Helpers;

class AuthHelper
{
    public static function requireAuth(): void
    {
        if (empty($_SESSION['user_id'])) {
            header('Location: ' . BASE_URL . '/login');
            exit;
        }
    }

    public static function user(): ?array
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }

        return [
            'id' => $_SESSION['user_id'],
            'nom' => $_SESSION['user_nom'] ?? 'Admin',
            'role' => $_SESSION['user_role'] ?? 'admin'
        ];
    }
}
