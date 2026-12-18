<?php
declare(strict_types=1);

/**
 * Petits outils de test, sans bibliothèque externe.
 * Lancer tous les essais : php tests/run.php
 */
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Controle;
use Bungalows\Devis;

$GLOBALS['essais'] = ['reussis' => 0, 'rates' => 0];

/** Compare le résultat obtenu au résultat attendu et affiche une ligne. */
function essai(string $nom, mixed $obtenu, mixed $attendu): void
{
    $reussi = $obtenu === $attendu;
    $GLOBALS['essais'][$reussi ? 'reussis' : 'rates']++;
    if ($reussi) {
        echo "  ok   $nom\n";
        return;
    }
    echo "  ECHEC $nom\n         attendu : " . json_encode($attendu, JSON_UNESCAPED_UNICODE)
        . "\n         obtenu  : " . json_encode($obtenu, JSON_UNESCAPED_UNICODE) . "\n";
}

function titre(string $texte): void
{
    echo "\n$texte\n";
}

/** Base en mémoire avec le schéma et les données de démonstration. */
function baseDemo(): PDO
{
    $db = Base::enMemoire();
    $db->exec(file_get_contents(__DIR__ . '/../seed.sql'));
    return $db;
}

/** Une demande de séjour valide (Vanille, 10 → 13 février 2027, 2 adultes), modifiable champ par champ. */
function demandeType(array $surcharge = []): array
{
    return $surcharge + [
        'id_bungalow' => 2,
        'nom_client' => 'Client Test',
        'email' => 'inconnu@exemple.mg',
        'arrivee' => '2027-02-10',
        'depart' => '2027-02-13',
        'adultes' => 2,
        'enfants' => 0,
    ];
}

/** Les refus d'une demande (date du jour par défaut : 2026-12-18, comme dans l'énoncé). */
function refusDe(PDO $db, array $demande, string $jour = '2026-12-18'): array
{
    return Controle::erreurs($db, $demande, $jour);
}

/**
 * Le devis d'une demande (sans contrôle de validité : les essais donnent des demandes valides).
 * Exemple : devisDe($db, ['id_bungalow' => 3, 'arrivee' => '2027-03-01', 'depart' => '2027-03-15'])
 */
function devisDe(PDO $db, array $surcharge, string $jour = '2026-12-18'): array
{
    $demande = demandeType($surcharge);
    return (new Devis($db))->calculer(Controle::bungalow($db, $demande['id_bungalow']), $demande, $jour);
}

/** Vrai si l'un des refus contient le fragment de texte donné. */
function contient(array $refus, string $fragment): bool
{
    foreach ($refus as $texte) {
        if (str_contains($texte, $fragment)) {
            return true;
        }
    }
    return false;
}

/**
 * Vrai si une transaction est encore ouverte sur la connexion.
 * PDO::inTransaction() ne voit pas un « BEGIN IMMEDIATE » envoyé avec exec() : on essaie donc d'en ouvrir une
 * nouvelle, ce que SQLite refuse tant que la précédente n'est pas fermée.
 */
function transactionOuverte(PDO $db): bool
{
    try {
        $db->exec('BEGIN');
    } catch (PDOException $e) {
        return true;
    }
    $db->exec('ROLLBACK');
    return false;
}
