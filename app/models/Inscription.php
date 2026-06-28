<?php

namespace App\Models;

use PDO;

class Inscription extends Model
{
    protected string $table = 'etudiants';

    public function __construct(PDO $db)
    {
        parent::__construct($db);
    }

    public function getEnAttente(): array
    {
        $stmt = $this->db->prepare("\n            SELECT e.*, p.libelle AS promotion_libelle, p.filiere_id AS filiere_id, f.libelle AS filiere_libelle\n            FROM etudiants e\n            JOIN promotions p ON p.id = e.promotion_id\n            JOIN filieres f ON f.id = p.filiere_id\n            WHERE e.statut = 'en_attente'\n            ORDER BY e.date_inscription DESC\n        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function valider(int $id): bool
    {
        $stmt = $this->db->prepare("\n            UPDATE etudiants SET statut = 'actif', updated_at = NOW() WHERE id = :id\n        ");
        return $stmt->execute(['id' => $id]);
    }

    public function rejeter(int $id): bool
    {
        $stmt = $this->db->prepare("\n            DELETE FROM etudiants WHERE id = :id AND statut = 'en_attente'\n        ");
        return $stmt->execute(['id' => $id]);
    }

    public function emailExiste(string $email, int $excludeId = 0): bool
    {
        $stmt = $this->db->prepare("\n            SELECT COUNT(*) FROM etudiants WHERE email = :email AND id != :id\n        ");
        $stmt->execute(['email' => $email, 'id' => $excludeId]);
        return (int)$stmt->fetchColumn() > 0;
    }
}
