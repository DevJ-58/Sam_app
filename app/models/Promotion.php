<?php

namespace App\Models;

use PDO;

class Promotion extends Model
{
    protected string $table = 'promotions';
    protected string $primaryKey = 'id';

    public function __construct(PDO $db)
    {
        parent::__construct($db);
    }
}
