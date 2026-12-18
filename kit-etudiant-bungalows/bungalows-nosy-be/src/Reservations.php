<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/**
 * R15 : enregistrer une réservation sans risque de double réservation.
 *
 * La vérification de disponibilité et l'insertion se font dans la MÊME transaction, verrouillée dès le début
 * par BEGIN IMMEDIATE : deux clients simultanés ne peuvent pas obtenir le même bungalow, car le second attend
 * (ou est refusé) tant que le premier n'a pas fini.
 */
final class Reservations
{
    public function __construct(private PDO $db)
    {
    }

    /**
     * Refait tous les contrôles et le calcul du devis, puis enregistre la réservation (acompte = somme versée).
     *
     * @param callable|null $apresVerification appelée entre la vérification et l'insertion (sert à
     *        concurrence.php pour simuler un client lent) ; ignorée en usage normal
     * @return array{ok:bool, erreurs:string[], id:?int, acompte:?int}
     *
     * @throws \PDOException si la base est verrouillée par une autre transaction (BEGIN IMMEDIATE refusé)
     */
    public function reserver(array $demande, string $jour, ?callable $apresVerification = null): array
    {
        // BEGIN IMMEDIATE (et non beginTransaction, qui est « différé ») : le verrou d'écriture est pris tout de suite.
        $this->db->exec('BEGIN IMMEDIATE');
        $terminee = false;

        try {
            $erreurs = Controle::erreurs($this->db, $demande, $jour);
            if ($erreurs !== []) {
                return ['ok' => false, 'erreurs' => $erreurs, 'id' => null, 'acompte' => null];
            }

            $devis = (new Devis($this->db))->calculer(Controle::bungalow($this->db, $demande['id_bungalow']), $demande, $jour);

            if ($apresVerification !== null) {
                $apresVerification();
            }

            $id = $this->inserer($demande, $devis, $jour);

            $this->db->exec('COMMIT');
            $terminee = true;
            return ['ok' => true, 'erreurs' => [], 'id' => $id, 'acompte' => $devis['acompte']];
        } finally {
            // Toute sortie sans COMMIT (refus, exception) ferme la transaction : le verrou est toujours libéré.
            if (!$terminee) {
                $this->db->exec('ROLLBACK');
            }
        }
    }

    /** Insère la réservation CONFIRMEE : net, taxe et acompte (considéré comme versé). */
    private function inserer(array $demande, array $devis, string $jour): int
    {
        $requete = $this->db->prepare(
            "INSERT INTO reservation
                (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
             VALUES
                (:bungalow, :nom, :email, :arrivee, :depart, :adultes, :enfants, 'CONFIRMEE', :net, :taxe, :verse, :cree_le)"
        );
        $requete->execute([
            'bungalow' => $demande['id_bungalow'],
            'nom' => trim($demande['nom_client']),
            'email' => Remises::normaliserEmail($demande['email']),
            'arrivee' => $demande['arrivee'],
            'depart' => $demande['depart'],
            'adultes' => $demande['adultes'],
            'enfants' => $demande['enfants'],
            'net' => $devis['net'],
            'taxe' => $devis['taxe'],
            'verse' => $devis['acompte'],
            'cree_le' => $jour,
        ]);
        return (int) $this->db->lastInsertId();
    }
}
