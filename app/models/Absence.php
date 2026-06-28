<?php

namespace App\Models;

use PDO;

class Absence extends Model
{
    protected string $table = 'absences';
    protected string $primaryKey = 'id';

    public function __construct(PDO $db)
    {
        parent::__construct($db);
    }

    public function countByEtudiant(int $etudiantId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM {$this->table} WHERE etudiant_id = :etudiant_id");
        $stmt->execute(['etudiant_id' => $etudiantId]);
        $result = $stmt->fetch();

        return $result ? (int)$result['total'] : 0;
    }
}
