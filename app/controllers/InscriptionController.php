<?php

namespace App\Controllers;

use App\Helpers\MatriculeHelper;
use App\Models\Filiere;
use App\Models\Inscription;
use App\Models\Promotion;
use PDO;

class InscriptionController
{
    public function form(): void
    {
        // Page publique — pas d'AuthHelper
        $db = getDB();
        $filiereModel = new Filiere($db);
        $filieres = $filiereModel->find(['actif' => 1], ['libelle' => 'ASC']);
        $error = null;
        $success = null;

        require __DIR__ . '/../views/inscription/form.php';
    }

    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/inscription');
            exit;
        }

        $db = getDB();
        $filiereModel = new Filiere($db);
        $filieres = $filiereModel->find(['actif' => 1], ['libelle' => 'ASC']);
        $promotionModel = new Promotion($db);
        $model = new Inscription($db);

        $nom         = trim($_POST['nom'] ?? '');
        $prenom      = trim($_POST['prenom'] ?? '');
        $email       = trim($_POST['email'] ?? '');
        $promotionId = (int)($_POST['promotion_id'] ?? 0);

        // Validation basique
        $errors = [];
        if (empty($nom)) {
            $errors[] = 'Le nom est obligatoire.';
        }
        if (empty($prenom)) {
            $errors[] = 'Le prénom est obligatoire.';
        }
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email invalide.';
        }
        if ($model->emailExiste($email)) {
            $errors[] = 'Cet email est déjà utilisé.';
        }

        if ($promotionId <= 0) {
            $errors[] = 'Veuillez sélectionner une filière et un niveau.';
        } elseif ($promotionModel->findById($promotionId) === null) {
            $errors[] = 'La promotion sélectionnée est invalide.';
        }

        if (empty($_POST['date_naissance'])) {
            $errors[] = 'La date de naissance est obligatoire.';
        }
        if (empty($_POST['sexe'])) {
            $errors[] = 'Le sexe est obligatoire.';
        }

        if ($errors) {
            $error = implode('<br>', $errors);
            require __DIR__ . '/../views/inscription/form.php';
            return;
        }

        $stmt = $db->prepare('SELECT f.code FROM promotions p JOIN filieres f ON p.filiere_id = f.id WHERE p.id = :id');
        $stmt->execute(['id' => $promotionId]);
        $matriculePrefix = strtoupper(substr($stmt->fetchColumn() ?? $nom, 0, 5));

        $data = [
            'matricule'        => MatriculeHelper::generer($matriculePrefix, date('Y')),
            'nom'              => $nom,
            'prenom'           => $prenom,
            'email'            => $email,
            'telephone'        => trim($_POST['telephone'] ?? ''),
            'date_naissance'   => $_POST['date_naissance'],
            'lieu_naissance'   => trim($_POST['lieu_naissance'] ?? ''),
            'sexe'             => $_POST['sexe'],
            'nationalite'      => trim($_POST['nationalite'] ?? ''),
            'adresse'          => trim($_POST['adresse'] ?? ''),
            'promotion_id'     => $promotionId,
            'statut'           => 'en_attente',
            'date_inscription' => date('Y-m-d'),
        ];

        if (!empty($_FILES['photo']['tmp_name'])) {
            $filename = uniqid('photo_', true) . '.' . pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $destination = __DIR__ . '/../../uploads/photos/' . $filename;
            move_uploaded_file($_FILES['photo']['tmp_name'], $destination);
            $data['photo'] = $filename;
        }

        $model->save($data);

        $success = true;
        require __DIR__ . '/../views/inscription/form.php';
    }

    public function getNiveaux(): void
    {
        header('Content-Type: application/json');
        $filiereId = (int)($_GET['filiere_id'] ?? 0);

        if (!$filiereId) {
            echo json_encode([]);
            exit;
        }

        $db = getDB();

        $anneeActive = $db->query("SELECT id FROM annees_academiques WHERE active = 1 LIMIT 1")->fetchColumn();
        if (!$anneeActive) {
            echo json_encode([]);
            exit;
        }

        $stmt = $db->prepare(
            "SELECT id, libelle
             FROM promotions
             WHERE filiere_id = :filiere_id
               AND annee_academique_id = :annee_id
             ORDER BY annee_etude ASC"
        );
        $stmt->execute([
            'filiere_id' => $filiereId,
            'annee_id'   => $anneeActive,
        ]);

        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }
}
