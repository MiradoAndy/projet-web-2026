<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/**
 * R8 à R10 : les remises sur le total des nuits.
 *
 * - R8 : remise de longue durée (selon le nombre de nuits).
 * - R9 : remise de fidélité (selon les séjours terminés du client), NON APPLICABLE en haute saison.
 * - R10 : les remises ne se cumulent pas, on applique la plus forte (égalité : longue durée).
 */
final class Remises
{
    public const TYPE_AUCUNE = 'aucune';
    public const TYPE_LONGUE_DUREE = 'longue durée';
    public const TYPE_FIDELITE = 'fidélité';

    /** R8 : [nuits minimum, pourcentage], du plus grand seuil au plus petit. */
    private const LONGUE_DUREE = [[14, 15], [7, 10]];

    /** R9 : [séjours terminés minimum, pourcentage], du plus grand seuil au plus petit. */
    private const FIDELITE = [[5, 8], [2, 5]];

    public function __construct(private PDO $db)
    {
    }

    /** Le courriel identifie le client : majuscules et espaces autour sont ignorés. */
    public static function normaliserEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /**
     * R9 : nombre de séjours terminés du client.
     * Un séjour terminé est une réservation CONFIRMEE dont le départ est à la date du jour ou avant.
     */
    public function sejoursTermines(string $email, string $jour): int
    {
        $requete = $this->db->prepare(
            "SELECT COUNT(*) FROM reservation
              WHERE LOWER(TRIM(email)) = :email
                AND statut = 'CONFIRMEE'
                AND depart <= :jour"
        );
        $requete->execute(['email' => self::normaliserEmail($email), 'jour' => $jour]);
        return (int) $requete->fetchColumn();
    }

    /** R8 : pourcentage de la remise de longue durée (0 si moins de 7 nuits). */
    public static function pourcentageLongueDuree(int $nuits): int
    {
        return self::palier(self::LONGUE_DUREE, $nuits);
    }

    /** R9 : pourcentage de la remise de fidélité. Toujours 0 si le séjour contient une nuit de haute saison. */
    public static function pourcentageFidelite(int $sejoursTermines, bool $contientHauteSaison): int
    {
        return $contientHauteSaison ? 0 : self::palier(self::FIDELITE, $sejoursTermines);
    }

    /**
     * R10 : la remise retenue (la plus forte). En cas d'égalité de pourcentage, la longue durée l'emporte.
     *
     * @return array{type:string, pourcentage:int}
     */
    public static function choisir(int $nuits, int $sejoursTermines, bool $contientHauteSaison): array
    {
        $duree = self::pourcentageLongueDuree($nuits);
        $fidelite = self::pourcentageFidelite($sejoursTermines, $contientHauteSaison);

        if ($duree > 0 && $duree >= $fidelite) {
            return ['type' => self::TYPE_LONGUE_DUREE, 'pourcentage' => $duree];
        }
        if ($fidelite > 0) {
            return ['type' => self::TYPE_FIDELITE, 'pourcentage' => $fidelite];
        }
        return ['type' => self::TYPE_AUCUNE, 'pourcentage' => 0];
    }

    /** Pourcentage du premier palier atteint par la valeur (paliers triés du plus grand au plus petit). */
    private static function palier(array $paliers, int $valeur): int
    {
        foreach ($paliers as [$minimum, $pourcentage]) {
            if ($valeur >= $minimum) {
                return $pourcentage;
            }
        }
        return 0;
    }
}
