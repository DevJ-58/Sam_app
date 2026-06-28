<?php

namespace App\Models;

use PDO;

class EC extends Model
{
    protected string $table = 'ecs';
    protected string $primaryKey = 'id';

    public function __construct(PDO $db)
    {
        parent::__construct($db);
    }
}
