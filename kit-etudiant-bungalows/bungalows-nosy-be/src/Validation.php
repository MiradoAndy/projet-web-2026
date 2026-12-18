<?php
declare(strict_types=1);

namespace Bungalows;

/**
 * Contrôle d'une demande de séjour (R1, R3, R4).
 *
 * Chaque méthode renvoie une liste de refus (textes). Une liste vide veut dire « rien à redire ».
 * La date du jour est toujours un paramètre : aucun date() n'est lu ici.
 */
final class Validation
{
    /** R4 : durée maximale d'un séjour. */
    public const NUITS_MAXIMUM = 30;

    /**
     * Toutes les validations, dans l'ordre de l'énoncé (§ 2.4).
     * - Une date invalide donne SEUL ce refus.
     * - Les refus de durée, d'adulte et de capacité s'affichent ensemble.
     *
     * @param array $demande champs du formulaire (voir demande() dans public/index.php)
     * @param array|null $bungalow ligne de la table bungalow, ou null si le numéro est inconnu
     * @return string[]
     */
    public static function erreurs(array $demande, ?array $bungalow, string $jour): array
    {
        if ($bungalow === null) {
            return ['Ce bungalow n\'existe pas.'];
        }

        // Une date mal écrite : seul ce refus s'affiche.
        $illisibles = self::erreursFormat($demande['arrivee'], $demande['depart'], $jour);
        if ($illisibles !== []) {
            return $illisibles;
        }

        // Les dates sont réelles : on peut compter les nuits sans risque.
        return array_merge(
            self::erreursPeriode($demande['arrivee'], $demande['depart'], $jour),
            self::erreursDuree($demande['arrivee'], $demande['depart']),
            self::erreursOccupants($demande['adultes'], $demande['enfants'], (int) $bungalow['capacite'])
        );
    }

    /**
     * R4 : un séjour dure 30 nuits au plus.
     * Si le départ n'est pas après l'arrivée, c'est R1 qui refuse déjà : pas de second refus.
     *
     * @return string[]
     */
    public static function erreursDuree(string $arrivee, string $depart): array
    {
        $nuits = Dates::ecartJours($arrivee, $depart);
        if ($nuits > self::NUITS_MAXIMUM) {
            return ['Un séjour dure ' . self::NUITS_MAXIMUM . ' nuits au plus (demandé : ' . $nuits . ' nuits).'];
        }
        return [];
    }

    /**
     * R4 : au moins un adulte. R3 : adultes + enfants/2 (arrondi au supérieur) <= capacité.
     * Deux enfants (moins de 12 ans) occupent une place.
     *
     * @return string[]
     */
    public static function erreursOccupants(int $adultes, int $enfants, int $capacite): array
    {
        // Un nombre négatif est refusé seul : « au moins un adulte » serait un second refus redondant.
        if ($adultes < 0 || $enfants < 0) {
            return ['Le nombre d\'adultes et d\'enfants ne peut pas être négatif.'];
        }

        $erreurs = [];
        if ($adultes < 1) {
            $erreurs[] = 'Il faut au moins un adulte.';
        }

        $places = $adultes + intdiv($enfants + 1, 2);
        if ($places > $capacite) {
            $erreurs[] = 'Capacité dépassée : ' . $adultes . ' adulte(s) et ' . $enfants . ' enfant(s) occupent '
                . $places . ' place(s) pour ' . $capacite . ' disponible(s).';
        }
        return $erreurs;
    }

    /**
     * R1 : les dates sont de vraies dates au format AAAA-MM-JJ (le 30 février n'existe pas).
     * La date du jour de simulation est contrôlée aussi.
     *
     * @return string[]
     */
    public static function erreursFormat(string $arrivee, string $depart, string $jour): array
    {
        $erreurs = [];
        if (Dates::lire($jour) === null) {
            $erreurs[] = 'La date du jour (simulation) n\'est pas une date valide (AAAA-MM-JJ).';
        }
        if (Dates::lire($arrivee) === null) {
            $erreurs[] = 'La date d\'arrivée n\'est pas une date valide (AAAA-MM-JJ).';
        }
        if (Dates::lire($depart) === null) {
            $erreurs[] = 'La date de départ n\'est pas une date valide (AAAA-MM-JJ).';
        }
        return $erreurs;
    }

    /**
     * R1 : arrivée pas dans le passé (le jour même est permis), départ strictement après l'arrivée.
     * À n'appeler que si les trois dates sont valides.
     *
     * @return string[]
     */
    public static function erreursPeriode(string $arrivee, string $depart, string $jour): array
    {
        // Les textes AAAA-MM-JJ se comparent directement avec < et <=.
        $erreurs = [];
        if ($arrivee < $jour) {
            $erreurs[] = 'L\'arrivée ne peut pas être dans le passé.';
        }
        if ($depart <= $arrivee) {
            $erreurs[] = 'Le départ doit être strictement après l\'arrivée.';
        }
        return $erreurs;
    }
}
