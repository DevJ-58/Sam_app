<?php

namespace App\Controllers;

use App\Models\Utilisateur;
use PDO;

class AuthController {

    public function login() {
        // Déjà connecté → dashboard
        if (!empty($_SESSION['user_id'])) {
            header('Location: ' . BASE_URL . '/dashboard');
            exit;
        }

        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $login = trim($_POST['login'] ?? '');
            $pass  = trim($_POST['password'] ?? '');

            $pdo = getDB();
            $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE login = ? AND actif = 1");
            $stmt->execute([$login]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($pass, $user['mot_de_passe'])) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_nom']  = $user['nom'] . ' ' . $user['prenom'];
                $_SESSION['user_role'] = $user['role'];

                // Mise à jour dernière connexion
                $pdo->prepare("UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id = ?")
                    ->execute([$user['id']]);

                header('Location: ' . BASE_URL . '/dashboard');
                exit;
            } else {
                $error = "Identifiants incorrects. Veuillez réessayer.";
            }
        }

        require_once __DIR__ . '/../views/auth/login.php';
    }

    public function logout() {
        session_destroy();
        header('Location: ' . BASE_URL . '/login');
        exit;
    }
}
