<?php

namespace App\Helpers;

class MatriculeHelper
{
    public static function generer(string $filiere_code, string $annee): string
    {
        $pdo = getDB();
        $pattern = $annee . '-' . strtoupper($filiere_code) . '-%';
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM etudiants WHERE matricule LIKE :pattern");
        $stmt->execute(['pattern' => $pattern]);
        $count = (int)$stmt->fetchColumn();

        $numero = str_pad($count + 1, 4, '0', STR_PAD_LEFT);
        return sprintf('%s-%s-%s', $annee, strtoupper($filiere_code), $numero);
    }

    public static function generate(string $year, string $code): string
    {
        return self::generer($code, $year);
    }
}
