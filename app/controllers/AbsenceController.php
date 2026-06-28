<?php

namespace App\Controllers;

use App\Helpers\AuthHelper;
use App\Helpers\FlashHelper;
use App\Helpers\MailHelper;
use App\Models\Absence;
use App\Models\Etudiant;

class AbsenceController
{
    public function index(): void
    {
        AuthHelper::requireAuth();

        $db = getDB();
        $filters = $this->buildFiltersFromRequest();
        $where = [];
        $params = [];

        if ($filters['promotion_id']) {
            $where[] = 'e.promotion_id = :promotion_id';
            $params['promotion_id'] = $filters['promotion_id'];
        }

        if ($filters['ec_id']) {
            $where[] = 'a.ec_id = :ec_id';
            $params['ec_id'] = $filters['ec_id'];
        }

        if ($filters['annee_academique_id']) {
            $where[] = 'a.annee_academique_id = :annee_academique_id';
            $params['annee_academique_id'] = $filters['annee_academique_id'];
        }

        if ($filters['etudiant_id']) {
            $where[] = 'a.etudiant_id = :etudiant_id';
            $params['etudiant_id'] = $filters['etudiant_id'];
        }

        if ($filters['justifiee'] !== null) {
            $where[] = 'a.justifiee = :justifiee';
            $params['justifiee'] = $filters['justifiee'];
        }

        if ($filters['date_debut']) {
            $where[] = 'a.date_absence >= :date_debut';
            $params['date_debut'] = $filters['date_debut'];
        }

        if ($filters['date_fin']) {
            $where[] = 'a.date_absence <= :date_fin';
            $params['date_fin'] = $filters['date_fin'];
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $countStmt = $db->prepare("SELECT COUNT(*) FROM absences a JOIN etudiants e ON e.id = a.etudiant_id $whereSql");
        $countStmt->execute($params);
        $totalRows = (int)$countStmt->fetchColumn();

        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 20;
        $offset = ($page - 1) * $perPage;
        $totalPages = (int)ceil($totalRows / $perPage);

        $sql = "SELECT a.*, e.nom AS etudiant_nom, e.prenom AS etudiant_prenom, e.matricule, p.libelle AS promotion_libelle,
                f.libelle AS filiere_libelle, ec.code AS ec_code, ec.libelle AS ec_libelle,
                u.libelle AS ue_libelle, aa.libelle AS annee_libelle
            FROM absences a
            JOIN etudiants e ON e.id = a.etudiant_id
            JOIN promotions p ON p.id = e.promotion_id
            JOIN filieres f ON f.id = p.filiere_id
            JOIN ecs ec ON ec.id = a.ec_id
            JOIN ues u ON u.id = ec.ue_id
            JOIN annees_academiques aa ON aa.id = a.annee_academique_id
            $whereSql
            ORDER BY a.date_absence DESC
            LIMIT :limit OFFSET :offset";

        $stmt = $db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(":{$key}", $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        $absences = $stmt->fetchAll();

        $stats = $this->loadDashboardStats($db);
        $promotions = $this->getPromotionOptions($db);
        $ecs = $this->getECSOptions($db);
        $annees = $this->getAnneesOptions($db);

        require __DIR__ . '/../views/absences/index.php';
    }

    public function saisie(): void
    {
        AuthHelper::requireAuth();

        $db = getDB();
        $promotionId = (int)($_GET['promotion_id'] ?? 0);
        $ecId = (int)($_GET['ec_id'] ?? 0);

        $etudiantModel = new Etudiant($db);
        $promotions = $this->getPromotionOptions($db);
        $ecs = $this->getECSOptions($db);
        $annees = $this->getAnneesOptions($db);
        $allStudents = $etudiantModel->findAll(['nom' => 'ASC']);
        $promotionStudents = $promotionId ? $this->fetchStudentsByPromotion($db, $promotionId, $ecId) : [];
        $error = null;

        require __DIR__ . '/../views/absences/saisie.php';
    }

    public function store(): void
    {
        AuthHelper::requireAuth();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/absences');
            exit;
        }

        $db = getDB();
        $mode = $_POST['mode'] ?? 'individuel';
        $anneeAcId = (int)($_POST['annee_academique_id'] ?? 0);
        $dateAbsence = $_POST['date_absence'] ?? date('Y-m-d');
        $ecId = (int)($_POST['ec_id'] ?? 0);
        $motif = trim($_POST['motif'] ?? '');
        $justifiee = isset($_POST['justifiee']) ? 1 : 0;
        $saisiePar = $_SESSION['user_id'] ?? 1;

        if ($mode === 'cours') {
            $studentIds = array_map('intval', $_POST['etudiants'] ?? []);
            $nbHeures = (float)($_POST['nb_heures'] ?? 1);

            if (!$ecId || !$anneeAcId || empty($studentIds) || $nbHeures <= 0) {
                FlashHelper::set('error', 'Veuillez compléter le formulaire de déclaration globale d absences.');
                header('Location: ' . BASE_URL . '/absences/saisie');
                exit;
            }

            $insert = $db->prepare('INSERT INTO absences (etudiant_id, ec_id, annee_academique_id, date_absence, nb_heures, motif, justifiee, saisie_par) VALUES (:etudiant_id, :ec_id, :annee_academique_id, :date_absence, :nb_heures, :motif, :justifiee, :saisie_par)');
            $db->beginTransaction();
            foreach ($studentIds as $studentId) {
                $insert->execute([
                    'etudiant_id' => $studentId,
                    'ec_id' => $ecId,
                    'annee_academique_id' => $anneeAcId,
                    'date_absence' => $dateAbsence,
                    'nb_heures' => $nbHeures,
                    'motif' => $motif,
                    'justifiee' => $justifiee,
                    'saisie_par' => $saisiePar,
                ]);
                $this->verifierSeuil($db, $studentId, $ecId, $anneeAcId);
            }
            $db->commit();

            FlashHelper::set('success', 'Absences en groupe enregistrées avec succès.');
            header('Location: ' . BASE_URL . '/absences');
            exit;
        }

        $etudiantId = (int)($_POST['etudiant_id'] ?? 0);
        $nbHeures = (float)($_POST['nb_heures'] ?? 1);

        if (!$etudiantId || !$ecId || !$anneeAcId || $nbHeures <= 0) {
            FlashHelper::set('error', 'Veuillez compléter le formulaire de saisie d absence individuelle.');
            header('Location: ' . BASE_URL . '/absences/saisie');
            exit;
        }

        $existingStmt = $db->prepare('SELECT id FROM absences WHERE etudiant_id = :etudiant_id AND ec_id = :ec_id AND date_absence = :date_absence AND annee_academique_id = :annee_academique_id LIMIT 1');
        $existingStmt->execute([
            'etudiant_id' => $etudiantId,
            'ec_id' => $ecId,
            'date_absence' => $dateAbsence,
            'annee_academique_id' => $anneeAcId,
        ]);
        $existing = $existingStmt->fetch();

        if ($existing) {
            $update = $db->prepare('UPDATE absences SET nb_heures = :nb_heures, motif = :motif, justifiee = :justifiee, saisie_par = :saisie_par WHERE id = :id');
            $update->execute([
                'nb_heures' => $nbHeures,
                'motif' => $motif,
                'justifiee' => $justifiee,
                'saisie_par' => $saisiePar,
                'id' => $existing['id'],
            ]);
        } else {
            $insert = $db->prepare('INSERT INTO absences (etudiant_id, ec_id, annee_academique_id, date_absence, nb_heures, motif, justifiee, saisie_par) VALUES (:etudiant_id, :ec_id, :annee_academique_id, :date_absence, :nb_heures, :motif, :justifiee, :saisie_par)');
            $insert->execute([
                'etudiant_id' => $etudiantId,
                'ec_id' => $ecId,
                'annee_academique_id' => $anneeAcId,
                'date_absence' => $dateAbsence,
                'nb_heures' => $nbHeures,
                'motif' => $motif,
                'justifiee' => $justifiee,
                'saisie_par' => $saisiePar,
            ]);
        }

        $this->verifierSeuil($db, $etudiantId, $ecId, $anneeAcId);
        FlashHelper::set('success', 'Absence enregistrée avec succès.');
        header('Location: ' . BASE_URL . '/absences');
        exit;
    }

    public function edit(int $id): void
    {
        AuthHelper::requireAuth();

        $db = getDB();
        $stmt = $db->prepare('SELECT a.*, e.nom AS etudiant_nom, e.prenom AS etudiant_prenom, e.matricule, ec.code AS ec_code, ec.libelle AS ec_libelle, u.libelle AS ue_libelle, p.libelle AS promotion_libelle, aa.libelle AS annee_libelle FROM absences a JOIN etudiants e ON e.id = a.etudiant_id JOIN ecs ec ON ec.id = a.ec_id JOIN ues u ON u.id = ec.ue_id JOIN promotions p ON p.id = e.promotion_id JOIN annees_academiques aa ON aa.id = a.annee_academique_id WHERE a.id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $absence = $stmt->fetch();

        if (!$absence) {
            FlashHelper::set('error', 'Absence introuvable.');
            header('Location: ' . BASE_URL . '/absences');
            exit;
        }

        require __DIR__ . '/../views/absences/edit.php';
    }

    public function update(): void
    {
        AuthHelper::requireAuth();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/absences');
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        $nbHeures = (float)($_POST['nb_heures'] ?? 1);
        $motif = trim($_POST['motif'] ?? '');
        $justifiee = isset($_POST['justifiee']) ? 1 : 0;

        if (!$id || $nbHeures <= 0) {
            FlashHelper::set('error', 'Données invalides pour la modification.');
            header('Location: ' . BASE_URL . '/absences');
            exit;
        }

        $db = getDB();
        $update = $db->prepare('UPDATE absences SET nb_heures = :nb_heures, motif = :motif, justifiee = :justifiee WHERE id = :id');
        $update->execute(['nb_heures' => $nbHeures, 'motif' => $motif, 'justifiee' => $justifiee, 'id' => $id]);

        error_log(sprintf('Absence #%d modifiée par l utilisateur %s', $id, $_SESSION['user_id'] ?? 'unknown'));
        FlashHelper::set('success', 'Absence mise à jour.');
        header('Location: ' . BASE_URL . '/absences');
        exit;
    }

    public function delete(int $id): void
    {
        AuthHelper::requireAuth();

        $db = getDB();
        $stmt = $db->prepare('DELETE FROM absences WHERE id = :id');
        $stmt->execute(['id' => $id]);

        FlashHelper::set('success', 'Absence supprimée.');
        header('Location: ' . BASE_URL . '/absences');
        exit;
    }

    public function parEtudiant(int $id): void
    {
        AuthHelper::requireAuth();

        $db = getDB();
        $stmt = $db->prepare('SELECT e.*, p.libelle AS promotion_libelle, f.libelle AS filiere_libelle FROM etudiants e JOIN promotions p ON p.id = e.promotion_id JOIN filieres f ON f.id = p.filiere_id WHERE e.id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $etudiant = $stmt->fetch();

        if (!$etudiant) {
            FlashHelper::set('error', 'Étudiant introuvable.');
            header('Location: ' . BASE_URL . '/absences');
            exit;
        }

        $stmt = $db->prepare('SELECT a.*, ec.code AS ec_code, ec.libelle AS ec_libelle, u.libelle AS ue_libelle, ec.volume_horaire FROM absences a JOIN ecs ec ON ec.id = a.ec_id JOIN ues u ON u.id = ec.ue_id WHERE a.etudiant_id = :id ORDER BY a.date_absence DESC');
        $stmt->execute(['id' => $id]);
        $absences = $stmt->fetchAll();

        $summary = ['total_heures' => 0.0, 'justifiees' => 0, 'non_justifiees' => 0, 'ec' => []];
        foreach ($absences as $absence) {
            $summary['total_heures'] += (float)$absence['nb_heures'];
            if ($absence['justifiee']) {
                $summary['justifiees']++;
            } else {
                $summary['non_justifiees']++;
            }
            $ecKey = $absence['ec_id'];
            if (!isset($summary['ec'][$ecKey])) {
                $summary['ec'][$ecKey] = [
                    'code' => $absence['ec_code'],
                    'libelle' => $absence['ec_libelle'],
                    'ue_libelle' => $absence['ue_libelle'],
                    'volume_horaire' => (float)$absence['volume_horaire'],
                    'total_heures' => 0.0,
                ];
            }
            $summary['ec'][$ecKey]['total_heures'] += (float)$absence['nb_heures'];
        }

        $summary['absence_rate'] = $summary['total_heures'] > 0 ? min(100, round($summary['total_heures'] / 120 * 100, 1)) : 0;

        require __DIR__ . '/../views/absences/par_etudiant.php';
    }

    public function exportCsv(): void
    {
        AuthHelper::requireAuth();

        $db = getDB();
        $filters = $this->buildFiltersFromRequest();
        $where = [];
        $params = [];

        if ($filters['promotion_id']) {
            $where[] = 'e.promotion_id = :promotion_id';
            $params['promotion_id'] = $filters['promotion_id'];
        }
        if ($filters['ec_id']) {
            $where[] = 'a.ec_id = :ec_id';
            $params['ec_id'] = $filters['ec_id'];
        }
        if ($filters['annee_academique_id']) {
            $where[] = 'a.annee_academique_id = :annee_academique_id';
            $params['annee_academique_id'] = $filters['annee_academique_id'];
        }
        if ($filters['etudiant_id']) {
            $where[] = 'a.etudiant_id = :etudiant_id';
            $params['etudiant_id'] = $filters['etudiant_id'];
        }
        if ($filters['justifiee'] !== null) {
            $where[] = 'a.justifiee = :justifiee';
            $params['justifiee'] = $filters['justifiee'];
        }
        if ($filters['date_debut']) {
            $where[] = 'a.date_absence >= :date_debut';
            $params['date_debut'] = $filters['date_debut'];
        }
        if ($filters['date_fin']) {
            $where[] = 'a.date_absence <= :date_fin';
            $params['date_fin'] = $filters['date_fin'];
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $stmt = $db->prepare("SELECT a.date_absence, e.matricule, e.nom, e.prenom, p.libelle AS promotion, f.libelle AS filiere, ec.code AS ec_code, ec.libelle AS ec_libelle, u.libelle AS ue_libelle, a.nb_heures, CASE WHEN a.justifiee = 1 THEN 'Oui' ELSE 'Non' END AS justifiee, a.motif FROM absences a JOIN etudiants e ON e.id = a.etudiant_id JOIN promotions p ON p.id = e.promotion_id JOIN filieres f ON f.id = p.filiere_id JOIN ecs ec ON ec.id = a.ec_id JOIN ues u ON u.id = ec.ue_id $whereSql ORDER BY a.date_absence DESC");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="absences_export_' . date('Ymd_His') . '.csv"');
        $output = fopen('php://output', 'w');
        fputs($output, "\xEF\xBB\xBF");
        fputcsv($output, ['Date', 'Matricule', 'Nom', 'Prénom', 'Promotion', 'Filière', 'EC', 'UE', 'Heures', 'Justifiée', 'Motif']);
        foreach ($rows as $row) {
            fputcsv($output, [$row['date_absence'], $row['matricule'], $row['nom'], $row['prenom'], $row['promotion'], $row['filiere'], $row['ec_code'] . ' - ' . $row['ec_libelle'], $row['ue_libelle'], $row['nb_heures'], $row['justifiee'], $row['motif']]);
        }
        fclose($output);
        exit;
    }

    public function getEtudiantsByPromotion(): void
    {
        AuthHelper::requireAuth();
        $db = getDB();
        $promotionId = (int)($_GET['promotion_id'] ?? 0);
        $ecId = (int)($_GET['ec_id'] ?? 0);

        $stmt = $db->prepare('SELECT e.id, e.matricule, e.nom, e.prenom FROM etudiants e WHERE e.promotion_id = :promotion_id ORDER BY e.nom, e.prenom');
        $stmt->execute(['promotion_id' => $promotionId]);
        $students = $stmt->fetchAll();

        if ($ecId && $promotionId) {
            $hoursStmt = $db->prepare('SELECT a.etudiant_id, SUM(a.nb_heures) AS total_heures FROM absences a JOIN etudiants e ON e.id = a.etudiant_id WHERE a.ec_id = :ec_id AND e.promotion_id = :promotion_id GROUP BY a.etudiant_id');
            $hoursStmt->execute(['ec_id' => $ecId, 'promotion_id' => $promotionId]);
            $totals = [];
            foreach ($hoursStmt->fetchAll() as $row) {
                $totals[$row['etudiant_id']] = (float)$row['total_heures'];
            }
        } else {
            $totals = [];
        }

        $payload = array_map(function ($student) use ($totals) {
            return [
                'id' => $student['id'],
                'matricule' => $student['matricule'],
                'nom' => $student['nom'],
                'prenom' => $student['prenom'],
                'total_heures' => $totals[$student['id']] ?? 0,
            ];
        }, $students);

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload);
        exit;
    }

    private function buildFiltersFromRequest(): array
    {
        return [
            'promotion_id' => (int)($_GET['promotion_id'] ?? 0),
            'annee_academique_id' => (int)($_GET['annee_academique_id'] ?? 0),
            'ec_id' => (int)($_GET['ec_id'] ?? 0),
            'etudiant_id' => (int)($_GET['etudiant_id'] ?? 0),
            'justifiee' => isset($_GET['justifiee']) && $_GET['justifiee'] !== '' ? (int)$_GET['justifiee'] : null,
            'date_debut' => $_GET['date_debut'] ?? '',
            'date_fin' => $_GET['date_fin'] ?? '',
        ];
    }

    private function loadDashboardStats($db): array
    {
        $today = date('Y-m-d');
        $currentStart = date('Y-m-01');
        $currentEnd = date('Y-m-t');

        $stmt = $db->prepare('SELECT COUNT(*) FROM absences WHERE date_absence = :today');
        $stmt->execute(['today' => $today]);
        $totalDay = (int)$stmt->fetchColumn();

        $stmt = $db->prepare('SELECT COUNT(DISTINCT etudiant_id) FROM absences WHERE alerte_envoyee = 1');
        $stmt->execute();
        $alerts = (int)$stmt->fetchColumn();

        $stmt = $db->prepare('SELECT SUM(nb_heures) FROM absences WHERE date_absence BETWEEN :start AND :end');
        $stmt->execute(['start' => $currentStart, 'end' => $currentEnd]);
        $totalHours = (float)$stmt->fetchColumn();

        $studentCount = (int)$db->query('SELECT COUNT(*) FROM etudiants')->fetchColumn();
        $potentialMonthly = max(1, $studentCount * 20);
        $absenceRate = min(100, round($totalHours / $potentialMonthly * 100, 1));

        return [
            'absences_auj' => $totalDay,
            'etudiants_alertes' => $alerts,
            'heures_mois' => $totalHours,
            'taux_global' => $absenceRate,
        ];
    }

    private function getPromotionOptions($db): array
    {
        $stmt = $db->prepare('SELECT p.id, p.libelle, f.libelle AS filiere_libelle FROM promotions p JOIN filieres f ON f.id = p.filiere_id ORDER BY p.libelle');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    private function getECSOptions($db): array
    {
        $stmt = $db->prepare('SELECT ec.id, ec.code, ec.libelle, u.libelle AS ue_libelle FROM ecs ec JOIN ues u ON u.id = ec.ue_id ORDER BY ec.code');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    private function getAnneesOptions($db): array
    {
        $stmt = $db->prepare('SELECT id, libelle FROM annees_academiques ORDER BY libelle DESC');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    private function fetchStudentsByPromotion($db, int $promotionId, int $ecId): array
    {
        $sql = 'SELECT e.id, e.matricule, e.nom, e.prenom FROM etudiants e WHERE e.promotion_id = :promotion_id ORDER BY e.nom, e.prenom';
        $stmt = $db->prepare($sql);
        $stmt->execute(['promotion_id' => $promotionId]);
        $students = $stmt->fetchAll();

        if ($ecId) {
            $hoursStmt = $db->prepare('SELECT a.etudiant_id, SUM(a.nb_heures) AS total_heures FROM absences a WHERE a.ec_id = :ec_id GROUP BY a.etudiant_id');
            $hoursStmt->execute(['ec_id' => $ecId]);
            $totals = [];
            foreach ($hoursStmt->fetchAll() as $row) {
                $totals[$row['etudiant_id']] = (float)$row['total_heures'];
            }
            foreach ($students as &$student) {
                $student['total_heures'] = $totals[$student['id']] ?? 0;
            }
            unset($student);
        } else {
            foreach ($students as &$student) {
                $student['total_heures'] = 0;
            }
            unset($student);
        }

        return $students;
    }

    private function getAbsenceAlerteThreshold($db): int
    {
        $stmt = $db->prepare('SELECT valeur FROM parametres WHERE cle = :cle LIMIT 1');
        $stmt->execute(['cle' => 'seuil_absence_alerte']);
        $value = $stmt->fetchColumn();

        return max(1, (int)($value ?: SEUIL_ABSENCE_ALERTE));
    }

    private function verifierSeuil($db, int $etudiantId, int $ecId, int $anneeId): void
    {
        $stmt = $db->prepare('SELECT SUM(nb_heures) FROM absences WHERE etudiant_id = :etudiant_id AND ec_id = :ec_id AND annee_academique_id = :annee_academique_id');
        $stmt->execute(['etudiant_id' => $etudiantId, 'ec_id' => $ecId, 'annee_academique_id' => $anneeId]);
        $totalHeures = (float)$stmt->fetchColumn();
        $threshold = $this->getAbsenceAlerteThreshold($db);

        if ($totalHeures < $threshold) {
            return;
        }

        $update = $db->prepare('UPDATE absences SET alerte_envoyee = 1 WHERE etudiant_id = :etudiant_id AND ec_id = :ec_id AND annee_academique_id = :annee_academique_id AND alerte_envoyee = 0');
        $update->execute(['etudiant_id' => $etudiantId, 'ec_id' => $ecId, 'annee_academique_id' => $anneeId]);

        if ($update->rowCount() === 0) {
            return;
        }

        $etudiantModel = new Etudiant($db);
        $etudiant = $etudiantModel->findById($etudiantId);
        if (!$etudiant || empty($etudiant['email'])) {
            return;
        }

        $stmt = $db->prepare('SELECT ec.code, ec.libelle FROM ecs ec WHERE ec.id = :ec_id LIMIT 1');
        $stmt->execute(['ec_id' => $ecId]);
        $ec = $stmt->fetch();

        MailHelper::sendAlerteAbsence([
            'email' => $etudiant['email'],
            'prenom' => $etudiant['prenom'] ?? '',
            'nom' => $etudiant['nom'] ?? '',
            'matricule' => $etudiant['matricule'] ?? '',
            'ec_code' => $ec['code'] ?? '',
            'ec_libelle' => $ec['libelle'] ?? '',
            'total_heures' => $totalHeures,
            'threshold' => $threshold,
        ]);
    }
}
