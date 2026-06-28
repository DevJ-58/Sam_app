<?php

namespace App\Controllers;

use App\Helpers\AuthHelper;
use App\Helpers\FlashHelper;
use App\Helpers\PdfHelper;

class NoteController
{
    public function index(): void
    {
        AuthHelper::requireAuth();

        $db = getDB();

        $promotions = $db->query(
            'SELECT p.id, p.libelle, p.filiere_id, f.libelle AS filiere_libelle, aa.id AS annee_academique_id, aa.libelle AS annee_libelle
             FROM promotions p
             JOIN filieres f ON p.filiere_id = f.id
             JOIN annees_academiques aa ON p.annee_academique_id = aa.id
             ORDER BY aa.date_debut DESC, f.libelle ASC, p.libelle ASC'
        )->fetchAll();

        $requestedSession = $_GET['session'] ?? 'normale';
        $filters = [
            'promotion_id' => (int)($_GET['promotion_id'] ?? 0),
            'semestre' => (int)($_GET['semestre'] ?? 0),
            'annee_academique_id' => (int)($_GET['annee_academique_id'] ?? 0),
            'session' => in_array($requestedSession, ['normale', 'rattrapage'], true)
                ? $requestedSession : 'normale',
        ];

        $grille = [];
        $stats = [];
        $ues = [];

        if ($filters['promotion_id'] > 0 && $filters['semestre'] > 0 && $filters['annee_academique_id'] > 0) {
            $promotionStmt = $db->prepare(
                'SELECT p.*, f.code AS filiere_code, f.libelle AS filiere_libelle
                 FROM promotions p
                 JOIN filieres f ON p.filiere_id = f.id
                 WHERE p.id = :id LIMIT 1'
            );
            $promotionStmt->execute(['id' => $filters['promotion_id']]);
            $promotion = $promotionStmt->fetch();

            if ($promotion) {
                $studentCountStmt = $db->prepare('SELECT COUNT(*) FROM etudiants WHERE promotion_id = :promotion_id');
                $studentCountStmt->execute(['promotion_id' => $promotion['id']]);
                $studentCount = (int)$studentCountStmt->fetchColumn();

                $uesStmt = $db->prepare(
                    'SELECT u.*, f.libelle AS filiere_libelle, f.code AS filiere_code
                     FROM ues u
                     JOIN filieres f ON u.filiere_id = f.id
                     WHERE u.semestre = :semestre AND u.filiere_id = :filiere_id
                     ORDER BY u.code ASC'
                );
                $uesStmt->execute([
                    'semestre' => $filters['semestre'],
                    'filiere_id' => $promotion['filiere_id'],
                ]);
                $ues = $uesStmt->fetchAll();

                $ueIds = array_column($ues, 'id');
                if (!empty($ueIds)) {
                    $ecStmt = $db->prepare(
                        'SELECT ec.*, ue.id AS ue_id, ue.code AS ue_code, ue.libelle AS ue_libelle, ue.credits_ects AS ue_credits
                         FROM ecs ec
                         JOIN ues ue ON ec.ue_id = ue.id
                         WHERE ue.semestre = :semestre AND ue.filiere_id = :filiere_id
                         ORDER BY ue.code ASC, ec.code ASC'
                    );
                    $ecStmt->execute([
                        'semestre' => $filters['semestre'],
                        'filiere_id' => $promotion['filiere_id'],
                    ]);
                    $ecs = $ecStmt->fetchAll();

                    $ecIds = array_column($ecs, 'id');
                    $noteCounts = [];
                    if (!empty($ecIds)) {
                        $placeholders = implode(',', array_fill(0, count($ecIds), '?'));
                        $countStmt = $db->prepare(
                            "SELECT ec_id, COUNT(*) AS notes_count
                             FROM notes
                             WHERE ec_id IN ($placeholders) AND annee_academique_id = ? AND session = ?
                             GROUP BY ec_id"
                        );
                        $params = array_merge($ecIds, [$filters['annee_academique_id'], $filters['session']]);
                        $countStmt->execute($params);
                        foreach ($countStmt->fetchAll() as $row) {
                            $noteCounts[$row['ec_id']] = (int)$row['notes_count'];
                        }
                    }

                    $nts = [];
                    foreach ($ues as $ue) {
                        $ueId = $ue['id'];
                        $ueEcs = array_filter($ecs, fn($ec) => $ec['ue_id'] === $ueId);
                        $ueTotalNotes = 0;
                        $ueTotalExpected = $studentCount * max(1, count($ueEcs));
                        $rows = [];
                        foreach ($ueEcs as $ec) {
                            $entered = $noteCounts[$ec['id']] ?? 0;
                            $complete = $entered >= $studentCount && $studentCount > 0;
                            $rows[] = [
                                'ec_id' => $ec['id'],
                                'libelle' => $ec['libelle'],
                                'type_cours' => $ec['type_cours'],
                                'coeff' => $ec['coefficient'],
                                'entered' => $entered,
                                'expected' => $studentCount,
                                'status' => $complete ? 'Complet' : ($entered > 0 ? 'En cours' : 'Non commencé'),
                            ];
                            $ueTotalNotes += $entered;
                        }

                        $completed = count($rows) > 0 && array_reduce($rows, fn($carry, $item) => $carry && $item['status'] === 'Complet', true);
                        $nts[] = [
                            'id' => $ueId,
                            'code' => $ue['code'],
                            'libelle' => $ue['libelle'],
                            'credits_ects' => $ue['credits_ects'],
                            'coeff' => $ue['coefficient'],
                            'ec_count' => count($rows),
                            'status' => $completed ? 'Complet' : 'En cours',
                            'rows' => $rows,
                            'notes_entered' => $ueTotalNotes,
                        ];
                    }

                    $totalEcs = count($ecs);
                    $expectedNotes = $studentCount * $totalEcs;
                    $enteredNotes = array_sum(array_column($noteCounts, 'notes_count'));
                    $percentage = $expectedNotes > 0 ? round($enteredNotes / $expectedNotes * 100) : 0;

                    $validatedCountStmt = $db->prepare(
                        'SELECT COUNT(DISTINCT r.etudiant_id) AS validated_count
                         FROM resultats_semestre r
                         JOIN etudiants e ON e.id = r.etudiant_id
                         WHERE e.promotion_id = :promotion_id
                           AND r.semestre = :semestre
                           AND r.annee_academique_id = :annee_id
                           AND r.session = :session
                           AND r.statut IN ("validé", "compensé")'
                    );
                    $validatedCountStmt->execute([
                        'promotion_id' => $promotion['id'],
                        'semestre' => $filters['semestre'],
                        'annee_id' => $filters['annee_academique_id'],
                        'session' => $filters['session'],
                    ]);
                    $validatedCount = (int)$validatedCountStmt->fetchColumn();

                    $grille = $nts;
                    $stats = [
                        'student_count' => $studentCount,
                        'ec_count' => $totalEcs,
                        'percent_notes' => $percentage,
                        'validated_count' => $validatedCount,
                        'expected_notes' => $expectedNotes,
                        'entered_notes' => $enteredNotes,
                    ];
                }
            }
        }

        if (isset($_GET['export']) && $_GET['export'] === 'csv' && !empty($grille)) {
            $filename = sprintf('notes_%s_semestre_%s.csv', $filters['promotion_id'], $filters['semestre']);
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            $output = fopen('php://output', 'w');
            fputcsv($output, ['UE', 'EC', 'Type', 'Coeff', 'Notes saisies', 'Statut']);
            foreach ($grille as $ue) {
                foreach ($ue['rows'] as $row) {
                    fputcsv($output, [
                        $ue['code'] . ' - ' . $ue['libelle'], 
                        $row['libelle'],
                        $row['type_cours'],
                        $row['coeff'],
                        $row['entered'] . '/' . $row['expected'],
                        $row['status'],
                    ]);
                }
            }
            fclose($output);
            exit;
        }

        require __DIR__ . '/../views/notes/index.php';
    }

    public function saisie(): void
    {
        AuthHelper::requireAuth();

        $db = getDB();
        $promotionId = (int)($_GET['promotion_id'] ?? 0);
        $semestre = (int)($_GET['semestre'] ?? 0);
        $ecId = (int)($_GET['ec_id'] ?? 0);
        $anneeId = (int)($_GET['annee_academique_id'] ?? 0);
        $requestedSession = $_GET['session'] ?? 'normale';
        $session = in_array($requestedSession, ['normale', 'rattrapage'], true)
            ? $requestedSession : 'normale';

        if (!$promotionId || !$semestre || !$ecId || !$anneeId) {
            FlashHelper::set('error', 'Les paramètres de saisie sont incomplets.');
            $this->redirect('/notes');
        }

        $studentStmt = $db->prepare('SELECT id, matricule, nom, prenom FROM etudiants WHERE promotion_id = :promotion_id ORDER BY nom ASC, prenom ASC');
        $studentStmt->execute(['promotion_id' => $promotionId]);
        $etudiants = $studentStmt->fetchAll();

        $promotionStmt = $db->prepare('SELECT p.*, f.libelle AS filiere_libelle FROM promotions p JOIN filieres f ON p.filiere_id = f.id WHERE p.id = :id LIMIT 1');
        $promotionStmt->execute(['id' => $promotionId]);
        $promotion = $promotionStmt->fetch();

        $ecStmt = $db->prepare(
            'SELECT ec.*, ue.code AS ue_code, ue.libelle AS ue_libelle, ue.credits_ects, ue.semestre
             FROM ecs ec
             JOIN ues ue ON ec.ue_id = ue.id
             WHERE ec.id = :id
             LIMIT 1'
        );
        $ecStmt->execute(['id' => $ecId]);
        $ec = $ecStmt->fetch();

        if (!$ec) {
            FlashHelper::set('error', 'Module introuvable.');
            $this->redirect('/notes');
        }

        $notes = [];
        if (!empty($etudiants)) {
            $studentIds = array_column($etudiants, 'id');
            $placeholders = implode(', ', array_fill(0, count($studentIds), '?'));
            $notesStmt = $db->prepare(
                'SELECT * FROM notes
                 WHERE ec_id = ?
                   AND annee_academique_id = ?
                   AND etudiant_id IN (' . $placeholders . ')
                   AND session IN ("normale", "rattrapage")'
            );
            $notesStmt->execute(array_merge([$ecId, $anneeId], $studentIds));
            $notes = $notesStmt->fetchAll();
        }

        $noteMap = [];
        foreach ($notes as $note) {
            $noteMap[$note['etudiant_id']][$note['session']] = $note;
        }

        $rows = [];
        foreach ($etudiants as $etudiant) {
            $current = $noteMap[$etudiant['id']][$session] ?? null;
            $old = null;
            if ($session === 'rattrapage') {
                $old = $noteMap[$etudiant['id']]['normale'] ?? null;
            }
            $rows[] = [
                'etudiant' => $etudiant,
                'note' => $current['valeur'] ?? '',
                'observation' => $current['observation'] ?? '',
                'old_note' => $old['valeur'] ?? null,
            ];
        }

        require __DIR__ . '/../views/notes/saisie.php';
    }

    public function store(): void
    {
        AuthHelper::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/notes');
        }

        $db = getDB();
        $promotionId = (int)($_POST['promotion_id'] ?? 0);
        $semestre = (int)($_POST['semestre'] ?? 0);
        $ecId = (int)($_POST['ec_id'] ?? 0);
        $anneeId = (int)($_POST['annee_academique_id'] ?? 0);
        $requestedSession = $_POST['session'] ?? 'normale';
        $session = in_array($requestedSession, ['normale', 'rattrapage'], true)
            ? $requestedSession : 'normale';
        $notes = $_POST['notes'] ?? [];
        $observations = $_POST['observations'] ?? [];

        if (!$promotionId || !$semestre || !$ecId || !$anneeId || !is_array($notes)) {
            FlashHelper::set('error', 'Données invalides pour l’enregistrement des notes.');
            $this->redirect('/notes');
        }

        try {
            $db->beginTransaction();
            $stmt = $db->prepare(
                'INSERT INTO notes (etudiant_id, ec_id, annee_academique_id, session, valeur, observation, saisie_par)
                 VALUES (:etudiant_id, :ec_id, :annee_id, :session, :valeur, :observation, :saisie_par)
                 ON DUPLICATE KEY UPDATE valeur = VALUES(valeur), observation = VALUES(observation), saisie_par = VALUES(saisie_par), updated_at = NOW()'
            );

            foreach ($notes as $etudiantId => $valeur) {
                if ($valeur === '' || $valeur === null) {
                    continue;
                }

                $valeur = str_replace(',', '.', trim($valeur));
                if (!is_numeric($valeur) || $valeur < 0 || $valeur > 20) {
                    throw new \RuntimeException('Toutes les notes doivent être des nombres entre 0 et 20.');
                }

                $observation = trim($observations[$etudiantId] ?? '');
                $stmt->execute([
                    'etudiant_id' => (int)$etudiantId,
                    'ec_id' => $ecId,
                    'annee_id' => $anneeId,
                    'session' => $session,
                    'valeur' => round((float)$valeur, 2),
                    'observation' => $observation !== '' ? $observation : null,
                    'saisie_par' => $_SESSION['user_id'] ?? 1,
                ]);
            }

            $this->recalculCredits($promotionId, $semestre, $anneeId);
            $db->commit();
            FlashHelper::set('success', 'Notes enregistrées avec succès.');
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            FlashHelper::set('error', 'Erreur pendant l’enregistrement des notes : ' . $exception->getMessage());
        }

        $this->redirect(sprintf('/notes?s=%d&promotion_id=%d&semestre=%d&annee_academique_id=%d&session=%s', 1, $promotionId, $semestre, $anneeId, $session));
    }

    public function releve($id): void
    {
        AuthHelper::requireAuth();

        $id = (int)$id;
        $db = getDB();

        $studentStmt = $db->prepare(
            'SELECT e.*, p.libelle AS promotion_libelle, f.libelle AS filiere_libelle, f.code AS filiere_code
             FROM etudiants e
             JOIN promotions p ON e.promotion_id = p.id
             JOIN filieres f ON p.filiere_id = f.id
             WHERE e.id = :id LIMIT 1'
        );
        $studentStmt->execute(['id' => $id]);
        $etudiant = $studentStmt->fetch();

        if (!$etudiant) {
            $this->redirect('/notes');
        }

        $notesStmt = $db->prepare(
            'SELECT n.*, ec.code AS ec_code, ec.libelle AS ec_libelle, ec.coefficient AS ec_coefficient,
                    ec.type_cours AS ec_type, ue.id AS ue_id, ue.code AS ue_code, ue.libelle AS ue_libelle,
                    ue.credits_ects AS ue_credits, ue.seuil_validation AS ue_seuil, ue.semestre,
                    aa.libelle AS annee_libelle
             FROM notes n
             JOIN ecs ec ON n.ec_id = ec.id
             JOIN ues ue ON ec.ue_id = ue.id
             JOIN annees_academiques aa ON n.annee_academique_id = aa.id
             WHERE n.etudiant_id = :id
             ORDER BY n.annee_academique_id DESC, ue.semestre ASC, ue.code ASC, ec.code ASC, n.session ASC'
        );
        $notesStmt->execute(['id' => $id]);
        $notes = $notesStmt->fetchAll();

        $semesters = $this->buildReleveStructure($notes);

        require __DIR__ . '/../views/notes/releve.php';
    }

    public function exportReleve($id): void
    {
        AuthHelper::requireAuth();
        $id = (int)$id;
        $db = getDB();

        $studentStmt = $db->prepare(
            'SELECT e.*, p.libelle AS promotion_libelle, f.libelle AS filiere_libelle, f.code AS filiere_code
             FROM etudiants e
             JOIN promotions p ON e.promotion_id = p.id
             JOIN filieres f ON p.filiere_id = f.id
             WHERE e.id = :id LIMIT 1'
        );
        $studentStmt->execute(['id' => $id]);
        $etudiant = $studentStmt->fetch();

        if (!$etudiant) {
            $this->redirect('/notes');
        }

        $notesStmt = $db->prepare(
            'SELECT n.*, ec.code AS ec_code, ec.libelle AS ec_libelle, ec.coefficient AS ec_coefficient,
                    ec.type_cours AS ec_type, ue.id AS ue_id, ue.code AS ue_code, ue.libelle AS ue_libelle,
                    ue.credits_ects AS ue_credits, ue.seuil_validation AS ue_seuil, ue.semestre,
                    aa.libelle AS annee_libelle
             FROM notes n
             JOIN ecs ec ON n.ec_id = ec.id
             JOIN ues ue ON ec.ue_id = ue.id
             JOIN annees_academiques aa ON n.annee_academique_id = aa.id
             WHERE n.etudiant_id = :id
             ORDER BY n.annee_academique_id DESC, ue.semestre ASC, ue.code ASC, ec.code ASC, n.session ASC'
        );
        $notesStmt->execute(['id' => $id]);
        $notes = $notesStmt->fetchAll();

        $semesters = $this->buildReleveStructure($notes);
        $pdfContent = PdfHelper::genererReleve($etudiant, $semesters);

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="releve_' . strtolower(str_replace(' ', '_', $etudiant['nom'] . '_' . $etudiant['prenom'])) . '.pdf' . '"');
        echo $pdfContent;
        exit;
    }

    public function bulletin($id): void
    {
        AuthHelper::requireAuth();

        $semestre = (int)($_GET['semestre'] ?? 0);
        $anneeId = (int)($_GET['annee_id'] ?? 0);
        $id = (int)$id;

        if (!$semestre || !$anneeId) {
            FlashHelper::set('error', 'Le semestre et l’année doivent être précisés.');
            $this->redirect('/notes');
        }

        $db = getDB();
        $studentStmt = $db->prepare(
            'SELECT e.*, p.libelle AS promotion_libelle, f.libelle AS filiere_libelle, f.code AS filiere_code
             FROM etudiants e
             JOIN promotions p ON e.promotion_id = p.id
             JOIN filieres f ON p.filiere_id = f.id
             WHERE e.id = :id LIMIT 1'
        );
        $studentStmt->execute(['id' => $id]);
        $etudiant = $studentStmt->fetch();

        if (!$etudiant) {
            $this->redirect('/notes');
        }

        $notesStmt = $db->prepare(
            'SELECT n.*, ec.code AS ec_code, ec.libelle AS ec_libelle, ec.coefficient AS ec_coefficient,
                    ec.type_cours AS ec_type, ue.id AS ue_id, ue.code AS ue_code, ue.libelle AS ue_libelle,
                    ue.credits_ects AS ue_credits, ue.seuil_validation AS ue_seuil, ue.semestre,
                    aa.libelle AS annee_libelle
             FROM notes n
             JOIN ecs ec ON n.ec_id = ec.id
             JOIN ues ue ON ec.ue_id = ue.id
             JOIN annees_academiques aa ON n.annee_academique_id = aa.id
             WHERE n.etudiant_id = :id
               AND ue.semestre = :semestre
               AND n.annee_academique_id = :annee_id
             ORDER BY ue.code ASC, ec.code ASC, n.session ASC'
        );
        $notesStmt->execute(['id' => $id, 'semestre' => $semestre, 'annee_id' => $anneeId]);
        $notes = $notesStmt->fetchAll();

        $semesters = $this->buildReleveStructure($notes);
        $activeSemester = $semesters[0] ?? null;

        require __DIR__ . '/../views/notes/bulletin.php';
    }

    private function recalculCredits(int $promotionId, int $semestre, int $anneeId): void
    {
        $db = getDB();

        $promotionStmt = $db->prepare('SELECT * FROM promotions WHERE id = :id LIMIT 1');
        $promotionStmt->execute(['id' => $promotionId]);
        $promotion = $promotionStmt->fetch();

        if (!$promotion) {
            return;
        }

        $studentStmt = $db->prepare('SELECT id FROM etudiants WHERE promotion_id = :promotion_id');
        $studentStmt->execute(['promotion_id' => $promotionId]);
        $students = $studentStmt->fetchAll();
        $studentIds = array_column($students, 'id');

        if (empty($studentIds)) {
            return;
        }

        $ueStmt = $db->prepare('SELECT u.*, ec.id AS ec_id, ec.coefficient, u.credits_ects AS credits_ects, ec.type_cours
            FROM ues u
            JOIN ecs ec ON ec.ue_id = u.id
            WHERE u.semestre = :semestre AND u.filiere_id = :filiere_id
            ORDER BY u.id ASC');
        $ueStmt->execute(['semestre' => $semestre, 'filiere_id' => $promotion['filiere_id']]);
        $ueRows = $ueStmt->fetchAll();

        if (empty($ueRows)) {
            return;
        }

        $ueMap = [];
        foreach ($ueRows as $row) {
            $ueMap[$row['id']]['row'] = $row;
            $ueMap[$row['id']]['ecs'][] = [
                'ec_id' => $row['ec_id'],
                'coefficient' => (float)$row['coefficient'],
                'credits_ects' => (int)$row['credits_ects'],
                'seuil_validation' => (float)$row['seuil_validation'],
            ];
        }

        $ecIds = array_unique(array_column($ueRows, 'ec_id'));
        $placeholders = implode(',', array_fill(0, count($ecIds), '?'));
        $studentPlaceholders = implode(',', array_fill(0, count($studentIds), '?'));
        $params = array_merge($ecIds, $studentIds, [$anneeId]);

        $noteStmt = $db->prepare(
            "SELECT * FROM notes WHERE ec_id IN ($placeholders) AND etudiant_id IN ($studentPlaceholders) AND annee_academique_id = ?"
        );
        $noteStmt->execute($params);
        $allNotes = $noteStmt->fetchAll();

        $noteIndex = [];
        foreach ($allNotes as $note) {
            $noteIndex[$note['etudiant_id']][$note['ec_id']][$note['session']] = $note;
        }

        foreach ($studentIds as $studentId) {
            foreach (['normale', 'rattrapage'] as $session) {
                $totalWeighted = 0.0;
                $totalCoef = 0.0;
                $credits = 0;
                $creditsTotal = 0;
                $anyNote = false;
                $ueResults = [];

                foreach ($ueMap as $ueId => $ueData) {
                    $ue = $ueData['row'];
                    $ueWeighted = 0.0;
                    $ueCoef = 0.0;
                    $ueCredit = 0;
                    $ueValidated = false;
                    $ueAverage = 0.0;
                    $ecCount = 0;

                    foreach ($ueData['ecs'] as $ecData) {
                        $ecCount++;
                        $normal = $noteIndex[$studentId][$ecData['ec_id']]['normale']['valeur'] ?? null;
                        $rattrapage = $noteIndex[$studentId][$ecData['ec_id']]['rattrapage']['valeur'] ?? null;
                        $noteValeur = $normal;
                        if ($session === 'rattrapage') {
                            if ($rattrapage !== null) {
                                $noteValeur = max($normal ?? 0, $rattrapage);
                            }
                        }

                        if ($noteValeur !== null) {
                            $anyNote = true;
                            $ueWeighted += $noteValeur * $ecData['coefficient'];
                            $ueCoef += $ecData['coefficient'];
                        }
                    }

                    if ($ueCoef > 0) {
                        $ueAverage = round($ueWeighted / $ueCoef, 2);
                        $ueValidated = $ueAverage >= (float)$ue['seuil_validation'];
                        $ueCredit = $ueValidated ? (int)$ue['credits_ects'] : 0;
                    }
                    $ueResults[] = [
                        'average' => $ueAverage,
                        'validated' => $ueValidated,
                        'compensable' => $ueAverage >= SEUIL_COMPENSATION,
                        'credits' => $ueCredit,
                        'weight' => $ueWeighted,
                        'coef' => $ueCoef,
                        'seuil' => (float)$ue['seuil_validation'],
                        'credits_ects' => (int)$ue['credits_ects'],
                    ];

                    $totalWeighted += $ueWeighted;
                    $totalCoef += $ueCoef;
                }

                $moyenneSemestre = $totalCoef > 0 ? round($totalWeighted / $totalCoef, 2) : 0.0;
                foreach ($ueResults as $ueResult) {
                    if (!$ueResult['validated'] && $moyenneSemestre >= 10 && $ueResult['compensable']) {
                        $credits += $ueResult['credits_ects'];
                    } else {
                        $credits += $ueResult['credits'];
                    }
                }

                $status = 'en_cours';
                if ($anyNote) {
                    $status = $credits >= CREDITS_PAR_SEMESTRE ? 'validé' : 'ajourné';
                }

                $stmt = $db->prepare(
                    'INSERT INTO resultats_semestre (etudiant_id, semestre, annee_academique_id, session, moyenne_semestre, credits_valides, credits_total, statut)
                     VALUES (:etudiant_id, :semestre, :annee_id, :session, :moyenne_semestre, :credits_valides, :credits_total, :statut)
                     ON DUPLICATE KEY UPDATE moyenne_semestre = VALUES(moyenne_semestre), credits_valides = VALUES(credits_valides), credits_total = VALUES(credits_total), statut = VALUES(statut), updated_at = NOW()'
                );
                $stmt->execute([
                    'etudiant_id' => $studentId,
                    'semestre' => $semestre,
                    'annee_id' => $anneeId,
                    'session' => $session,
                    'moyenne_semestre' => $moyenneSemestre,
                    'credits_valides' => $credits,
                    'credits_total' => $credits,
                    'statut' => $status,
                ]);
            }
        }
    }

    private function buildReleveStructure(array $notes): array
    {
        $semesters = [];
        foreach ($notes as $note) {
            $yearKey = $note['annee_academique_id'];
            $semesterKey = $note['semestre'];
            $key = $yearKey . '-' . $semesterKey;
            if (!isset($semesters[$key])) {
                $semesters[$key] = [
                    'annee_libelle' => $note['annee_libelle'],
                    'semestre' => $semesterKey,
                    'ues' => [],
                    'notes' => [],
                ];
            }
            $semesters[$key]['notes'][] = $note;
        }

        foreach ($semesters as &$semester) {
            $ueMap = [];
            $totalWeighted = 0.0;
            $totalCoef = 0.0;
            $totalCredits = 0;
            $anyNote = false;

            foreach ($semester['notes'] as $note) {
                $ueId = $note['ue_id'];
                if (!isset($ueMap[$ueId])) {
                    $ueMap[$ueId] = [
                        'ue_code' => $note['ue_code'],
                        'ue_libelle' => $note['ue_libelle'],
                        'ue_credits' => (int)$note['ue_credits'],
                        'ue_seuil' => (float)$note['ue_seuil'],
                        'ecs' => [],
                        'sum_weighted' => 0.0,
                        'sum_coef' => 0.0,
                    ];
                }

                $ecKey = $note['ec_id'];
                if (!isset($ueMap[$ueId]['ecs'][$ecKey])) {
                    $ueMap[$ueId]['ecs'][$ecKey] = [
                        'ec_code' => $note['ec_code'],
                        'ec_libelle' => $note['ec_libelle'],
                        'ec_type' => $note['ec_type'],
                        'coefficient' => (float)$note['ec_coefficient'],
                        'notes' => [],
                    ];
                }

                $ueMap[$ueId]['ecs'][$ecKey]['notes'][] = $note;
            }

            foreach ($ueMap as $ueId => &$ue) {
                foreach ($ue['ecs'] as $ec) {
                    $bestNote = null;
                    foreach ($ec['notes'] as $note) {
                        if ($bestNote === null || $note['valeur'] > $bestNote['valeur']) {
                            $bestNote = $note;
                        }
                    }
                    if ($bestNote !== null) {
                        $anyNote = true;
                        $ue['sum_weighted'] += $bestNote['valeur'] * $ec['coefficient'];
                        $ue['sum_coef'] += $ec['coefficient'];
                    }
                }

                $ue['moyenne'] = $ue['sum_coef'] > 0 ? round($ue['sum_weighted'] / $ue['sum_coef'], 2) : 0.0;
                $ue['valide'] = $ue['moyenne'] >= $ue['ue_seuil'];
                $totalWeighted += $ue['sum_weighted'];
                $totalCoef += $ue['sum_coef'];
            }
            unset($ue);

            $semester['moyenne_semestre'] = $totalCoef > 0 ? round($totalWeighted / $totalCoef, 2) : 0.0;
            $semester['credits'] = 0;
            $semester['ues'] = $ueMap;

            foreach ($semester['ues'] as &$ue) {
                $ue['compense'] = false;
                if ($ue['valide']) {
                    $semester['credits'] += $ue['ue_credits'];
                } elseif ($semester['moyenne_semestre'] >= 10 && $ue['moyenne'] >= SEUIL_COMPENSATION) {
                    $ue['compense'] = true;
                    $semester['credits'] += $ue['ue_credits'];
                }
            }
            unset($ue);

            $semester['statut'] = $anyNote
                ? ($semester['credits'] >= CREDITS_PAR_SEMESTRE ? (array_reduce($semester['ues'], fn($carry, $ue) => $carry || ($ue['compense'] ?? false), false) ? 'compensé' : 'validé') : 'ajourné')
                : 'en_cours';
        }
        unset($semester);

        return array_values($semesters);
    }

    private function redirect(string $path): void
    {
        header('Location: ' . BASE_URL . $path);
        exit;
    }
}
