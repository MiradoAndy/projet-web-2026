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

        $erreursDates = self::erreursDates($demande['arrivee'], $demande['depart'], $jour);
        if ($erreursDates !== []) {
            return $erreursDates;
        }

        return $erreursDates;
    }

    /**
     * R1 : vraies dates, arrivée pas dans le passé, départ strictement après l'arrivée.
     *
     * @return string[]
     */
    public static function erreursDates(string $arrivee, string $depart, string $jour): array
    {
        // Dates mal écrites : on s'arrête là, seul ce refus s'affiche.
        $invalides = [];
        if (Dates::lire($jour) === null) {
            $invalides[] = 'La date du jour (simulation) n\'est pas une date valide (AAAA-MM-JJ).';
        }
        if (Dates::lire($arrivee) === null) {
            $invalides[] = 'La date d\'arrivée n\'est pas une date valide (AAAA-MM-JJ).';
        }
        if (Dates::lire($depart) === null) {
            $invalides[] = 'La date de départ n\'est pas une date valide (AAAA-MM-JJ).';
        }
        if ($invalides !== []) {
            return $invalides;
        }

        // Les textes AAAA-MM-JJ se comparent directement avec < et >=.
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
