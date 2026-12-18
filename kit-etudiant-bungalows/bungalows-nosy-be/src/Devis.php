<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/**
 * Le devis d'un séjour : prix des nuits, remise, net, taxe, total, acompte (R5 à R12).
 *
 * Vocabulaire : sous-total = somme des prix des nuits ; net = sous-total - remise ;
 * total = net + taxe. Tous les montants sont des entiers, en ariary.
 *
 * Ordre de calcul :
 *   nuits -> prix de chaque nuit -> sous-total -> remise (la plus forte) -> net -> taxe -> total -> acompte
 */
final class Devis
{
    /** R11 : taxe de séjour par adulte et par nuit, sur les premières nuits seulement. */
    public const TAXE_PAR_ADULTE_ET_NUIT = 2000;
    public const NUITS_TAXEES = 7;

    /** R12 : acompte en pourcentage du net ; net entier si l'arrivée est dans moins de 7 jours. */
    public const ACOMPTE_POURCENT = 30;
    public const JOURS_AVANT_ARRIVEE_ACOMPTE_TOTAL = 7;

    public function __construct(private PDO $db)
    {
    }

    /**
     * Calcule le devis d'une demande VALIDE (les contrôles du niveau 1 sont déjà passés).
     *
     * @param array $bungalow ligne de la table bungalow
     * @param array $demande champs du formulaire
     * @param string $jour date du jour (paramètre, jamais lue ici)
     * @return array{nuits:int, detail:array, sous_total:int, remise_type:string, remise_pourcentage:int,
     *               remise:int, net:int, taxe:int, total:int, acompte:int, acompte_total:bool}
     */
    public function calculer(array $bungalow, array $demande, string $jour): array
    {
        $detail = Tarif::detailNuits((int) $bungalow['prix_base'], $demande['arrivee'], $demande['depart']);
        $nuits = count($detail);
        $sousTotal = Tarif::sousTotal($detail);

        // R8 à R10 : une seule remise, la plus forte. La fidélité ne s'applique pas en haute saison.
        $sejoursTermines = (new Remises($this->db))->sejoursTermines($demande['email'], $jour);
        $contientHaute = Saison::contientHaute(array_column($detail, 0));
        $remiseChoisie = Remises::choisir($nuits, $sejoursTermines, $contientHaute);
        $remise = Argent::pourcentage($sousTotal, $remiseChoisie['pourcentage']);

        $net = $sousTotal - $remise;
        $taxe = self::taxe($demande['adultes'], $nuits);

        $acompteTotal = Dates::ecartJours($jour, $demande['arrivee']) < self::JOURS_AVANT_ARRIVEE_ACOMPTE_TOTAL;

        return [
            'nuits' => $nuits,
            'detail' => $detail,
            'sous_total' => $sousTotal,
            'remise_type' => $remiseChoisie['type'],
            'remise_pourcentage' => $remiseChoisie['pourcentage'],
            'remise' => $remise,
            'net' => $net,
            'taxe' => $taxe,
            'total' => $net + $taxe,
            'acompte' => self::acompte($net, $acompteTotal),
            'acompte_total' => $acompteTotal,
        ];
    }

    /** R11 : 2 000 Ar par adulte et par nuit, sur les 7 premières nuits ; enfants exonérés, jamais remisée. */
    public static function taxe(int $adultes, int $nuits): int
    {
        return self::TAXE_PAR_ADULTE_ET_NUIT * $adultes * min($nuits, self::NUITS_TAXEES);
    }

    /**
     * R12 : 30 % du net, arrondi au millier d'ariary supérieur, sans dépasser le net.
     * Si l'arrivée est dans moins de 7 jours, le net entier est exigé.
     */
    public static function acompte(int $net, bool $netEntier): int
    {
        if ($netEntier) {
            return $net;
        }
        // On arrondit d'abord à l'ariary supérieur, puis au millier supérieur : même résultat que
        // « 30 % arrondi au millier supérieur » sans passer par un nombre à virgule.
        $trenteParCent = intdiv($net * self::ACOMPTE_POURCENT + 99, 100);
        return min($net, Argent::milliersSuperieur($trenteParCent));
    }

    /**
     * Lignes à afficher dans la page : paires [libellé, valeur].
     * Les montants sont des ENTIERS (la page ajoute « Ar »), les autres valeurs sont du texte.
     *
     * @return array<int, array{0:string, 1:int|string}>
     */
    public static function lignes(array $devis): array
    {
        $libelleRemise = $devis['remise_type'] === Remises::TYPE_AUCUNE
            ? 'Remise : aucune'
            : 'Remise de ' . $devis['remise_type'] . ' (' . $devis['remise_pourcentage'] . ' %)';

        $libelleAcompte = $devis['acompte_total']
            ? 'Acompte à verser en ligne (net entier : arrivée dans moins de '
                . self::JOURS_AVANT_ARRIVEE_ACOMPTE_TOTAL . ' jours)'
            : 'Acompte à verser en ligne (' . self::ACOMPTE_POURCENT . ' % du net)';

        return [
            ['Nombre de nuits', (string) $devis['nuits']],
            ['Sous-total des nuits', $devis['sous_total']],
            [$libelleRemise, $devis['remise']],
            ['Net (nuits après remise)', $devis['net']],
            ['Taxe de séjour (à payer sur place)', $devis['taxe']],
            ['Total (net + taxe)', $devis['total']],
            [$libelleAcompte, $devis['acompte']],
        ];
    }
}
