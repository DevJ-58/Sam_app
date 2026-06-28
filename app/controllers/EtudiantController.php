<?php

namespace App\Controllers;

use App\Helpers\AuthHelper;
use App\Helpers\FlashHelper;
use App\Helpers\MatriculeHelper;
use App\Helpers\MailHelper;
use App\Models\Etudiant;
use App\Models\Inscription;
use App\Models\Promotion;
use PDO;

class EtudiantController
{
    public function index(): void
    {
        AuthHelper::requireAuth();
        $db = getDB();
        $pageTitle = 'Étudiants';

        // MODE 3 : liste étudiants d'une promotion
        if (!empty($_GET['promotion_id'])) {
            $promotionId = (int)$_GET['promotion_id'];

            $promotion = $db->prepare("SELECT p.*, f.libelle AS filiere_libelle, f.code AS filiere_code,
                   f.niveau, aa.libelle AS annee_libelle
            FROM promotions p
            JOIN filieres f ON f.id = p.filiere_id
            JOIN annees_academiques aa ON aa.id = p.annee_academique_id
            WHERE p.id = :id");
            $promotion->execute(['id' => $promotionId]);
            $promotion = $promotion->fetch();

            if (!$promotion) {
                FlashHelper::set('error', 'Niveau introuvable.');
                $this->redirect('/etudiants');
            }

            $search = trim($_GET['search'] ?? '');
            $statut = trim($_GET['statut'] ?? '');
            $conditions = ['e.promotion_id = :promotion_id'];
            $params = ['promotion_id' => $promotionId];

            if ($search !== '') {
                $conditions[] = '(e.nom LIKE :search OR e.prenom LIKE :search OR e.matricule LIKE :search)';
                $params['search'] = '%' . $search . '%';
            }
            if (in_array($statut, ['actif','suspendu','diplome','abandon'], true)) {
                $conditions[] = 'e.statut = :statut';
                $params['statut'] = $statut;
            }

            $where = 'WHERE ' . implode(' AND ', $conditions);
            $page = max(1, (int)($_GET['page'] ?? 1));
            $perPage = 20;
            $offset = ($page - 1) * $perPage;

            // Utiliser une requête propre
            $countStmt = $db->prepare("SELECT COUNT(*) FROM etudiants e $where");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $stmt = $db->prepare("SELECT e.*, p.libelle AS promotion_libelle,
                   f.libelle AS filiere_libelle, f.code AS filiere_code
            FROM etudiants e
            JOIN promotions p ON p.id = e.promotion_id
            JOIN filieres f ON f.id = p.filiere_id
            $where
            ORDER BY e.nom ASC, e.prenom ASC
            LIMIT :limit OFFSET :offset");
            foreach ($params as $k => $v) $stmt->bindValue(":$k", $v);
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $etudiants = $stmt->fetchAll();

            $pendingCount = (int)$db->query("SELECT COUNT(*) FROM etudiants WHERE statut = 'en_attente'")->fetchColumn();

            $mode = 'liste';
            require __DIR__ . '/../views/etudiants/index.php';
            return;
        }

        // MODE 2 : Niveaux d'une filière
        if (!empty($_GET['filiere_id'])) {
            $filiereId = (int)$_GET['filiere_id'];
            $stmtF = $db->prepare("SELECT * FROM filieres WHERE id = :id");
            $stmtF->execute(['id' => $filiereId]);
            $filiere = $stmtF->fetch();

            if (!$filiere) {
                FlashHelper::set('error', 'Filière introuvable.');
                $this->redirect('/etudiants');
            }

            $niveaux = $db->prepare("SELECT p.*,
                   aa.libelle AS annee_libelle,
                   (SELECT COUNT(*)
                    FROM etudiants e
                    WHERE e.promotion_id = p.id AND e.statut = 'actif') AS nb_etudiants
            FROM promotions p
            JOIN annees_academiques aa ON aa.id = p.annee_academique_id
            WHERE p.filiere_id = :filiere_id
            ORDER BY p.annee_etude ASC");
            $niveaux->execute(['filiere_id' => $filiereId]);
            $niveaux = $niveaux->fetchAll();

            $pendingCount = (int)$db->query(
                "SELECT COUNT(*) FROM etudiants WHERE statut = 'en_attente'"
            )->fetchColumn();

            $mode = 'niveaux';
            require __DIR__ . '/../views/etudiants/index.php';
            return;
        }

        // MODE 1 : Accueil — liste des filières
        $filieres = $db->query("SELECT f.*,
               (SELECT COUNT(DISTINCT p.id)
                FROM promotions p WHERE p.filiere_id = f.id) AS nb_niveaux,
               (SELECT COUNT(*)
                FROM etudiants e
                JOIN promotions p ON p.id = e.promotion_id
                WHERE p.filiere_id = f.id AND e.statut = 'actif') AS nb_etudiants
        FROM filieres f
        WHERE f.actif = 1
        ORDER BY f.niveau ASC, f.libelle ASC")->fetchAll();

        $pendingCount = (int)$db->query(
            "SELECT COUNT(*) FROM etudiants WHERE statut = 'en_attente'"
        )->fetchColumn();

        $mode = 'filieres';
        require __DIR__ . '/../views/etudiants/index.php';
    }

    public function show($id = null): void
    {
        AuthHelper::requireAuth();

        $id = $this->resolveId($id);
        $db = getDB();

        $stmt = $db->prepare("SELECT e.*, p.libelle AS promotion_libelle, f.libelle AS filiere_libelle, f.code AS filiere_code, aa.libelle AS annee_academique_libelle
            FROM etudiants e
            JOIN promotions p ON e.promotion_id = p.id
            JOIN filieres f ON p.filiere_id = f.id
            JOIN annees_academiques aa ON p.annee_academique_id = aa.id
            WHERE e.id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $etudiant = $stmt->fetch();

        if (!$etudiant) {
            $this->redirect('/etudiants');
        }

        $notesStmt = $db->prepare("SELECT n.*, ec.code AS ec_code, ec.libelle AS ec_libelle, ec.coefficient AS ec_coefficient, ue.id AS ue_id, ue.code AS ue_code, ue.libelle AS ue_libelle, ue.credits_ects AS ue_credits, ue.seuil_validation AS ue_seuil
            FROM notes n
            JOIN ecs ec ON n.ec_id = ec.id
            JOIN ues ue ON ec.ue_id = ue.id
            WHERE n.etudiant_id = :id
            ORDER BY ue.semestre, ue.code, ec.code");
        $notesStmt->execute(['id' => $id]);
        $notes = $notesStmt->fetchAll();

        $absencesStmt = $db->prepare("SELECT a.*, ec.code AS ec_code, ec.libelle AS ec_libelle, ue.code AS ue_code, ue.libelle AS ue_libelle
            FROM absences a
            JOIN ecs ec ON a.ec_id = ec.id
            JOIN ues ue ON ec.ue_id = ue.id
            WHERE a.etudiant_id = :id
            ORDER BY a.date_absence DESC");
        $absencesStmt->execute(['id' => $id]);
        $absences = $absencesStmt->fetchAll();

        $notesByUe = [];
        $totalWeighted = 0;
        $totalCoef = 0;
        foreach ($notes as $row) {
            $ueId = $row['ue_id'];
            if (!isset($notesByUe[$ueId])) {
                $notesByUe[$ueId] = [
                    'ue_code' => $row['ue_code'],
                    'ue_libelle' => $row['ue_libelle'],
                    'ue_credits' => (int)$row['ue_credits'],
                    'ue_seuil' => (float)$row['ue_seuil'],
                    'notes' => [],
                    'sum_weighted' => 0,
                    'sum_coef' => 0,
                ];
            }

            $notesByUe[$ueId]['notes'][] = $row;
            $notesByUe[$ueId]['sum_weighted'] += $row['valeur'] * $row['ec_coefficient'];
            $notesByUe[$ueId]['sum_coef'] += $row['ec_coefficient'];
            $totalWeighted += $row['valeur'] * $row['ec_coefficient'];
            $totalCoef += $row['ec_coefficient'];
        }

        $ueStats = [];
        $totalCredits = 0;
        $creditsValidés = 0;
        foreach ($notesByUe as $ueId => $ueData) {
            $average = $ueData['sum_coef'] > 0 ? $ueData['sum_weighted'] / $ueData['sum_coef'] : 0;
            $validated = $average >= $ueData['ue_seuil'];
            $ueStats[$ueId] = array_merge($ueData, [
                'average' => round($average, 2),
                'validated' => $validated,
            ]);
            $totalCredits += $ueData['ue_credits'];
            if ($validated) {
                $creditsValidés += $ueData['ue_credits'];
            }
        }

        $overallAverage = $totalCoef > 0 ? round($totalWeighted / $totalCoef, 2) : 0;
        $totalAbsenceHours = array_sum(array_map(fn($row) => (float)$row['nb_heures'], $absences));
        $absenceRate = $totalAbsenceHours > 0 ? min(100, round($totalAbsenceHours / 120 * 100, 1)) : 0;

        require __DIR__ . '/../views/etudiants/show.php';
    }

    public function edit($id = null): void
    {
        AuthHelper::requireAuth();

        $id = $this->resolveId($id);
        $db = getDB();
        $model = new Etudiant($db);
        $etudiant = $model->findById($id);

        if (!$etudiant) {
            $this->redirect('/etudiants');
        }

        $promotionModel = new Promotion($db);
        $promotions = $promotionModel->findAll(['libelle' => 'ASC']);

        require __DIR__ . '/../views/etudiants/edit.php';
    }

    public function update(): void
    {
        AuthHelper::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/etudiants');
        }

        $id = $this->resolveId($_POST['id'] ?? null);
        $db = getDB();
        $model = new Etudiant($db);
        $etudiant = $model->findById($id);

        if (!$etudiant) {
            $this->redirect('/etudiants');
        }

        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $dateNaissance = trim($_POST['date_naissance'] ?? '');
        $lieuNaissance = trim($_POST['lieu_naissance'] ?? '');
        $sexe = trim($_POST['sexe'] ?? '');
        $nationalite = trim($_POST['nationalite'] ?? '');
        $adresse = trim($_POST['adresse'] ?? '');
        $promotionId = (int)($_POST['promotion_id'] ?? 0);
        $statut = trim($_POST['statut'] ?? '');

        if ($nom === '' || $prenom === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $dateNaissance === '' || !in_array($sexe, ['M', 'F'], true) || $promotionId < 1 || !in_array($statut, ['en_attente', 'actif', 'suspendu', 'diplome', 'abandon'], true)) {
            FlashHelper::set('error', 'Veuillez vérifier les informations du dossier avant de valider.');
            $this->redirect('/etudiants/edit/' . $id);
        }

        $data = [
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $email,
            'telephone' => $telephone,
            'date_naissance' => $dateNaissance,
            'lieu_naissance' => $lieuNaissance,
            'sexe' => $sexe,
            'nationalite' => $nationalite,
            'adresse' => $adresse,
            'promotion_id' => $promotionId,
            'statut' => $statut,
        ];

        if (!empty($_FILES['photo']['tmp_name'])) {
            $fileInfo = getimagesize($_FILES['photo']['tmp_name']);
            if ($fileInfo === false) {
                FlashHelper::set('error', 'Le fichier téléchargé doit être une image valide.');
                $this->redirect('/etudiants/edit/' . $id);
            }

            $extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            if (!in_array(strtolower($extension), $allowed, true)) {
                FlashHelper::set('error', 'Le format de la photo doit être JPG, PNG ou GIF.');
                $this->redirect('/etudiants/edit/' . $id);
            }

            $photoDir = __DIR__ . '/../../uploads/photos';
            if (!is_dir($photoDir)) {
                mkdir($photoDir, 0755, true);
            }

            $filename = uniqid('student_', true) . '.' . $extension;
            $destination = $photoDir . '/' . $filename;
            move_uploaded_file($_FILES['photo']['tmp_name'], $destination);
            $data['photo'] = $filename;
        }

        $model->update($id, $data);
        $this->logAction($db, 'UPDATE', 'etudiants', $id, ['before' => $etudiant, 'after' => $data]);
        FlashHelper::set('success', 'Dossier mis à jour.');
        $this->redirect('/etudiants/show/' . $id);
    }

    public function delete($id = null): void
    {
        AuthHelper::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/etudiants');
        }

        $id = $this->resolveId($id ?? $_POST['id'] ?? null);
        $db = getDB();
        $model = new Etudiant($db);
        $etudiant = $model->findById($id);

        if (!$etudiant) {
            FlashHelper::set('error', 'Étudiant introuvable.');
            $this->redirect('/etudiants');
        }

        $stmt = $db->prepare('SELECT COUNT(*) FROM notes WHERE etudiant_id = :id');
        $stmt->execute(['id' => $id]);
        $notesCount = (int)$stmt->fetchColumn();

        $stmt = $db->prepare('SELECT COUNT(*) FROM absences WHERE etudiant_id = :id');
        $stmt->execute(['id' => $id]);
        $absencesCount = (int)$stmt->fetchColumn();

        if ($notesCount === 0 && $absencesCount === 0) {
            $model->delete($id);
            FlashHelper::set('success', 'Étudiant supprimé avec succès.');
        } else {
            $db->prepare("UPDATE etudiants SET statut = 'abandon', updated_at = NOW() WHERE id = :id")->execute(['id' => $id]);
            FlashHelper::set('success', 'Le dossier a été marqué comme abandonné car des notes ou absences existent.');
        }

        $this->redirect('/etudiants');
    }

    public function attente(): void
    {
        AuthHelper::requireAuth();

        $db = getDB();
        $pageTitle = 'Inscriptions en attente';
        $inscriptionModel = new Inscription($db);
        $inscriptions = $inscriptionModel->getEnAttente();
        $promotions = $db->query("\n            SELECT p.id, p.libelle, p.filiere_id,\n                   f.libelle AS filiere_libelle,\n                   aa.libelle AS annee_libelle\n            FROM promotions p\n            JOIN filieres f ON f.id = p.filiere_id\n            JOIN annees_academiques aa ON aa.id = p.annee_academique_id\n            ORDER BY f.libelle ASC, p.annee_etude ASC\n        ")->fetchAll();
        $filieres = $db->query('SELECT id, code, libelle FROM filieres WHERE actif = 1 ORDER BY libelle ASC')->fetchAll();

        require __DIR__ . '/../views/etudiants/attente.php';
    }

    public function inscritsAttente(): void
    {
        $this->attente();
    }

    public function validerInscription(): void
    {
        AuthHelper::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/etudiants/attente');
        }

        $inscriptionId = (int)($_POST['inscription_id'] ?? 0);
        $promotionId   = (int)($_POST['promotion_id'] ?? 0);
        $db = getDB();

        if (!$inscriptionId) {
            FlashHelper::set('error', 'Identifiant d\'inscription manquant.');
            $this->redirect('/etudiants/attente');
        }

        $stmt = $db->prepare("\n            SELECT e.*,
                   p.id           AS promotion_id_actuelle,
                   p.filiere_id,
                   f.code         AS filiere_code,
                   f.libelle      AS filiere_libelle,
                   p.libelle      AS promotion_libelle,
                   aa.libelle     AS annee_libelle
            FROM etudiants e
            JOIN promotions p  ON p.id  = e.promotion_id
            JOIN filieres f    ON f.id  = p.filiere_id
            JOIN annees_academiques aa ON aa.id = p.annee_academique_id
            WHERE e.id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $inscriptionId]);
        $inscription = $stmt->fetch();

        if (!$inscription) {
            FlashHelper::set('error', 'Étudiant introuvable.');
            $this->redirect('/etudiants/attente');
        }

        $finalPromotionId = $promotionId > 0
            ? $promotionId
            : (int)$inscription['promotion_id_actuelle'];

        if ($promotionId > 0 && $promotionId !== (int)$inscription['promotion_id_actuelle']) {
            $pStmt = $db->prepare("\n                SELECT f.code AS filiere_code, aa.libelle AS annee_libelle
                FROM promotions p
                JOIN filieres f ON f.id = p.filiere_id
                JOIN annees_academiques aa ON aa.id = p.annee_academique_id
                WHERE p.id = :id
            ");
            $pStmt->execute(['id' => $promotionId]);
            $newPromo = $pStmt->fetch();
            if ($newPromo) {
                $inscription['filiere_code'] = $newPromo['filiere_code'];
                $inscription['annee_libelle'] = $newPromo['annee_libelle'];
            }
        }

        $year = (int)date('Y');
        if (!empty($inscription['annee_libelle'])
            && preg_match('/^(\d{4})/', $inscription['annee_libelle'], $m)) {
            $year = (int)$m[1];
        }

        if (!empty($inscription['matricule']) && strlen($inscription['matricule']) > 5) {
            $matricule = $inscription['matricule'];
        } else {
            $matricule = MatriculeHelper::generer(
                $inscription['filiere_code'],
                (string)$year
            );
        }

        $db->prepare("\n            UPDATE etudiants
            SET statut       = 'actif',
                promotion_id = :promotion_id,
                matricule    = :matricule,
                updated_at   = NOW()
            WHERE id = :id
        ")->execute([
            'promotion_id' => $finalPromotionId,
            'matricule'    => $matricule,
            'id'           => $inscriptionId,
        ]);

        $inscription['matricule']    = $matricule;
        $inscription['promotion_id'] = $finalPromotionId;

        MailHelper::sendConfirmationInscription($inscription);
        $this->logAction($db, 'UPDATE', 'etudiants', $inscriptionId,
            ['statut' => 'actif', 'matricule' => $matricule]);

        FlashHelper::set('success',
            $inscription['prenom'] . ' ' . $inscription['nom']
            . ' validé avec succès. Matricule : ' . $matricule
        );
        $this->redirect('/etudiants/attente');
    }

    public function rejeterInscription(): void
    {
        AuthHelper::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/etudiants/attente');
        }

        $inscriptionId = (int)($_POST['inscription_id'] ?? 0);
        $db = getDB();

        $stmt = $db->prepare('SELECT * FROM etudiants WHERE id = :id AND statut = :statut');
        $stmt->execute(['id' => $inscriptionId, 'statut' => 'en_attente']);
        $inscription = $stmt->fetch();

        if (!$inscription) {
            FlashHelper::set('error', 'Inscription introuvable ou déjà traitée.');
            $this->redirect('/etudiants/attente');
        }

        $db->prepare("UPDATE etudiants SET statut = 'abandon', updated_at = NOW() WHERE id = :id")->execute(['id' => $inscriptionId]);
        MailHelper::sendRejetInscription($inscription);
        $this->logAction($db, 'UPDATE', 'etudiants', $inscriptionId, ['statut' => 'abandon']);

        FlashHelper::set('success', 'Inscription rejetée et email envoyé.');
        $this->redirect('/etudiants/attente');
    }

    private function resolveId($id = null): int
    {
        if ($id !== null && $id !== '') {
            return (int)$id;
        }

        return (int)($_GET['id'] ?? 0);
    }

    private function redirect(string $path): void
    {
        header('Location: ' . BASE_URL . $path);
        exit;
    }

    private function logAction(PDO $db, string $action, string $table, int $targetId, array $details = []): void
    {
        $stmt = $db->prepare('INSERT INTO logs (utilisateur_id, action, table_cible, id_cible, details, ip_address) VALUES (:utilisateur_id, :action, :table_cible, :id_cible, :details, :ip_address)');
        $stmt->execute([
            'utilisateur_id' => $_SESSION['user_id'] ?? null,
            'action' => $action,
            'table_cible' => $table,
            'id_cible' => (string)$targetId,
            'details' => json_encode($details, JSON_UNESCAPED_UNICODE),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }
}
