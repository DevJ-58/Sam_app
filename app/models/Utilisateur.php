<?php

namespace App\Models;

use PDO;

class Utilisateur extends Model
{
    protected string $table = 'utilisateurs';
    protected string $primaryKey = 'id';

    public function __construct(PDO $db)
    {
        parent::__construct($db);
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        $result = $stmt->fetch();

        return $result === false ? null : $result;
    }
}
