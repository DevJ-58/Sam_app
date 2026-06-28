<?php

namespace App\Models;

use PDO;

class Etudiant extends Model
{
    protected string $table = 'etudiants';
    protected string $primaryKey = 'id';

    public function __construct(PDO $db)
    {
        parent::__construct($db);
    }

    public function findByMatricule(string $matricule): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE matricule = :matricule LIMIT 1");
        $stmt->execute(['matricule' => $matricule]);
        $result = $stmt->fetch();

        return $result === false ? null : $result;
    }
}
