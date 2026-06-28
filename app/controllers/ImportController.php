<?php

namespace App\Controllers;

use App\Helpers\AuthHelper;
use App\Helpers\FlashHelper;
use App\Helpers\MatriculeHelper;
use App\Helpers\MailHelper;
use PDO;

class ImportController
{
    public function import(): void
    {
        AuthHelper::requireAuth();
        $db = getDB();
        $pageTitle = 'Importer étudiants';
        $promotions = $db->query('SELECT p.id, p.libelle, f.libelle AS filiere_libelle FROM promotions p JOIN filieres f ON p.filiere_id = f.id ORDER BY p.libelle')->fetchAll();
        require __DIR__ . '/../views/etudiants/import.php';
    }

    public function importStore(): void
    {
        AuthHelper::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/etudiants');
        }

        $promotionId = (int)($_POST['promotion_id'] ?? 0);
        if ($promotionId < 1) {
            FlashHelper::set('error', 'Veuillez sélectionner un niveau.');
            $this->redirect('/etudiants');
        }

        if (empty($_FILES['fichier']['tmp_name'])
            && empty($_FILES['file']['tmp_name'])) {
            FlashHelper::set('error', 'Aucun fichier téléchargé.');
            $this->redirect('/etudiants?promotion_id=' . $promotionId);
        }

        // Accepter les deux noms de champ : 'fichier' ou 'file'
        $fileData = !empty($_FILES['fichier']['tmp_name'])
            ? $_FILES['fichier']
            : $_FILES['file'];

        $tmp = $fileData['tmp_name'];
        $ext = strtolower(pathinfo($fileData['name'], PATHINFO_EXTENSION));
        $rows = [];

        if ($ext === 'csv') {
            if (($h = fopen($tmp, 'r')) !== false) {
                // Détecter automatiquement le séparateur ; ou ,
                $firstLine = fgets($h);
                rewind($h);
                $separator = substr_count($firstLine, ';') >= substr_count($firstLine, ',')
                    ? ';' : ',';

                $header = null;
                while (($data = fgetcsv($h, 0, $separator)) !== false) {
                    if (!$header) {
                        // Nettoyer les en-têtes : minuscules + trim + BOM
                        $header = array_map(function($col) {
                            return strtolower(trim(str_replace("\xEF\xBB\xBF", '', $col)));
                        }, $data);
                        continue;
                    }
                    if (count($data) === count($header)) {
                        $rows[] = array_combine($header, $data);
                    }
                }
                fclose($h);
            }
        } elseif (in_array($ext, ['xlsx', 'xls'])) {
            if (!class_exists('PhpOffice\\PhpSpreadsheet\\IOFactory')) {
                FlashHelper::set('error',
                    'Support Excel non disponible. Utilisez un fichier CSV.');
                $this->redirect('/etudiants?promotion_id=' . $promotionId);
            }
            try {
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmp);
                $sheet       = $spreadsheet->getActiveSheet();
                $data        = $sheet->toArray(null, true, true, false);

                if (empty($data)) {
                    FlashHelper::set('error', 'Fichier Excel vide.');
                    $this->redirect('/etudiants?promotion_id=' . $promotionId);
                }

                $header = array_map(function($col) {
                    return strtolower(trim((string)$col));
                }, $data[0]);

                for ($i = 1; $i < count($data); $i++) {
                    if (count($data[$i]) === count($header)) {
                        $row = array_combine($header, $data[$i]);
                        if (!empty($row['nom']) || !empty($row['prenom'])) {
                            $rows[] = $row;
                        }
                    }
                }
            } catch (\Exception $e) {
                FlashHelper::set('error',
                    'Erreur lecture Excel : ' . $e->getMessage());
                $this->redirect('/etudiants?promotion_id=' . $promotionId);
            }
        } else {
            FlashHelper::set('error',
                'Format non supporté. Utilisez .csv, .xlsx ou .xls');
            $this->redirect('/etudiants?promotion_id=' . $promotionId);
        }

        if (empty($rows)) {
            FlashHelper::set('error',
                'Fichier vide ou format de colonnes invalide. '
                . 'Vérifiez que la première ligne contient les en-têtes.');
            $this->redirect('/etudiants?promotion_id=' . $promotionId);
        }

        $db = getDB();

        // Récupérer la promotion avec filiere_code et annee_libelle
        $stmt = $db->prepare("
            SELECT p.*, f.code AS filiere_code,
                   aa.libelle AS annee_libelle
            FROM promotions p
            JOIN filieres f ON f.id = p.filiere_id
            JOIN annees_academiques aa ON aa.id = p.annee_academique_id
            WHERE p.id = :id
        ");
        $stmt->execute(['id' => $promotionId]);
        $promotion = $stmt->fetch();

        if (!$promotion) {
            FlashHelper::set('error', 'Niveau introuvable.');
            $this->redirect('/etudiants');
        }

        // Extraire l'année depuis le libellé académique (ex: "2024-2025" → 2024)
        $year = (int)date('Y');
        if (!empty($promotion['annee_libelle'])
            && preg_match('/^(\d{4})/', $promotion['annee_libelle'], $m)) {
            $year = (int)$m[1];
        }

        $filiereCode = $promotion['filiere_code'] ?? 'ETU';

        // Vérifier unicité email
        $checkEmail = $db->prepare(
            "SELECT COUNT(*) FROM etudiants WHERE email = :email"
        );

        // INSERT avec tous les champs disponibles
        $insert = $db->prepare("
            INSERT INTO etudiants
                (matricule, nom, prenom, date_naissance, lieu_naissance,
                 sexe, email, telephone, nationalite,
                 promotion_id, statut, date_inscription,
                 created_at, updated_at)
            VALUES
                (:matricule, :nom, :prenom, :date_naissance, :lieu_naissance,
                 :sexe, :email, :telephone, :nationalite,
                 :promotion_id, 'actif', CURDATE(), NOW(), NOW())
        ");

        $count  = 0;
        $errors = [];

        foreach ($rows as $i => $row) {
            $ligne  = $i + 2;
            $nom    = trim($row['nom'] ?? '');
            $prenom = trim($row['prenom'] ?? '');
            $email  = trim($row['email'] ?? '');

            // Validation minimale
            if ($nom === '' || $prenom === '') {
                $errors[] = "Ligne $ligne : nom ou prénom manquant.";
                continue;
            }
            if ($email === '') {
                // Générer un email unique si absent
                $email = strtolower(
                    preg_replace('/\s+/', '.', $prenom) . '.'
                    . preg_replace('/\s+/', '.', $nom)
                    . '.' . uniqid()
                    . '@etud.uiya.ci'
                );
            } else {
                // Vérifier unicité
                $checkEmail->execute(['email' => $email]);
                if ((int)$checkEmail->fetchColumn() > 0) {
                    $errors[] = "Ligne $ligne : email déjà utilisé ($email).";
                    continue;
                }
            }

            // Sexe
            $sexe = strtoupper(trim($row['sexe'] ?? 'M'));
            if (!in_array($sexe, ['M', 'F'])) $sexe = 'M';

            // Date naissance
            $dateNaissance = trim($row['date_naissance'] ?? '');
            if (!$dateNaissance || !strtotime($dateNaissance)) {
                $dateNaissance = '2000-01-01';
            }

            $matricule = MatriculeHelper::generer($filiereCode, (string)$year);

            try {
                $insert->execute([
                    'matricule'      => $matricule,
                    'nom'            => $nom,
                    'prenom'         => $prenom,
                    'date_naissance' => $dateNaissance,
                    'lieu_naissance' => trim($row['lieu_naissance'] ?? ''),
                    'sexe'           => $sexe,
                    'email'          => $email,
                    'telephone'      => trim($row['telephone'] ?? ''),
                    'nationalite'    => trim($row['nationalite'] ?? ''),
                    'promotion_id'   => $promotionId,
                ]);
                $count++;
            } catch (\Exception $e) {
                $errors[] = "Ligne $ligne : erreur insertion ($nom $prenom) — "
                          . $e->getMessage();
            }
        }

        // Message résultat
        if ($count > 0) {
            $msg = "$count étudiant(s) importé(s) et activé(s) avec succès.";
            if (!empty($errors)) {
                $msg .= ' ' . count($errors) . ' ligne(s) ignorée(s).';
            }
            FlashHelper::set('success', $msg);
        } else {
            $detail = !empty($errors) ? implode(' | ', array_slice($errors, 0, 3)) : '';
            FlashHelper::set('error',
                'Aucun étudiant importé. ' . $detail);
        }

        // Stocker les erreurs détaillées en session
        if (!empty($errors)) {
            $_SESSION['import_errors'] = $errors;
        }

        $this->redirect('/etudiants?promotion_id=' . $promotionId);
    }

    public function telechargerModele(): void
    {
        AuthHelper::requireAuth();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="modele_etudiants.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['nom','prenom','email']);
        fputcsv($out, ['Dupont','Jean','jean.dupont@example.com']);
        fclose($out);
        exit;
    }

    private function redirect(string $path): void
    {
        header('Location: ' . BASE_URL . $path);
        exit;
    }
}
