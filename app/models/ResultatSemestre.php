<?php

namespace App\Models;

use PDO;

class ResultatSemestre extends Model
{
    protected string $table = 'resultats_semestre';
    protected string $primaryKey = 'id';

    public function __construct(PDO $db)
    {
        parent::__construct($db);
    }
}
