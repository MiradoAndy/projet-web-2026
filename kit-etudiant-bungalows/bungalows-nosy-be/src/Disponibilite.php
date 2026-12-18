<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;
use PDO;

/**
 * R2 : un bungalow est-il libre sur une période ?
 *
 * Deux séjours se chevauchent s'ils ont au moins une nuit en commun, c'est-à-dire :
 *     arrivée1 < départ2  ET  arrivée2 < départ1
 * Avec « < » strict, un départ le jour J et une arrivée le jour J ne se chevauchent pas.
 *
 * Seules les réservations CONFIRMEE comptent. Les fermetures bloquent avec les mêmes bornes
 * (nuits de `debut` inclus à `fin` exclu).
 */
final class Disponibilite
{
    public function __construct(private PDO $db)
    {
    }

    /**
     * Compte, en une seule requête SQL, les réservations et les fermetures en conflit.
     * $ignorer : numéro d'une réservation à ne pas compter (utile pour modifier un séjour).
     *
     * @return array{reservations:int, fermetures:int}
     */
    public function conflits(int $idBungalow, string $arrivee, string $depart, ?int $ignorer = null): array
    {
        // Une période à l'envers ne chevauche rien : sans cette garde, elle passerait pour « libre ».
        if ($depart <= $arrivee) {
            throw new InvalidArgumentException('Le départ doit être strictement après l\'arrivée.');
        }

        $requete = $this->db->prepare(
            "SELECT
                (SELECT COUNT(*) FROM reservation
                  WHERE id_bungalow = :bungalow
                    AND statut = 'CONFIRMEE'
                    AND arrivee < :depart
                    AND depart > :arrivee
                    AND (:ignorer IS NULL OR id <> :ignorer)) AS reservations,
                (SELECT COUNT(*) FROM fermeture
                  WHERE id_bungalow = :bungalow
                    AND debut < :depart
                    AND fin > :arrivee) AS fermetures"
        );
        $requete->execute([
            'bungalow' => $idBungalow,
            'arrivee' => $arrivee,
            'depart' => $depart,
            'ignorer' => $ignorer,
        ]);
        $ligne = $requete->fetch();

        return ['reservations' => (int) $ligne['reservations'], 'fermetures' => (int) $ligne['fermetures']];
    }

    /** Vrai si aucune réservation ni fermeture ne gêne la période. */
    public function estLibre(int $idBungalow, string $arrivee, string $depart, ?int $ignorer = null): bool
    {
        $conflits = $this->conflits($idBungalow, $arrivee, $depart, $ignorer);
        return $conflits['reservations'] === 0 && $conflits['fermetures'] === 0;
    }

    /** Bonus A : horizon de la recherche d'une arrivée libre, en jours à partir de la date de début. */
    public const HORIZON_RECHERCHE_JOURS = 365;

    /**
     * Bonus A : première date d'arrivée, à partir de $debut, à partir de laquelle $nuits nuits consécutives
     * sont libres (réservations et fermetures). Renvoie null s'il n'y en a pas dans l'horizon d'un an.
     */
    public function prochaineArrivee(int $idBungalow, int $nuits, string $debut): ?string
    {
        for ($decalage = 0; $decalage <= self::HORIZON_RECHERCHE_JOURS; $decalage++) {
            $arrivee = Dates::ajouter($debut, $decalage);
            if ($this->estLibre($idBungalow, $arrivee, Dates::ajouter($arrivee, $nuits))) {
                return $arrivee;
            }
        }
        return null;
    }

    /**
     * Refus à afficher : liste vide si la période est libre.
     *
     * @return string[]
     */
    public function refus(int $idBungalow, string $arrivee, string $depart, ?int $ignorer = null): array
    {
        $conflits = $this->conflits($idBungalow, $arrivee, $depart, $ignorer);
        $refus = [];
        if ($conflits['reservations'] > 0) {
            $refus[] = 'Ce bungalow est déjà occupé sur au moins une nuit de ce séjour.';
        }
        if ($conflits['fermetures'] > 0) {
            $refus[] = 'Ce bungalow est fermé sur au moins une nuit de ce séjour.';
        }
        return $refus;
    }
}
