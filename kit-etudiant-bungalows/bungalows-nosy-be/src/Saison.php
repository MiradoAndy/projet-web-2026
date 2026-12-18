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

    /** R7 : période de Noël, du 24 décembre au 1er janvier inclus (« MM-JJ »). */
    private const NOEL_DEBUT = '12-24';
    private const NOEL_FIN = '01-01';

    /** R7 : séjour minimal, en nuits. L'exigence la plus forte s'applique. */
    public const NUITS_MINIMUM_NOEL = 5;
    public const NUITS_MINIMUM_HAUTE_SAISON = 3;
    public const NUITS_MINIMUM_DEFAUT = 1;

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

    /** Une nuit de Noël est entre le 24 décembre et le 1er janvier (la période traverse le 31 décembre : « ou »). */
    public static function estNuitDeNoel(string $nuit): bool
    {
        $jour = substr($nuit, 5);
        return $jour >= self::NOEL_DEBUT || $jour <= self::NOEL_FIN;
    }

    /**
     * R7 : séjour minimal pour une liste de nuits. L'exigence la plus forte s'applique :
     * 5 nuits si au moins une nuit de Noël, sinon 3 si au moins une nuit de haute saison, sinon 1.
     */
    public static function sejourMinimal(array $nuits): int
    {
        foreach ($nuits as $nuit) {
            if (self::estNuitDeNoel($nuit)) {
                return self::NUITS_MINIMUM_NOEL;
            }
        }
        return self::contientHaute($nuits) ? self::NUITS_MINIMUM_HAUTE_SAISON : self::NUITS_MINIMUM_DEFAUT;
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
