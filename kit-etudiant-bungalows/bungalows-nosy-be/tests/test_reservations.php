<?php
declare(strict_types=1);

use Bungalows\Annulation;
use Bungalows\Remises;
use Bungalows\Reservations;

// Jeux d'essai du niveau 3 : réservation sûre (R9, R15).

titre('Enregistrement d\'une réservation (R15)');
$db = baseDemo();
$reservations = new Reservations($db);
$demande = demandeType([
    'nom_client' => '  Nouveau Client ', 'email' => '  Nouveau@Exemple.MG ',
    'arrivee' => '2027-08-10', 'depart' => '2027-08-15',
]);

$premiere = $reservations->reserver($demande, '2026-12-18');
essai('Vanille 10 → 15 août 2027 : acceptée', [$premiere['ok'], $premiere['erreurs']], [true, []]);
essai('Acompte de 438 000 Ar enregistré comme somme versée', $premiere['acompte'], 438000);

$ligne = $db->query('SELECT * FROM reservation WHERE id = ' . $premiere['id'])->fetch();
essai('Net, taxe et acompte enregistrés',
    [$ligne['net'], $ligne['taxe'], $ligne['verse'], $ligne['statut'], $ligne['cree_le']],
    [1458000, 20000, 438000, 'CONFIRMEE', '2026-12-18']);
essai('Nom et courriel enregistrés sans espaces, courriel en minuscules',
    [$ligne['nom_client'], $ligne['email']], ['Nouveau Client', 'nouveau@exemple.mg']);
essai('La transaction est fermée après un succès', transactionOuverte($db), false);

titre('Réserver deux fois de suite le même séjour');
$seconde = $reservations->reserver($demande, '2026-12-18');
essai('La seconde demande est refusée (bungalow occupé)',
    [$seconde['ok'], contient($seconde['erreurs'], 'occupé')], [false, true]);
essai('La transaction est fermée après un refus (ROLLBACK)', transactionOuverte($db), false);
essai('Une seule réservation enregistrée pour ces nuits',
    (int) $db->query("SELECT COUNT(*) FROM reservation WHERE id_bungalow = 2 AND arrivee = '2027-08-10'")->fetchColumn(), 1);

titre('Les contrôles sont refaits : le formulaire n\'est pas digne de confiance');
$invalide = $reservations->reserver(demandeType(['adultes' => 0]), '2026-12-18');
essai('Demande invalide : refusée et rien d\'enregistré', [$invalide['ok'], $invalide['id']], [false, null]);
$courte = $reservations->reserver(demandeType(['arrivee' => '2027-12-24', 'depart' => '2027-12-26']), '2026-12-18');
essai('Séjour minimal de Noël refusé aussi à la réservation', contient($courte['erreurs'], 'minimal'), true);
essai('Aucune ligne ajoutée par les refus', (int) $db->query('SELECT COUNT(*) FROM reservation')->fetchColumn(), 11);

titre('Après une annulation, recréer la même réservation');
(new Annulation($db))->annuler($premiere['id'], '2026-12-19');
$recree = $reservations->reserver($demande, '2026-12-20');
essai('La même réservation est de nouveau acceptée (l\'annulée ne bloque plus)', $recree['ok'], true);
essai('Il y a maintenant une ANNULEE et une CONFIRMEE',
    $db->query("SELECT statut FROM reservation WHERE id_bungalow = 2 AND arrivee = '2027-08-10' ORDER BY id")->fetchAll(PDO::FETCH_COLUMN),
    ['ANNULEE', 'CONFIRMEE']);

titre('Exception pendant la réservation : la transaction est quand même fermée');
$db = baseDemo();
$reservations = new Reservations($db);
try {
    $reservations->reserver(demandeType(), '2026-12-18', function (): void {
        throw new RuntimeException('panne simulée');
    });
    $exception = false;
} catch (RuntimeException $e) {
    $exception = true;
}
essai('L\'exception remonte', $exception, true);
essai('La transaction est fermée (ROLLBACK dans le bloc finally)', transactionOuverte($db), false);
essai('Rien n\'a été enregistré', (int) $db->query('SELECT COUNT(*) FROM reservation')->fetchColumn(), 10);
$apres = $reservations->reserver(demandeType(), '2026-12-18');
essai('La base reste utilisable : une nouvelle réservation passe', $apres['ok'], true);

titre('Séjours terminés (R9) : un séjour annulé ou futur ne compte pas');
$db = baseDemo();
$remises = new Remises($db);
essai('Faly : 5 séjours terminés au 18 décembre 2026 (celui de février 2027 est futur)',
    $remises->sejoursTermines('faly@exemple.mg', '2026-12-18'), 5);
$db->exec("UPDATE reservation SET statut = 'ANNULEE' WHERE email = 'faly@exemple.mg' AND arrivee = '2026-02-16'");
essai('Un séjour annulé ne compte pas : 4', $remises->sejoursTermines('faly@exemple.mg', '2026-12-18'), 4);
essai('À la date du 10 février 2027, le séjour de Faly du 2 au 9 février est terminé : 5',
    $remises->sejoursTermines('faly@exemple.mg', '2027-02-10'), 5);
