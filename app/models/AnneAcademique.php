<?php

namespace App\Models;

use PDO;

class AnneAcademique extends Model
{
    protected string $table = 'annees_academiques';
    protected string $primaryKey = 'id';

    public function __construct(PDO $db)
    {
        parent::__construct($db);
    }
}
