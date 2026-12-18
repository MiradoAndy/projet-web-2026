<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/**
 * R13, R14 : l'annulation d'une réservation.
 *
 * La pénalité est un pourcentage du NET, selon le nombre de jours entre la date d'annulation et l'arrivée.
 * Si la NUIT D'ARRIVÉE est de haute saison (coefficient 150), les seuils de jours sont doublés.
 * L'annulation est « logique » : la ligne reste en base avec le statut ANNULEE, la pénalité et le remboursement.
 */
final class Annulation
{
    /**
     * R13 : [jours avant l'arrivée au minimum, pénalité en %], du plus grand seuil au plus petit.
     * En dessous du dernier seuil (ou arrivée dépassée), la pénalité est de 100 %.
     */
    private const PALIERS = [[14, 0], [7, 30], [2, 70]];
    private const PENALITE_MAXIMALE = 100;

    /** R14 : en haute saison, les seuils de jours sont multipliés par 2. */
    private const FACTEUR_HAUTE_SAISON = 2;

    public function __construct(private PDO $db)
    {
    }

    /** Pénalité en pourcentage du net. $jours est négatif si l'arrivée est dépassée. */
    public static function pourcentage(int $jours, bool $hauteSaison): int
    {
        $facteur = $hauteSaison ? self::FACTEUR_HAUTE_SAISON : 1;
        foreach (self::PALIERS as [$seuil, $pourcentage]) {
            if ($jours >= $seuil * $facteur) {
                return $pourcentage;
            }
        }
        return self::PENALITE_MAXIMALE;
    }

    /**
     * R13 : pénalité, remboursement et reste dû.
     *
     * @return array{pourcentage:int, penalite:int, remboursement:int, reste_du:int}
     */
    public static function calculer(int $net, int $verse, int $jours, bool $hauteSaison): array
    {
        $pourcentage = self::pourcentage($jours, $hauteSaison);
        $penalite = Argent::pourcentage($net, $pourcentage);

        return [
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => max(0, $verse - $penalite),
            'reste_du' => max(0, $penalite - $verse),
        ];
    }

    /**
     * Annule la réservation $id à la date $jour (la date d'annulation est un paramètre).
     *
     * @return array{ok:bool, texte:string}
     */
    public function annuler(int $id, string $jour): array
    {
        if (Dates::lire($jour) === null) {
            return $this->refus('La date du jour (simulation) n\'est pas une date valide (AAAA-MM-JJ).');
        }

        $requete = $this->db->prepare('SELECT * FROM reservation WHERE id = :id');
        $requete->execute(['id' => $id]);
        $reservation = $requete->fetch();

        if ($reservation === false) {
            return $this->refus('Réservation inconnue.');
        }
        if ($reservation['statut'] === 'ANNULEE') {
            return $this->refus('Cette réservation est déjà annulée.');
        }
        if ($jour >= $reservation['depart']) {
            return $this->refus('Le séjour est terminé : la date d\'annulation est égale ou postérieure au départ.');
        }

        // R14 : seule la nuit d'arrivée décide de la saison.
        $jours = Dates::ecartJours($jour, $reservation['arrivee']);
        $calcul = self::calculer(
            (int) $reservation['net'],
            (int) $reservation['verse'],
            $jours,
            Saison::estHaute($reservation['arrivee'])
        );

        // Suppression logique. La condition sur le statut évite une double annulation simultanée.
        $maj = $this->db->prepare(
            "UPDATE reservation
                SET statut = 'ANNULEE', penalite = :penalite, remboursement = :remboursement, annulee_le = :jour
              WHERE id = :id AND statut = 'CONFIRMEE'"
        );
        $maj->execute([
            'penalite' => $calcul['penalite'],
            'remboursement' => $calcul['remboursement'],
            'jour' => $jour,
            'id' => $id,
        ]);
        if ($maj->rowCount() === 0) {
            return $this->refus('Cette réservation est déjà annulée.');
        }

        return [
            'ok' => true,
            'texte' => 'Réservation n° ' . $id . ' annulée (' . $jours . ' jour(s) avant l\'arrivée). Pénalité : '
                . self::ariary($calcul['penalite']) . ' (' . $calcul['pourcentage'] . ' % du net). Remboursement : '
                . self::ariary($calcul['remboursement']) . '. Reste dû : ' . self::ariary($calcul['reste_du']) . '.',
        ];
    }

    private function refus(string $texte): array
    {
        return ['ok' => false, 'texte' => $texte];
    }

    private static function ariary(int $montant): string
    {
        return number_format($montant, 0, ',', ' ') . ' Ar';
    }
}
