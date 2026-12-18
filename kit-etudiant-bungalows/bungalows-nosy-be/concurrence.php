<?php
declare(strict_types=1);

/**
 * Preuve de concurrence (R15) : deux clients veulent le MÊME bungalow en même temps.
 *
 *   (a) sans verrou : « je vérifie, puis j'insère » laisse passer une double réservation ;
 *   (b) avec Reservations::reserver (BEGIN IMMEDIATE) : la seconde demande est refusée tant que la première est en cours.
 *
 * Lancer : php concurrence.php
 * Le script travaille sur un fichier temporaire : la vraie base data/bungalows.sqlite n'est pas touchée.
 */
require __DIR__ . '/vendor/autoload.php';

use Bungalows\Disponibilite;
use Bungalows\Reservations;

/** Ouvre une NOUVELLE connexion SQLite sur le fichier, sans attente si la base est verrouillée. */
function connecter(string $fichier): PDO
{
    $db = new PDO('sqlite:' . $fichier);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->setAttribute(PDO::ATTR_TIMEOUT, 0); // pas d'attente : on voit tout de suite le refus
    return $db;
}

/** Fichier de base neuf (schéma + données de démonstration). */
function baseNeuve(): string
{
    $fichier = tempnam(sys_get_temp_dir(), 'bungalows-') . '.sqlite';
    $db = connecter($fichier);
    $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $db->exec(file_get_contents(__DIR__ . '/seed.sql'));
    return $fichier;
}

function demande(string $nom, string $email): array
{
    return [
        'id_bungalow' => 2, 'nom_client' => $nom, 'email' => $email,
        'arrivee' => '2027-05-10', 'depart' => '2027-05-13', 'adultes' => 2, 'enfants' => 0,
    ];
}

function nombreDeReservations(string $fichier): int
{
    return (int) connecter($fichier)->query(
        "SELECT COUNT(*) FROM reservation WHERE id_bungalow = 2 AND arrivee = '2027-05-10' AND statut = 'CONFIRMEE'"
    )->fetchColumn();
}

// ---------------------------------------------------------------------------------------------
echo "=== (a) SANS verrou : vérification, puis insertion ===\n";
$fichier = baseNeuve();
$clientA = connecter($fichier);
$clientB = connecter($fichier);

// 1. A vérifie : libre.   2. B vérifie : libre aussi (A n'a encore rien écrit).
$libreA = (new Disponibilite($clientA))->estLibre(2, '2027-05-10', '2027-05-13');
$libreB = (new Disponibilite($clientB))->estLibre(2, '2027-05-10', '2027-05-13');
echo 'A vérifie : ' . ($libreA ? 'libre' : 'occupé') . ' ; B vérifie : ' . ($libreB ? 'libre' : 'occupé') . "\n";

// 3. A insère.   4. B insère, sûr de lui : sa vérification date d'avant l'insertion de A.
$insertion = "INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, net, taxe, verse, cree_le)
              VALUES (2, :nom, :email, '2027-05-10', '2027-05-13', 2, 0, 540000, 12000, 162000, '2026-12-18')";
$clientA->prepare($insertion)->execute(['nom' => 'Client A', 'email' => 'a@exemple.mg']);
$clientB->prepare($insertion)->execute(['nom' => 'Client B', 'email' => 'b@exemple.mg']);

$doublons = nombreDeReservations($fichier);
echo "Réservations CONFIRMEE du même bungalow, mêmes nuits : $doublons\n";
echo $doublons > 1
    ? "=> DOUBLE RÉSERVATION : le bungalow est loué deux fois.\n"
    : "=> pas de doublon (inattendu).\n";

// ---------------------------------------------------------------------------------------------
echo "\n=== (b) AVEC Reservations::reserver (BEGIN IMMEDIATE) ===\n";
$fichier = baseNeuve();
$clientA = connecter($fichier);
$clientB = connecter($fichier);
$reservationsB = new Reservations($clientB);

$pendantQueALente = function () use ($reservationsB): void {
    // A a vérifié mais n'a pas encore inséré : c'est exactement le moment où B s'est glissé dans (a).
    echo "A a vérifié la disponibilité et va insérer... B essaie de réserver au même moment :\n";
    try {
        $reservationsB->reserver(demande('Client B', 'b@exemple.mg'), '2026-12-18');
        echo "  B a réussi : PROBLÈME, le verrou n'a pas joué.\n";
    } catch (PDOException $e) {
        echo '  B est refusé : ' . $e->getMessage() . "\n";
    }
};

$resultatA = (new Reservations($clientA))->reserver(demande('Client A', 'a@exemple.mg'), '2026-12-18', $pendantQueALente);
echo 'A termine : ' . ($resultatA['ok'] ? 'réservation n° ' . $resultatA['id'] . ' enregistrée' : 'refusée') . "\n";

// Une fois A terminé, B peut réessayer : il voit maintenant le bungalow occupé.
$resultatB = $reservationsB->reserver(demande('Client B', 'b@exemple.mg'), '2026-12-18');
echo 'B réessaie après A : ' . ($resultatB['ok'] ? 'accepté (PROBLÈME)' : 'refusé, ' . $resultatB['erreurs'][0]) . "\n";

echo 'Réservations CONFIRMEE du même bungalow, mêmes nuits : ' . nombreDeReservations($fichier) . "\n";
echo nombreDeReservations($fichier) === 1
    ? "=> UNE seule réservation : le verrou empêche la double réservation.\n"
    : "=> PROBLÈME : doublon malgré le verrou.\n";
