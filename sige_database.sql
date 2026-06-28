-- ============================================================
--  SIGE — Système de Gestion des Étudiants
--  Base de données MySQL
--  Version 1.0 | 2024-2025
-- ============================================================

CREATE DATABASE IF NOT EXISTS sige CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sige;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1. UTILISATEURS (administrateurs du système)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS utilisateurs (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom             VARCHAR(100)        NOT NULL,
    prenom          VARCHAR(100)        NOT NULL,
    login           VARCHAR(60)         NOT NULL UNIQUE,
    email           VARCHAR(150)        NOT NULL UNIQUE,
    mot_de_passe    VARCHAR(255)        NOT NULL,          -- bcrypt
    role            ENUM('admin','superadmin') NOT NULL DEFAULT 'admin',
    actif           TINYINT(1)          NOT NULL DEFAULT 1,
    derniere_connexion DATETIME         NULL,
    created_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. ANNÉES ACADÉMIQUES
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS annees_academiques (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    libelle         VARCHAR(20)         NOT NULL UNIQUE,   -- ex: 2024-2025
    date_debut      DATE                NOT NULL,
    date_fin        DATE                NOT NULL,
    active          TINYINT(1)          NOT NULL DEFAULT 0,
    created_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. FILIÈRES
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS filieres (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code            VARCHAR(20)         NOT NULL UNIQUE,   -- ex: INFO-L, MATH-M
    libelle         VARCHAR(150)        NOT NULL,
    niveau          ENUM('Licence','Master') NOT NULL,
    duree_annees    TINYINT UNSIGNED    NOT NULL,          -- 3 pour Licence, 2 pour Master
    actif           TINYINT(1)          NOT NULL DEFAULT 1,
    created_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. PROMOTIONS (cohorte = filière + année académique + niveau)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS promotions (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    libelle         VARCHAR(100)        NOT NULL,          -- ex: L1-INFO-2024
    filiere_id      INT UNSIGNED        NOT NULL,
    annee_academique_id INT UNSIGNED    NOT NULL,
    annee_etude     TINYINT UNSIGNED    NOT NULL,          -- 1, 2, 3 (Licence) ou 1, 2 (Master)
    semestre_courant TINYINT UNSIGNED   NOT NULL DEFAULT 1,
    created_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_promo_filiere FOREIGN KEY (filiere_id)
        REFERENCES filieres(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_promo_annee FOREIGN KEY (annee_academique_id)
        REFERENCES annees_academiques(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT uq_niveau_filiere_annee UNIQUE (filiere_id, annee_academique_id, libelle)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. ÉTUDIANTS
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS etudiants (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    matricule       VARCHAR(20)         NOT NULL UNIQUE,   -- ex: 2024-INFO-0001
    nom             VARCHAR(100)        NOT NULL,
    prenom          VARCHAR(100)        NOT NULL,
    date_naissance  DATE                NOT NULL,
    lieu_naissance  VARCHAR(100)        NULL,
    sexe            ENUM('M','F')       NOT NULL,
    nationalite     VARCHAR(80)         NULL,
    email           VARCHAR(150)        NOT NULL UNIQUE,
    telephone       VARCHAR(20)         NULL,
    adresse         TEXT                NULL,
    photo           VARCHAR(255)        NULL,              -- chemin fichier
    promotion_id    INT UNSIGNED        NOT NULL,
    statut          ENUM('en_attente','actif','suspendu','diplome','abandon') NOT NULL DEFAULT 'en_attente',
    date_inscription DATE               NOT NULL,
    created_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_etud_promotion FOREIGN KEY (promotion_id)
        REFERENCES promotions(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. UNITÉS D'ENSEIGNEMENT (UE)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ues (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code            VARCHAR(20)         NOT NULL UNIQUE,   -- ex: UE-INFO-S1-01
    libelle         VARCHAR(150)        NOT NULL,
    credits_ects    TINYINT UNSIGNED    NOT NULL,          -- ex: 6
    coefficient     DECIMAL(4,2)        NOT NULL DEFAULT 1.00,
    semestre        TINYINT UNSIGNED    NOT NULL,          -- 1 à 10
    filiere_id      INT UNSIGNED        NOT NULL,
    seuil_validation DECIMAL(4,2)       NOT NULL DEFAULT 10.00, -- note minimale pour valider
    created_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ue_filiere FOREIGN KEY (filiere_id)
        REFERENCES filieres(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. ÉLÉMENTS CONSTITUTIFS (EC / matières)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ecs (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code            VARCHAR(20)         NOT NULL UNIQUE,   -- ex: EC-INFO-S1-01-CM
    libelle         VARCHAR(150)        NOT NULL,
    type_cours      ENUM('CM','TD','TP','Stage','Projet') NOT NULL DEFAULT 'CM',
    coefficient     DECIMAL(4,2)        NOT NULL DEFAULT 1.00,
    volume_horaire  SMALLINT UNSIGNED   NOT NULL DEFAULT 0, -- heures totales du cours
    ue_id           INT UNSIGNED        NOT NULL,
    created_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ec_ue FOREIGN KEY (ue_id)
        REFERENCES ues(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 8. NOTES
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notes (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    etudiant_id     INT UNSIGNED        NOT NULL,
    ec_id           INT UNSIGNED        NOT NULL,
    annee_academique_id INT UNSIGNED    NOT NULL,
    session         ENUM('normale','rattrapage') NOT NULL DEFAULT 'normale',
    valeur          DECIMAL(5,2)        NOT NULL,          -- 0.00 à 20.00
    observation     VARCHAR(255)        NULL,
    saisie_par      INT UNSIGNED        NOT NULL,          -- utilisateur_id
    date_saisie     DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_note UNIQUE (etudiant_id, ec_id, annee_academique_id, session),
    CONSTRAINT fk_note_etud FOREIGN KEY (etudiant_id)
        REFERENCES etudiants(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_note_ec FOREIGN KEY (ec_id)
        REFERENCES ecs(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_note_annee FOREIGN KEY (annee_academique_id)
        REFERENCES annees_academiques(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_note_user FOREIGN KEY (saisie_par)
        REFERENCES utilisateurs(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_note_valeur CHECK (valeur >= 0 AND valeur <= 20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS resultats_semestre (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    etudiant_id         INT UNSIGNED NOT NULL,
    semestre            TINYINT UNSIGNED NOT NULL,
    annee_academique_id INT UNSIGNED NOT NULL,
    session             ENUM('normale','rattrapage') NOT NULL DEFAULT 'normale',
    moyenne_semestre    DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    credits_valides     TINYINT UNSIGNED NOT NULL DEFAULT 0,
    credits_total       TINYINT UNSIGNED NOT NULL DEFAULT 0,
    statut              ENUM('en_cours','validé','ajourné','compensé') DEFAULT 'en_cours',
    updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                        ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_resultat UNIQUE (etudiant_id, semestre, annee_academique_id, session),
    CONSTRAINT fk_res_etud FOREIGN KEY (etudiant_id)
        REFERENCES etudiants(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_res_annee FOREIGN KEY (annee_academique_id)
        REFERENCES annees_academiques(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 9. ABSENCES
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS absences (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    etudiant_id     INT UNSIGNED        NOT NULL,
    ec_id           INT UNSIGNED        NOT NULL,
    annee_academique_id INT UNSIGNED    NOT NULL,
    date_absence    DATE                NOT NULL,
    nb_heures       DECIMAL(4,2)        NOT NULL DEFAULT 1.00,
    justifiee       TINYINT(1)          NOT NULL DEFAULT 0,
    motif           VARCHAR(255)        NULL,
    alerte_envoyee  TINYINT(1)          NOT NULL DEFAULT 0,
    saisie_par      INT UNSIGNED        NOT NULL,
    created_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_abs_etud FOREIGN KEY (etudiant_id)
        REFERENCES etudiants(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_abs_ec FOREIGN KEY (ec_id)
        REFERENCES ecs(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_abs_annee FOREIGN KEY (annee_academique_id)
        REFERENCES annees_academiques(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_abs_user FOREIGN KEY (saisie_par)
        REFERENCES utilisateurs(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 10. PARAMÈTRES SYSTÈME (seuils, config globale)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS parametres (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cle             VARCHAR(80)         NOT NULL UNIQUE,
    valeur          VARCHAR(255)        NOT NULL,
    description     VARCHAR(255)        NULL,
    updated_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 11. JOURNAL D'AUDIT (logs)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS logs (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id  INT UNSIGNED        NULL,              -- NULL si action système
    action          VARCHAR(60)         NOT NULL,          -- CREATE, UPDATE, DELETE, LOGIN...
    table_cible     VARCHAR(60)         NOT NULL,
    id_cible        VARCHAR(40)         NULL,              -- id de l'enregistrement affecté
    details         JSON                NULL,              -- diff avant/après (optionnel)
    ip_address      VARCHAR(45)         NULL,
    created_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_log_user FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateurs(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DONNÉES INITIALES
-- ============================================================

-- Paramètres système par défaut
INSERT INTO parametres (cle, valeur, description) VALUES
('credits_par_semestre',    '30',   'Nombre de crédits ECTS requis par semestre'),
('seuil_compensation',      '8',    'Note minimale pour bénéficier de la compensation entre UE'),
('seuil_absence_alerte',    '3',    'Nombre d heures d absence avant envoi d alerte email'),
('email_expediteur',        'noreply@universite.ci', 'Adresse email expéditrice des notifications'),
('nom_universite',          'Université Privée',     'Nom de l etablissement'),
('smtp_host',               'smtp.universite.ci',    'Hôte SMTP pour l envoi des emails'),
('smtp_port',               '587',                   'Port SMTP'),
('smtp_auth',               '1',                     'Authentification SMTP activée (1=oui)');

-- Année académique initiale
INSERT INTO annees_academiques (libelle, date_debut, date_fin, active) VALUES
('2024-2025', '2024-10-01', '2025-07-31', 1);

-- Compte superadmin par défaut (mot de passe : Admin@2025 — à changer impérativement)
INSERT INTO utilisateurs (nom, prenom, login, email, mot_de_passe, role) VALUES
('Administrateur', 'Système', 'admin', 'admin@universite.ci',
 '$2y$12$FEGrDQcTmIbTTHMREGE.TO.ImrnJfaDwjaZwRD9E42oF.51BhVuVC', 'superadmin');

SET FOREIGN_KEY_CHECKS = 1;

ALTER TABLE etudiants MODIFY COLUMN statut 
ENUM('en_attente','actif','suspendu','diplome','abandon') 
NOT NULL DEFAULT 'en_attente';

-- ============================================================
-- VUES UTILES
-- ============================================================

-- Vue : résumé des absences par étudiant et par EC
CREATE OR REPLACE VIEW v_absences_resume AS
SELECT
    e.matricule,
    CONCAT(e.nom, ' ', e.prenom)   AS etudiant,
    ec.libelle                      AS cours,
    aa.libelle                      AS annee,
    SUM(a.nb_heures)                AS total_heures_absence,
    SUM(CASE WHEN a.justifiee = 1 THEN a.nb_heures ELSE 0 END) AS heures_justifiees,
    SUM(CASE WHEN a.justifiee = 0 THEN a.nb_heures ELSE 0 END) AS heures_injustifiees,
    ec.volume_horaire,
    ROUND(SUM(a.nb_heures) / NULLIF(ec.volume_horaire, 0) * 100, 2) AS taux_absenteisme
FROM absences a
JOIN etudiants e      ON e.id = a.etudiant_id
JOIN ecs ec           ON ec.id = a.ec_id
JOIN annees_academiques aa ON aa.id = a.annee_academique_id
GROUP BY e.id, ec.id, aa.id;

-- Vue : moyennes par UE et crédits ECTS acquis
CREATE OR REPLACE VIEW v_moyennes_ue AS
SELECT
    e.matricule,
    CONCAT(e.nom, ' ', e.prenom)   AS etudiant,
    ue.code                         AS code_ue,
    ue.libelle                      AS ue,
    ue.semestre,
    ue.credits_ects,
    aa.libelle                      AS annee,
    n.session,
    ROUND(
        SUM(n.valeur * ec.coefficient) / NULLIF(SUM(ec.coefficient), 0)
    , 2)                            AS moyenne_ue,
    CASE
        WHEN ROUND(SUM(n.valeur * ec.coefficient) / NULLIF(SUM(ec.coefficient), 0), 2) >= ue.seuil_validation
        THEN ue.credits_ects ELSE 0
    END                             AS credits_acquis
FROM notes n
JOIN etudiants e  ON e.id = n.etudiant_id
JOIN ecs ec       ON ec.id = n.ec_id
JOIN ues ue       ON ue.id = ec.ue_id
JOIN annees_academiques aa ON aa.id = n.annee_academique_id
GROUP BY e.id, ue.id, aa.id, n.session;

-- Vue : total crédits ECTS par étudiant et par semestre
CREATE OR REPLACE VIEW v_credits_semestre AS
SELECT
    matricule,
    etudiant,
    semestre,
    annee,
    session,
    SUM(credits_acquis)             AS credits_valides,
    SUM(credits_ects)               AS credits_total
FROM v_moyennes_ue
GROUP BY matricule, semestre, annee, session;

