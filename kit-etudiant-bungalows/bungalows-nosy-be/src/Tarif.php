<?php
declare(strict_types=1);

namespace Bungalows;

use DateTimeImmutable;

/**
 * R6 : le prix des nuits.
 *
 * prix d'une nuit = prix de base × saison% × week-end% / 10 000, arrondi à l'ariary le plus proche.
 * Les nuits du vendredi et du samedi sont majorées de 20 %, et la majoration se MULTIPLIE avec la saison.
 */
final class Tarif
{
    /** Pourcentage appliqué aux nuits du vendredi et du samedi (120 = +20 %). */
    public const WEEKEND = 120;

    /** Jours de la semaine majorés, au format « N » de PHP : 1 = lundi … 5 = vendredi, 6 = samedi. */
    private const JOURS_WEEKEND = [5, 6];

    /** Prix d'une nuit (la date est celle du soir). */
    public static function prixNuit(int $prixBase, string $nuit): int
    {
        $weekend = self::estWeekend($nuit) ? self::WEEKEND : 100;
        return Argent::diviser($prixBase * Saison::coefficient($nuit) * $weekend, 10000);
    }

    /**
     * Détail nuit par nuit : liste de [nuit, prix], de l'arrivée (incluse) au départ (exclu).
     * À n'appeler qu'avec des dates valides et un séjour de 30 nuits au plus.
     *
     * @return array<int, array{0:string, 1:int}>
     */
    public static function detailNuits(int $prixBase, string $arrivee, string $depart): array
    {
        $detail = [];
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $detail[] = [$nuit, self::prixNuit($prixBase, $nuit)];
        }
        return $detail;
    }

    /** Somme des prix d'un détail de nuits. */
    public static function sousTotal(array $detail): int
    {
        return array_sum(array_column($detail, 1));
    }

    private static function estWeekend(string $nuit): bool
    {
        /** @var DateTimeImmutable $date */
        $date = Dates::lire($nuit);
        return in_array((int) $date->format('N'), self::JOURS_WEEKEND, true);
    }
}
