<?php

namespace App\Models;

use PDO;

class Note extends Model
{
    protected string $table = 'notes';
    protected string $primaryKey = 'id';

    public function __construct(PDO $db)
    {
        parent::__construct($db);
    }

    public function findByEtudiant(int $etudiantId): array
    {
        return $this->find(['etudiant_id' => $etudiantId]);
    }
}
