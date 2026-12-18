<?php
declare(strict_types=1);

namespace Bungalows;

/**
 * Calculs d'argent en nombres ENTIERS (ariary). Aucun `float` : 0.1 + 0.2 ne vaut pas exactement 0.3.
 * Tous les arrondis se font ici, à l'ariary le plus proche, 0,5 vers le haut.
 * Les montants sont positifs ou nuls.
 */
final class Argent
{
    /** Division arrondie à l'entier le plus proche (0,5 vers le haut) : diviser(7, 2) = 4. */
    public static function diviser(int $numerateur, int $denominateur): int
    {
        return intdiv(2 * $numerateur + $denominateur, 2 * $denominateur);
    }

    /** Pourcentage d'un montant, arrondi : pourcentage(1332000, 10) = 133200. */
    public static function pourcentage(int $montant, int $pourcent): int
    {
        return self::diviser($montant * $pourcent, 100);
    }

    /** Montant lisible pour la page : 1458000 devient « 1 458 000 Ar ». */
    public static function formater(int $montant): string
    {
        return number_format($montant, 0, ',', ' ') . ' Ar';
    }

    /** Arrondi au millier d'ariary SUPÉRIEUR : 359640 devient 360000, 360000 reste 360000. */
    public static function milliersSuperieur(int $montant): int
    {
        return intdiv($montant + 999, 1000) * 1000;
    }
}
