<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Annulation;
use Bungalows\Base;
use Bungalows\Controle;
use Bungalows\Devis;

// Fuseau de l'hôtel : la « vraie » date du jour (quand aucune simulation n'est demandée) est celle de Nosy Be.
date_default_timezone_set('Indian/Antananarivo');

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

/** Affiche la liste des refus (la saisie est réaffichée dans le formulaire). */
function refuser(array $demande, array $erreurs): void
{
    page(['saisie' => $demande, 'resultat' => ['erreurs' => $erreurs, 'reservable' => false]]);
}

// Devis : contrôle de la demande, puis refus ou devis complet.
Flight::route('POST /devis', function () {
    $db = Base::ouvrir();
    $demande = demande();
    $jour = jourDuFormulaire();

    $erreurs = Controle::erreurs($db, $demande, $jour);
    if ($erreurs !== []) {
        refuser($demande, $erreurs);
        return;
    }

    $devis = (new Devis($db))->calculer(Controle::bungalow($db, $demande['id_bungalow']), $demande, $jour);
    page([
        'saisie' => $demande,
        'resultat' => [
            'erreurs' => [],
            'lignes' => Devis::lignes($devis),
            'detail' => $devis['detail'],
            'reservable' => false, // passe à true quand POST /reserver existe (niveau 3)
        ],
    ]);
});

// Annulation : la « date du jour » du formulaire est la date d'annulation.
Flight::route('POST /annuler/@id', function ($id) {
    $resultat = (new Annulation(Base::ouvrir()))->annuler((int) $id, jourDuFormulaire());
    page(['message' => ['type' => $resultat['ok'] ? 'ok' : 'erreur', 'texte' => $resultat['texte']]]);
});

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /reserver       enregistre la réservation

Flight::start();
