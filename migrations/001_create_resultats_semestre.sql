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
