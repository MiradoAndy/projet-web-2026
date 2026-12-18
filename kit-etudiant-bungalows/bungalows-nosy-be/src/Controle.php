<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/**
 * Enchaîne les contrôles d'une demande de séjour, dans l'ordre de l'énoncé (§ 2.4).
 * Sert à la fois pour le devis (POST /devis) et pour la réservation (POST /reserver).
 *
 * Le résultat est une liste de refus (textes) : vide si la demande est acceptable.
 */
final class Controle
{
    /** Le bungalow demandé, ou null s'il n'existe pas. */
    public static function bungalow(PDO $db, int $id): ?array
    {
        $requete = $db->prepare('SELECT * FROM bungalow WHERE id = :id');
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();
        return $ligne === false ? null : $ligne;
    }

    /**
     * @param array $demande champs du formulaire (voir demande() dans public/index.php)
     * @return string[]
     */
    public static function erreurs(PDO $db, array $demande, string $jour): array
    {
        $bungalow = self::bungalow($db, $demande['id_bungalow']);

        // 1. Demande valide ? (bungalow, dates, durée, adulte, capacité)
        $erreurs = Validation::erreurs($demande, $bungalow, $jour);

        // 2. Les contrôles suivants n'ont de sens que si la demande est valide.
        //    Ils peuvent s'afficher ensemble (séjour minimal au niveau 2, disponibilité R2).
        if ($erreurs === []) {
            $disponibilite = new Disponibilite($db);
            $erreurs = array_merge(
                $erreurs,
                $disponibilite->refus((int) $bungalow['id'], $demande['arrivee'], $demande['depart'])
            );
        }

        return $erreurs;
    }
}
