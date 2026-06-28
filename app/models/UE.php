<?php

namespace App\Models;

use PDO;

class UE extends Model
{
    protected string $table = 'ues';
    protected string $primaryKey = 'id';

    public function __construct(PDO $db)
    {
        parent::__construct($db);
    }
}
