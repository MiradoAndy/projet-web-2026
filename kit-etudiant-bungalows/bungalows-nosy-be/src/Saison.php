<?php
declare(strict_types=1);

namespace Bungalows;

/**
 * R5 : la saison d'une nuit. Une nuit est désignée par la date du soir (AAAA-MM-JJ).
 *
 * Seuls le mois et le jour comptent (« MM-JJ »). Les textes MM-JJ se comparent directement :
 * '07-15' <= '08-01' <= '09-15'. Toutes les bornes sont incluses.
 */
final class Saison
{
    public const HAUTE = 150;     // pourcentage du prix de base
    public const MOYENNE = 120;
    public const BASSE = 100;

    /**
     * Périodes de l'énoncé : [pourcentage, premier jour, dernier jour].
     * La haute saison de fin d'année est coupée en deux périodes (15 → 31 décembre, 1er → 5 janvier)
     * pour que chaque période aille « dans le sens du calendrier ».
     * Tout ce qui n'est pas listé ici est en saison basse.
     */
    private const PERIODES = [
        [self::HAUTE, '07-15', '09-15'],
        [self::HAUTE, '12-15', '12-31'],
        [self::HAUTE, '01-01', '01-05'],
        [self::MOYENNE, '05-01', '07-14'],
        [self::MOYENNE, '09-16', '11-30'],
    ];

    /** Pourcentage de la saison de la nuit : 150, 120 ou 100. */
    public static function coefficient(string $nuit): int
    {
        $jour = substr($nuit, 5); // « MM-JJ »
        foreach (self::PERIODES as [$pourcentage, $debut, $fin]) {
            if ($jour >= $debut && $jour <= $fin) {
                return $pourcentage;
            }
        }
        return self::BASSE;
    }

    public static function estHaute(string $nuit): bool
    {
        return self::coefficient($nuit) === self::HAUTE;
    }

    /** Vrai si AU MOINS UNE nuit de la liste est de haute saison (R7 et R9 testent toutes les nuits). */
    public static function contientHaute(array $nuits): bool
    {
        foreach ($nuits as $nuit) {
            if (self::estHaute($nuit)) {
                return true;
            }
        }
        return false;
    }
}
