<?php

namespace App\Controllers;

use App\Helpers\AuthHelper;
use PDO;

class DashboardController
{
    public function index(): void
    {
        AuthHelper::requireAuth();

        $pdo = getDB();

        // ============================================================
        // RÉCUPÉRER TOUTES LES STATISTIQUES
        // ============================================================

        // 1. Total étudiants actifs
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM etudiants WHERE statut = 'actif'");
        $stmt->execute();
        $total_etudiants = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

        // 2. Inscriptions ce mois
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as total FROM etudiants 
            WHERE MONTH(date_inscription) = MONTH(NOW()) 
            AND YEAR(date_inscription) = YEAR(NOW())
        ");
        $stmt->execute();
        $total_inscriptions_mois = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

        $inscriptions_attente = (int)$pdo->query("
            SELECT COUNT(*) FROM etudiants WHERE statut = 'en_attente'
        ")->fetchColumn();

        // 3. Taux de réussite
        try {
            $taux_reussite = $pdo->query("
                SELECT ROUND(
                    COUNT(DISTINCT etudiant_id) * 100.0 /
                    NULLIF((SELECT COUNT(*) FROM etudiants WHERE statut='actif'), 0)
                , 1)
                FROM resultats_semestre
                WHERE statut IN ('validé','compensé')
            ")->fetchColumn() ?? 0;
        } catch (\Throwable $e) {
            $taux_reussite = 0;
        }

        // 4. Absences critiques (>3 absences non justifiées)
        $stmt = $pdo->prepare("
            SELECT COUNT(DISTINCT etudiant_id) as total 
            FROM absences 
            WHERE justifiee = 0 
            GROUP BY etudiant_id 
            HAVING COUNT(*) > 3
        ");
        $stmt->execute();
        $etudiants_absences_critiques = count($stmt->fetchAll(PDO::FETCH_ASSOC));

        // 5. Total filières
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM filieres WHERE actif = 1");
        $stmt->execute();
        $total_filieres = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

        // 6. Année académique active
        $stmt = $pdo->prepare("SELECT libelle FROM annees_academiques ORDER BY id DESC LIMIT 1");
        $stmt->execute();
        $annee_active = $stmt->fetch(PDO::FETCH_ASSOC)['libelle'] ?? 'N/A';

        // 7. Répartition par filière
        $stmt = $pdo->prepare("
            SELECT f.libelle, COUNT(e.id) as nombre 
            FROM filieres f 
            LEFT JOIN promotions p ON f.id = p.filiere_id 
            LEFT JOIN etudiants e ON p.id = e.promotion_id 
            WHERE f.actif = 1 
            GROUP BY f.id, f.libelle 
            ORDER BY nombre DESC
        ");
        $stmt->execute();
        $repartition_filieres = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 8. Évolution des inscriptions (6 derniers mois)
        $stmt = $pdo->prepare("
            SELECT 
                DATE_FORMAT(date_inscription, '%m') as mois,
                DATE_FORMAT(date_inscription, '%b') as mois_label,
                COUNT(*) as total 
            FROM etudiants 
            WHERE date_inscription >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY mois 
            ORDER BY mois
        ");
        $stmt->execute();
        $inscriptions_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $mois_inscriptions = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun'];
        $donnees_inscriptions = array_fill(0, 6, 0);
        foreach ($inscriptions_data as $data) {
            $index = (int)$data['mois'] - 1;
            if ($index >= 0 && $index < 6) {
                $donnees_inscriptions[$index] = (int)$data['total'];
            }
        }

        // ============================================================
        // TABLEAU 1 : DERNIÈRES INSCRIPTIONS (5)
        // ============================================================
        $stmt = $pdo->prepare("
            SELECT 
                e.id,
                e.matricule,
                e.nom,
                e.prenom,
                e.date_inscription,
                f.libelle as libelle_filiere
            FROM etudiants e
            LEFT JOIN promotions p ON e.promotion_id = p.id
            LEFT JOIN filieres f ON p.filiere_id = f.id
            ORDER BY e.date_inscription DESC
            LIMIT 5
        ");
        $stmt->execute();
        $etudiants_recents = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // ============================================================
        // TABLEAU 2 : ABSENCES RÉCENTES (5)
        // ============================================================
        $stmt = $pdo->prepare("
            SELECT 
                a.id,
                a.justifiee,
                a.nb_heures as heures_absence,
                e.nom as nom_etudiant,
                e.prenom as prenom_etudiant,
                c.libelle as libelle_ec
            FROM absences a
            JOIN etudiants e ON a.etudiant_id = e.id
            JOIN ecs c ON a.ec_id = c.id
            ORDER BY a.date_absence DESC
            LIMIT 5
        ");
        $stmt->execute();
        $absences_recentes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // ============================================================
        // COMPILER LES STATISTIQUES
        // ============================================================
        $stats = [
            'total_etudiants' => $total_etudiants,
            'total_inscriptions_mois' => $total_inscriptions_mois,
            'inscriptions_attente' => $inscriptions_attente,
            'taux_reussite' => $taux_reussite,
            'etudiants_absences_critiques' => $etudiants_absences_critiques,
            'total_filieres' => $total_filieres,
            'annee_active' => $annee_active,
            'repartition_filieres' => $repartition_filieres,
            'mois_inscriptions' => $mois_inscriptions,
            'donnees_inscriptions' => $donnees_inscriptions
        ];

        // ============================================================
        // CHARGER LA VUE
        // ============================================================
        require_once __DIR__ . '/../views/dashboard/index.php';
    }
}
