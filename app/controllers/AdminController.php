<?php

namespace App\Controllers;

use App\Helpers\AuthHelper;
use App\Helpers\FlashHelper;
use App\Models\Filiere;
use App\Models\UE;
use App\Models\EC;
use App\Models\Promotion;
use PDO;

class AdminController
{
    public function index(): void
    {
        AuthHelper::requireAuth();

        $db = getDB();
        $pageTitle = 'Administration';
        $filieresCount = (int)$db->query('SELECT COUNT(*) FROM filieres')->fetchColumn();
        $uesCount = (int)$db->query('SELECT COUNT(*) FROM ues')->fetchColumn();
        $ecsCount = (int)$db->query('SELECT COUNT(*) FROM ecs')->fetchColumn();
        $promotionsCount = (int)$db->query('SELECT COUNT(*) FROM promotions')->fetchColumn();
        $pendingInscriptionsCount = (int)$db->query("SELECT COUNT(*) FROM etudiants WHERE statut = 'en_attente'")->fetchColumn();
        $stats = [];
        $stats['nb_annees'] = (int)$db->query("SELECT COUNT(*) FROM annees_academiques")->fetchColumn();

        require __DIR__ . '/../views/admin/index.php';
    }

    public function annees(): void
    {
        AuthHelper::requireAuth();
        $db = getDB();
        $pageTitle = 'Années académiques';
        $annees = $db->query("SELECT * FROM annees_academiques ORDER BY date_debut DESC")->fetchAll();
        require __DIR__ . '/../views/admin/annees.php';
    }

    public function storeAnnee(): void
    {
        AuthHelper::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin/annees');
        }

        $libelle   = trim($_POST['libelle'] ?? '');
        $dateDebut = trim($_POST['date_debut'] ?? '');
        $dateFin   = trim($_POST['date_fin'] ?? '');
        $active    = isset($_POST['active']) ? 1 : 0;

        if (!$libelle || !$dateDebut || !$dateFin) {
            FlashHelper::set('error', 'Tous les champs sont obligatoires.');
            $this->redirect('/admin/annees');
        }

        $db = getDB();
        if ($active) {
            $db->query("UPDATE annees_academiques SET active = 0");
        }

        $stmt = $db->prepare("INSERT INTO annees_academiques (libelle, date_debut, date_fin, active) VALUES (:libelle, :date_debut, :date_fin, :active)");
        $stmt->execute([
            'libelle' => $libelle,
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
            'active' => $active,
        ]);

        FlashHelper::set('success', "Année académique $libelle créée.");
        $this->redirect('/admin/annees');
    }

    public function activerAnnee(): void
    {
        AuthHelper::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin/annees');
        }

        $id = (int)($_POST['id'] ?? 0);
        $db = getDB();
        $db->query("UPDATE annees_academiques SET active = 0");
        $db->prepare("UPDATE annees_academiques SET active = 1 WHERE id = :id")->execute(['id' => $id]);

        FlashHelper::set('success', 'Année académique activée.');
        $this->redirect('/admin/annees');
    }

    public function deleteAnnee(): void
    {
        AuthHelper::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin/annees');
        }

        $id = (int)($_POST['id'] ?? 0);
        $db = getDB();

        $stmt = $db->prepare("SELECT COUNT(*) FROM promotions WHERE annee_academique_id = :id");
        $stmt->execute(['id' => $id]);
        $count = (int)$stmt->fetchColumn();

        if ($count > 0) {
            FlashHelper::set('error', 'Impossible de supprimer : des niveaux utilisent cette année.');
            $this->redirect('/admin/annees');
        }

        $del = $db->prepare("DELETE FROM annees_academiques WHERE id = :id AND active = 0");
        $del->execute(['id' => $id]);

        FlashHelper::set('success', 'Année supprimée.');
        $this->redirect('/admin/annees');
    }

    public function filieres(): void
    {
        AuthHelper::requireAuth();

        $db = getDB();
        $pageTitle = 'Administration - Filières';
        $filieres = $db->query('SELECT * FROM filieres ORDER BY FIELD(niveau, "Licence", "Master"), libelle ASC')->fetchAll();

        require __DIR__ . '/../views/admin/filieres.php';
    }

    public function ues(): void
    {
        AuthHelper::requireAuth();

        $filiereId = isset($_GET['filiere_id']) ? (int)$_GET['filiere_id'] : 0;
        $semestre = isset($_GET['semestre']) ? (int)$_GET['semestre'] : 0;

        $db = getDB();
        $pageTitle = 'Administration - UE';
        $filieres = $db->query('SELECT id, code, libelle FROM filieres WHERE actif = 1 ORDER BY libelle ASC')->fetchAll();

        $query = 'SELECT ues.*, filieres.code AS filiere_code, filieres.libelle AS filiere_libelle FROM ues JOIN filieres ON ues.filiere_id = filieres.id';
        $conditions = [];
        $params = [];

        if ($filiereId > 0) {
            $conditions[] = 'filiere_id = :filiere_id';
            $params['filiere_id'] = $filiereId;
        }
        if ($semestre > 0) {
            $conditions[] = 'semestre = :semestre';
            $params['semestre'] = $semestre;
        }

        if (!empty($conditions)) {
            $query .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $query .= ' ORDER BY filieres.libelle, ues.semestre, ues.code';
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $ues = $stmt->fetchAll();

        require __DIR__ . '/../views/admin/ues.php';
    }

    public function ecs(): void
    {
        AuthHelper::requireAuth();

        $ueId = isset($_GET['ue_id']) ? (int)$_GET['ue_id'] : 0;

        $db = getDB();
        $pageTitle = 'Administration - EC';
        $ues = $db->query('SELECT ues.id, ues.code, ues.libelle, filieres.libelle AS filiere_libelle FROM ues JOIN filieres ON ues.filiere_id = filieres.id ORDER BY filieres.libelle, ues.semestre, ues.code')->fetchAll();

        $query = 'SELECT ecs.*, ues.code AS ue_code, ues.libelle AS ue_libelle, filieres.libelle AS filiere_libelle FROM ecs JOIN ues ON ecs.ue_id = ues.id JOIN filieres ON ues.filiere_id = filieres.id';
        $params = [];

        if ($ueId > 0) {
            $query .= ' WHERE ecs.ue_id = :ue_id';
            $params['ue_id'] = $ueId;
        }

        $query .= ' ORDER BY filieres.libelle, ues.semestre, ues.code, ecs.code';
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $ecs = $stmt->fetchAll();

        require __DIR__ . '/../views/admin/ecs.php';
    }

    public function promotions(): void
    {
        AuthHelper::requireAuth();

        $db = getDB();
        $pageTitle = 'Administration - Promotions';
        $filieres = $db->query('SELECT id, code, libelle FROM filieres WHERE actif = 1 ORDER BY libelle ASC')->fetchAll();
        $anneesAcademiques = $db->query('SELECT id, libelle FROM annees_academiques ORDER BY libelle DESC')->fetchAll();
        $promotions = $db->query('SELECT promotions.*, filieres.libelle AS filiere_libelle, annees_academiques.libelle AS annee_libelle FROM promotions JOIN filieres ON promotions.filiere_id = filieres.id JOIN annees_academiques ON promotions.annee_academique_id = annees_academiques.id ORDER BY promotions.libelle ASC')->fetchAll();

        require __DIR__ . '/../views/admin/promotions.php';
    }

    public function getProfil(): void
    {
        AuthHelper::requireAuth();
        header('Content-Type: application/json');
        $db   = getDB();
        $id   = (int)$_SESSION['user_id'];
        $stmt = $db->prepare("SELECT login, email, derniere_connexion FROM utilisateurs WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $data = $stmt->fetch();
        echo json_encode([
            'login'              => $data['login'] ?? '',
            'email'              => $data['email'] ?? '',
            'derniere_connexion' => $data['derniere_connexion']
                ? date('d/m/Y à H:i', strtotime($data['derniere_connexion']))
                : 'Jamais',
        ]);
        exit;
    }

    public function updateProfil(): void
    {
        AuthHelper::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/dashboard');
        }

        $db  = getDB();
        $id  = (int)$_SESSION['user_id'];
        $nom    = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $email  = trim($_POST['email'] ?? '');

        if (!$nom || !$prenom || !$email
            || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            FlashHelper::set('error', 'Informations invalides.');
            $this->redirect('/dashboard');
        }

        $check = $db->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email = :email AND id != :id");
        $check->execute(['email' => $email, 'id' => $id]);
        if ((int)$check->fetchColumn() > 0) {
            FlashHelper::set('error', 'Cet email est déjà utilisé.');
            $this->redirect('/dashboard');
        }

        $db->prepare("UPDATE utilisateurs SET nom = :nom, prenom = :prenom, email = :email, updated_at = NOW() WHERE id = :id")
            ->execute([
                'nom'    => $nom,
                'prenom' => $prenom,
                'email'  => $email,
                'id'     => $id,
            ]);

        $_SESSION['user_nom'] = $nom . ' ' . $prenom;

        FlashHelper::set('success', 'Profil mis à jour avec succès.');
        $this->redirect('/dashboard');
    }

    public function updatePassword(): void
    {
        AuthHelper::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/dashboard');
        }

        $db  = getDB();
        $id  = (int)$_SESSION['user_id'];

        $actuel   = $_POST['password_actuel'] ?? '';
        $nouveau  = $_POST['password_nouveau'] ?? '';
        $confirm  = $_POST['password_confirm'] ?? '';

        $stmt = $db->prepare("SELECT * FROM utilisateurs WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($actuel, $user['mot_de_passe'])) {
            FlashHelper::set('error', 'Mot de passe actuel incorrect.');
            $this->redirect('/dashboard');
        }

        if (strlen($nouveau) < 8) {
            FlashHelper::set('error',
                'Le nouveau mot de passe doit contenir au moins 8 caractères.');
            $this->redirect('/dashboard');
        }

        if ($nouveau !== $confirm) {
            FlashHelper::set('error',
                'Les deux mots de passe ne correspondent pas.');
            $this->redirect('/dashboard');
        }

        $hash = password_hash($nouveau, PASSWORD_BCRYPT);
        $db->prepare("UPDATE utilisateurs SET mot_de_passe = :hash, updated_at = NOW() WHERE id = :id")
            ->execute(['hash' => $hash, 'id' => $id]);

        FlashHelper::set('success', 'Mot de passe modifié avec succès.');
        $this->redirect('/dashboard');
    }

    public function parametres(): void
    {
        AuthHelper::requireAuth();

        $db = getDB();
        $pageTitle = 'Administration - Paramètres';
        $parametres = $db->query('SELECT * FROM parametres ORDER BY cle ASC')->fetchAll();
        $anneesAcademiques = $db->query('SELECT id, libelle, active FROM annees_academiques ORDER BY libelle DESC')->fetchAll();

        require __DIR__ . '/../views/admin/parametres.php';
    }

    public function store(): void
    {
        AuthHelper::requireAuth();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin');
        }

        $entity = $_POST['entity'] ?? '';
        $db = getDB();

        switch ($entity) {
            case 'filieres':
                $this->storeFiliere($db);
                break;
            case 'ues':
                $this->storeUE($db);
                break;
            case 'ecs':
                $this->storeEC($db);
                break;
            case 'promotions':
                $this->storePromotion($db);
                break;
            default:
                $this->redirect('/admin');
        }
    }

    public function update(): void
    {
        AuthHelper::requireAuth();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin');
        }

        $entity = $_POST['entity'] ?? '';
        $db = getDB();

        switch ($entity) {
            case 'filieres':
                $this->updateFiliere($db);
                break;
            case 'ues':
                $this->updateUE($db);
                break;
            case 'ecs':
                $this->updateEC($db);
                break;
            case 'promotions':
                $this->updatePromotion($db);
                break;
            case 'parametres':
                $this->updateParametres($db);
                break;
            default:
                $this->redirect('/admin');
        }
    }

    public function delete(): void
    {
        AuthHelper::requireAuth();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin');
        }

        $entity = $_POST['entity'] ?? '';
        $db = getDB();

        switch ($entity) {
            case 'filieres':
                $this->deleteFiliere($db);
                break;
            case 'ues':
                $this->deleteUE($db);
                break;
            case 'ecs':
                $this->deleteEC($db);
                break;
            case 'promotions':
                $this->deletePromotion($db);
                break;
            default:
                $this->redirect('/admin');
        }
    }

    private function storeFiliere(PDO $db): void
    {
        $code = trim($_POST['code'] ?? '');
        $libelle = trim($_POST['libelle'] ?? '');
        $niveau = $_POST['niveau'] ?? '';
        $duree = (int)($_POST['duree_annees'] ?? 0);
        $actif = isset($_POST['actif']) ? 1 : 0;

        if ($code === '' || $libelle === '' || !in_array($niveau, ['Licence', 'Master'], true) || $duree < 1) {
            FlashHelper::set('error', 'Veuillez renseigner tous les champs de la filière.');
            $this->redirect('/admin/filieres');
        }

        $stmt = $db->prepare('SELECT COUNT(*) FROM filieres WHERE code = :code');
        $stmt->execute(['code' => $code]);
        if ((int)$stmt->fetchColumn() > 0) {
            FlashHelper::set('error', 'Une filière avec ce code existe déjà.');
            $this->redirect('/admin/filieres');
        }

        $insert = $db->prepare('INSERT INTO filieres (code, libelle, niveau, duree_annees, actif) VALUES (:code, :libelle, :niveau, :duree_annees, :actif)');
        $insert->execute([
            'code' => $code,
            'libelle' => $libelle,
            'niveau' => $niveau,
            'duree_annees' => $duree,
            'actif' => $actif,
        ]);

        $this->logAction('CREATE', 'filieres', $db->lastInsertId(), ['code' => $code, 'libelle' => $libelle, 'niveau' => $niveau]);
        FlashHelper::set('success', 'Filière ajoutée avec succès.');
        $this->redirect('/admin/filieres');
    }

    private function updateFiliere(PDO $db): void
    {
        $id = (int)($_POST['id'] ?? 0);
        $code = trim($_POST['code'] ?? '');
        $libelle = trim($_POST['libelle'] ?? '');
        $niveau = $_POST['niveau'] ?? '';
        $duree = (int)($_POST['duree_annees'] ?? 0);
        $actif = isset($_POST['actif']) ? 1 : 0;

        if ($id < 1 || $code === '' || $libelle === '' || !in_array($niveau, ['Licence', 'Master'], true) || $duree < 1) {
            FlashHelper::set('error', 'Les données de la filière sont invalides.');
            $this->redirect('/admin/filieres');
        }

        $stmt = $db->prepare('SELECT * FROM filieres WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $existing = $stmt->fetch();
        if (!$existing) {
            FlashHelper::set('error', 'Filière introuvable.');
            $this->redirect('/admin/filieres');
        }

        $stmt = $db->prepare('SELECT COUNT(*) FROM filieres WHERE code = :code AND id != :id');
        $stmt->execute(['code' => $code, 'id' => $id]);
        if ((int)$stmt->fetchColumn() > 0) {
            FlashHelper::set('error', 'Le code de filière est déjà utilisé.');
            $this->redirect('/admin/filieres');
        }

        $update = $db->prepare('UPDATE filieres SET code = :code, libelle = :libelle, niveau = :niveau, duree_annees = :duree_annees, actif = :actif WHERE id = :id');
        $update->execute([
            'code' => $code,
            'libelle' => $libelle,
            'niveau' => $niveau,
            'duree_annees' => $duree,
            'actif' => $actif,
            'id' => $id,
        ]);

        $this->logAction('UPDATE', 'filieres', $id, ['before' => $existing, 'after' => ['code' => $code, 'libelle' => $libelle, 'niveau' => $niveau]]);
        FlashHelper::set('success', 'Filière modifiée avec succès.');
        $this->redirect('/admin/filieres');
    }

    private function deleteFiliere(PDO $db): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id < 1) {
            FlashHelper::set('error', 'Filière introuvable.');
            $this->redirect('/admin/filieres');
        }

        $stmt = $db->prepare('SELECT COUNT(*) FROM promotions WHERE filiere_id = :id');
        $stmt->execute(['id' => $id]);
        if ((int)$stmt->fetchColumn() > 0) {
            FlashHelper::set('error', 'Impossible de désactiver une filière qui contient des niveaux.');
            $this->redirect('/admin/filieres');
        }

        $stmt = $db->prepare('UPDATE filieres SET actif = 0 WHERE id = :id');
        $stmt->execute(['id' => $id]);

        $this->logAction('DELETE', 'filieres', $id, ['soft_delete' => true]);
        FlashHelper::set('success', 'Filière désactivée avec succès.');
        $this->redirect('/admin/filieres');
    }

    private function storeUE(PDO $db): void
    {
        $code = trim($_POST['code'] ?? '');
        $libelle = trim($_POST['libelle'] ?? '');
        $credit = (int)($_POST['credits_ects'] ?? 0);
        $coefficient = (float)($_POST['coefficient'] ?? 1);
        $semestre = (int)($_POST['semestre'] ?? 0);
        $filiereId = (int)($_POST['filiere_id'] ?? 0);
        $seuil = (float)($_POST['seuil_validation'] ?? 10);

        if ($code === '' || $libelle === '' || $credit < 0 || $coefficient <= 0 || $semestre < 1 || $semestre > 10 || $filiereId < 1) {
            FlashHelper::set('error', 'Veuillez renseigner tous les champs de l UE.');
            $this->redirect('/admin/ues');
        }

        $stmt = $db->prepare('SELECT COUNT(*) FROM ues WHERE code = :code');
        $stmt->execute(['code' => $code]);
        if ((int)$stmt->fetchColumn() > 0) {
            FlashHelper::set('error', 'Une UE avec ce code existe déjà.');
            $this->redirect('/admin/ues');
        }

        $insert = $db->prepare('INSERT INTO ues (code, libelle, credits_ects, coefficient, semestre, filiere_id, seuil_validation) VALUES (:code, :libelle, :credits_ects, :coefficient, :semestre, :filiere_id, :seuil_validation)');
        $insert->execute([
            'code' => $code,
            'libelle' => $libelle,
            'credits_ects' => $credit,
            'coefficient' => $coefficient,
            'semestre' => $semestre,
            'filiere_id' => $filiereId,
            'seuil_validation' => $seuil,
        ]);

        $this->logAction('CREATE', 'ues', $db->lastInsertId(), ['code' => $code, 'libelle' => $libelle]);
        FlashHelper::set('success', 'UE ajoutée avec succès.');
        $this->redirect('/admin/ues');
    }

    private function updateUE(PDO $db): void
    {
        $id = (int)($_POST['id'] ?? 0);
        $code = trim($_POST['code'] ?? '');
        $libelle = trim($_POST['libelle'] ?? '');
        $credit = (int)($_POST['credits_ects'] ?? 0);
        $coefficient = (float)($_POST['coefficient'] ?? 1);
        $semestre = (int)($_POST['semestre'] ?? 0);
        $filiereId = (int)($_POST['filiere_id'] ?? 0);
        $seuil = (float)($_POST['seuil_validation'] ?? 10);

        if ($id < 1 || $code === '' || $libelle === '' || $credit < 0 || $coefficient <= 0 || $semestre < 1 || $semestre > 10 || $filiereId < 1) {
            FlashHelper::set('error', 'Les données de l UE sont invalides.');
            $this->redirect('/admin/ues');
        }

        $stmt = $db->prepare('SELECT * FROM ues WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $existing = $stmt->fetch();
        if (!$existing) {
            FlashHelper::set('error', 'UE introuvable.');
            $this->redirect('/admin/ues');
        }

        $stmt = $db->prepare('SELECT COUNT(*) FROM ues WHERE code = :code AND id != :id');
        $stmt->execute(['code' => $code, 'id' => $id]);
        if ((int)$stmt->fetchColumn() > 0) {
            FlashHelper::set('error', 'Le code d UE est déjà utilisé.');
            $this->redirect('/admin/ues');
        }

        $update = $db->prepare('UPDATE ues SET code = :code, libelle = :libelle, credits_ects = :credits_ects, coefficient = :coefficient, semestre = :semestre, filiere_id = :filiere_id, seuil_validation = :seuil_validation WHERE id = :id');
        $update->execute([
            'code' => $code,
            'libelle' => $libelle,
            'credits_ects' => $credit,
            'coefficient' => $coefficient,
            'semestre' => $semestre,
            'filiere_id' => $filiereId,
            'seuil_validation' => $seuil,
            'id' => $id,
        ]);

        $this->logAction('UPDATE', 'ues', $id, ['before' => $existing, 'after' => ['code' => $code, 'libelle' => $libelle]]);
        FlashHelper::set('success', 'UE modifiée avec succès.');
        $this->redirect('/admin/ues');
    }

    private function deleteUE(PDO $db): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id < 1) {
            FlashHelper::set('error', 'UE introuvable.');
            $this->redirect('/admin/ues');
        }

        $stmt = $db->prepare('SELECT COUNT(*) FROM ecs WHERE ue_id = :id');
        $stmt->execute(['id' => $id]);
        if ((int)$stmt->fetchColumn() > 0) {
            FlashHelper::set('error', 'Impossible de supprimer une UE liée à des EC.');
            $this->redirect('/admin/ues');
        }

        $stmt = $db->prepare('DELETE FROM ues WHERE id = :id');
        $stmt->execute(['id' => $id]);

        $this->logAction('DELETE', 'ues', $id, []);
        FlashHelper::set('success', 'UE supprimée avec succès.');
        $this->redirect('/admin/ues');
    }

    private function storeEC(PDO $db): void
    {
        $code = trim($_POST['code'] ?? '');
        $libelle = trim($_POST['libelle'] ?? '');
        $type = $_POST['type_cours'] ?? 'CM';
        $coefficient = (float)($_POST['coefficient'] ?? 1);
        $volume = (int)($_POST['volume_horaire'] ?? 0);
        $ueId = (int)($_POST['ue_id'] ?? 0);

        if ($code === '' || $libelle === '' || $coefficient <= 0 || $volume <= 0 || $ueId < 1) {
            FlashHelper::set('error', 'Veuillez renseigner tous les champs de l EC.');
            $this->redirect('/admin/ecs');
        }

        $stmt = $db->prepare('SELECT COUNT(*) FROM ecs WHERE code = :code');
        $stmt->execute(['code' => $code]);
        if ((int)$stmt->fetchColumn() > 0) {
            FlashHelper::set('error', 'Un EC avec ce code existe déjà.');
            $this->redirect('/admin/ecs');
        }

        $insert = $db->prepare('INSERT INTO ecs (code, libelle, type_cours, coefficient, volume_horaire, ue_id) VALUES (:code, :libelle, :type_cours, :coefficient, :volume_horaire, :ue_id)');
        $insert->execute([
            'code' => $code,
            'libelle' => $libelle,
            'type_cours' => $type,
            'coefficient' => $coefficient,
            'volume_horaire' => $volume,
            'ue_id' => $ueId,
        ]);

        $this->logAction('CREATE', 'ecs', $db->lastInsertId(), ['code' => $code, 'libelle' => $libelle]);
        FlashHelper::set('success', 'EC ajouté avec succès.');
        $this->redirect('/admin/ecs');
    }

    private function updateEC(PDO $db): void
    {
        $id = (int)($_POST['id'] ?? 0);
        $code = trim($_POST['code'] ?? '');
        $libelle = trim($_POST['libelle'] ?? '');
        $type = $_POST['type_cours'] ?? 'CM';
        $coefficient = (float)($_POST['coefficient'] ?? 1);
        $volume = (int)($_POST['volume_horaire'] ?? 0);
        $ueId = (int)($_POST['ue_id'] ?? 0);

        if ($id < 1 || $code === '' || $libelle === '' || $coefficient <= 0 || $volume <= 0 || $ueId < 1) {
            FlashHelper::set('error', 'Les données de l EC sont invalides.');
            $this->redirect('/admin/ecs');
        }

        $stmt = $db->prepare('SELECT * FROM ecs WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $existing = $stmt->fetch();
        if (!$existing) {
            FlashHelper::set('error', 'EC introuvable.');
            $this->redirect('/admin/ecs');
        }

        $stmt = $db->prepare('SELECT COUNT(*) FROM ecs WHERE code = :code AND id != :id');
        $stmt->execute(['code' => $code, 'id' => $id]);
        if ((int)$stmt->fetchColumn() > 0) {
            FlashHelper::set('error', 'Le code EC est déjà utilisé.');
            $this->redirect('/admin/ecs');
        }

        $update = $db->prepare('UPDATE ecs SET code = :code, libelle = :libelle, type_cours = :type_cours, coefficient = :coefficient, volume_horaire = :volume_horaire, ue_id = :ue_id WHERE id = :id');
        $update->execute([
            'code' => $code,
            'libelle' => $libelle,
            'type_cours' => $type,
            'coefficient' => $coefficient,
            'volume_horaire' => $volume,
            'ue_id' => $ueId,
            'id' => $id,
        ]);

        $this->logAction('UPDATE', 'ecs', $id, ['before' => $existing, 'after' => ['code' => $code, 'libelle' => $libelle]]);
        FlashHelper::set('success', 'EC modifié avec succès.');
        $this->redirect('/admin/ecs');
    }

    private function deleteEC(PDO $db): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id < 1) {
            FlashHelper::set('error', 'EC introuvable.');
            $this->redirect('/admin/ecs');
        }

        $stmt = $db->prepare('SELECT COUNT(*) FROM notes WHERE ec_id = :id');
        $stmt->execute(['id' => $id]);
        $notes = (int)$stmt->fetchColumn();

        $stmt = $db->prepare('SELECT COUNT(*) FROM absences WHERE ec_id = :id');
        $stmt->execute(['id' => $id]);
        $absences = (int)$stmt->fetchColumn();

        if ($notes > 0 || $absences > 0) {
            FlashHelper::set('error', 'Impossible de supprimer un EC associé à des notes ou des absences.');
            $this->redirect('/admin/ecs');
        }

        $stmt = $db->prepare('DELETE FROM ecs WHERE id = :id');
        $stmt->execute(['id' => $id]);

        $this->logAction('DELETE', 'ecs', $id, []);
        FlashHelper::set('success', 'EC supprimé avec succès.');
        $this->redirect('/admin/ecs');
    }

    private function storePromotion(PDO $db): void
    {
        $libelle = trim($_POST['libelle'] ?? '');
        $filiereId = (int)($_POST['filiere_id'] ?? 0);
        $anneeId = (int)($_POST['annee_academique_id'] ?? 0);
        $anneeEtude = (int)($_POST['annee_etude'] ?? 0);

        if ($libelle === '' || $filiereId < 1 || $anneeId < 1 || $anneeEtude < 1) {
            FlashHelper::set('error', 'Veuillez renseigner tous les champs du niveau.');
            $this->redirect('/admin/promotions');
        }

        $stmt = $db->prepare("SELECT COUNT(*) FROM promotions
            WHERE filiere_id = :filiere_id
            AND annee_academique_id = :annee_id
            AND libelle = :libelle");
        $stmt->execute([
            'filiere_id' => $filiereId,
            'annee_id'   => $anneeId,
            'libelle'    => $libelle,
        ]);
        if ((int)$stmt->fetchColumn() > 0) {
            FlashHelper::set('error', "Le niveau \"$libelle\" existe déjà dans cette filière pour l'année académique sélectionnée.");
            $this->redirect('/admin/promotions');
        }

        $insert = $db->prepare('INSERT INTO promotions (libelle, filiere_id, annee_academique_id, annee_etude) VALUES (:libelle, :filiere_id, :annee_academique_id, :annee_etude)');
        $insert->execute([
            'libelle' => $libelle,
            'filiere_id' => $filiereId,
            'annee_academique_id' => $anneeId,
            'annee_etude' => $anneeEtude,
        ]);

        $this->logAction('CREATE', 'promotions', $db->lastInsertId(), ['libelle' => $libelle]);
        FlashHelper::set('success', 'Niveau ajouté avec succès.');
        $this->redirect('/admin/promotions');
    }

    private function updatePromotion(PDO $db): void
    {
        $id = (int)($_POST['id'] ?? 0);
        $libelle = trim($_POST['libelle'] ?? '');
        $filiereId = (int)($_POST['filiere_id'] ?? 0);
        $anneeId = (int)($_POST['annee_academique_id'] ?? 0);
        $anneeEtude = (int)($_POST['annee_etude'] ?? 0);

        if ($id < 1 || $libelle === '' || $filiereId < 1 || $anneeId < 1 || $anneeEtude < 1) {
            FlashHelper::set('error', 'Les données du niveau sont invalides.');
            $this->redirect('/admin/promotions');
        }

        $stmt = $db->prepare('SELECT * FROM promotions WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $existing = $stmt->fetch();
        if (!$existing) {
            FlashHelper::set('error', 'Niveau introuvable.');
            $this->redirect('/admin/promotions');
        }

        $stmt = $db->prepare("SELECT COUNT(*) FROM promotions
            WHERE filiere_id = :filiere_id
            AND annee_academique_id = :annee_academique_id
            AND libelle = :libelle
            AND id != :id");
        $stmt->execute([
            'filiere_id' => $filiereId,
            'annee_academique_id' => $anneeId,
            'libelle' => $libelle,
            'id' => $id,
        ]);
        if ((int)$stmt->fetchColumn() > 0) {
            FlashHelper::set('error', "Le niveau \"$libelle\" existe déjà dans cette filière pour l'année académique sélectionnée.");
            $this->redirect('/admin/promotions');
        }

        $update = $db->prepare('UPDATE promotions SET libelle = :libelle, filiere_id = :filiere_id, annee_academique_id = :annee_academique_id, annee_etude = :annee_etude WHERE id = :id');
        $update->execute([
            'libelle' => $libelle,
            'filiere_id' => $filiereId,
            'annee_academique_id' => $anneeId,
            'annee_etude' => $anneeEtude,
            'id' => $id,
        ]);

        $this->logAction('UPDATE', 'promotions', $id, ['before' => $existing, 'after' => ['libelle' => $libelle, 'annee_etude' => $anneeEtude]]);
        FlashHelper::set('success', 'Niveau modifié avec succès.');
        $this->redirect('/admin/promotions');
    }

    private function deletePromotion(PDO $db): void
    {
        $id = (int)($_POST['id'] ?? 0);
        if ($id < 1) {
            FlashHelper::set('error', 'Niveau introuvable.');
            $this->redirect('/admin/promotions');
        }

        $stmt = $db->prepare('SELECT COUNT(*) FROM etudiants WHERE promotion_id = :id');
        $stmt->execute(['id' => $id]);
        if ((int)$stmt->fetchColumn() > 0) {
            FlashHelper::set('error', 'Impossible de supprimer un niveau lié à des étudiants.');
            $this->redirect('/admin/promotions');
        }

        $stmt = $db->prepare('DELETE FROM promotions WHERE id = :id');
        $stmt->execute(['id' => $id]);

        $this->logAction('DELETE', 'promotions', $id, []);
        FlashHelper::set('success', 'Niveau supprimé avec succès.');
        $this->redirect('/admin/promotions');
    }

    private function updateParametres(PDO $db): void
    {
        $updated = [];
        foreach ($_POST as $key => $value) {
            if (substr($key, 0, 6) !== 'param_') {
                continue;
            }
            $paramKey = substr($key, 6);

            if ($paramKey === 'active_annee_academique_id') {
                $selectedYearId = (int)trim($value);
                $currentActiveId = (int)$db->query('SELECT id FROM annees_academiques WHERE active = 1 LIMIT 1')->fetchColumn();

                if ($selectedYearId !== $currentActiveId) {
                    $db->beginTransaction();
                    $db->query('UPDATE annees_academiques SET active = 0');
                    $stmt = $db->prepare('UPDATE annees_academiques SET active = 1 WHERE id = :id');
                    $stmt->execute(['id' => $selectedYearId]);
                    $db->commit();

                    if ($stmt->rowCount() > 0) {
                        $updated[$paramKey] = $selectedYearId;
                    }
                }

                continue;
            }

            $stmt = $db->prepare('UPDATE parametres SET valeur = :valeur WHERE cle = :cle');
            $stmt->execute(['valeur' => trim($value), 'cle' => $paramKey]);
            if ($stmt->rowCount() > 0) {
                $updated[$paramKey] = trim($value);
            }
        }

        if (!empty($updated)) {
            $this->logAction('UPDATE', 'parametres', null, ['changes' => $updated]);
            FlashHelper::set('success', 'Paramètres mis à jour avec succès.');
        } else {
            FlashHelper::set('info', 'Aucune modification détectée.');
        }

        $this->redirect('/admin/parametres');
    }

    private function logAction(string $action, string $table, $id = null, array $details = []): void
    {
        $db = getDB();
        $userId = $_SESSION['user_id'] ?? null;
        $stmt = $db->prepare('INSERT INTO logs (utilisateur_id, action, table_cible, id_cible, details, ip_address) VALUES (:utilisateur_id, :action, :table_cible, :id_cible, :details, :ip_address)');
        $stmt->execute([
            'utilisateur_id' => $userId,
            'action' => $action,
            'table_cible' => $table,
            'id_cible' => $id,
            'details' => empty($details) ? null : json_encode($details, JSON_UNESCAPED_UNICODE),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        ]);
    }

    private function redirect(string $path): void
    {
        header('Location: ' . BASE_URL . $path);
        exit;
    }
}
