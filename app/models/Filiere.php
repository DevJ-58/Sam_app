<?php

namespace App\Models;

use PDO;

class Filiere extends Model
{
    protected string $table = 'filieres';
    protected string $primaryKey = 'id';

    public function __construct(PDO $db)
    {
        parent::__construct($db);
    }
}
