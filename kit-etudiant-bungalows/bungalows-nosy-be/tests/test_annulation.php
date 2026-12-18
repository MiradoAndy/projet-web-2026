<?php
declare(strict_types=1);

use Bungalows\Annulation;
use Bungalows\Disponibilite;
use Bungalows\Reservations;

// Jeux d'essai du niveau 3 : annulation (R13, R14). Chaque essai repart d'une base neuve.

titre('Paliers de pénalité (R13, R14) : valeurs juste sous et sur chaque seuil');
$horsHaute = [14 => 0, 13 => 30, 7 => 30, 6 => 70, 2 => 70, 1 => 100, 0 => 100, -1 => 100, -30 => 100, 60 => 0];
foreach ($horsHaute as $jours => $attendu) {
    essai("Hors haute saison, $jours jour(s) avant : $attendu %", Annulation::pourcentage($jours, false), $attendu);
}
$haute = [28 => 0, 27 => 30, 14 => 30, 13 => 70, 4 => 70, 3 => 100, 0 => 100, -1 => 100, 90 => 0];
foreach ($haute as $jours => $attendu) {
    essai("Haute saison, $jours jour(s) avant : $attendu %", Annulation::pourcentage($jours, true), $attendu);
}

titre('Pénalité, remboursement et reste dû');
essai('Net 456 000, versé 137 000, 7 jours : pénalité 136 800, remboursement 200, reste 0',
    Annulation::calculer(456000, 137000, 7, false),
    ['pourcentage' => 30, 'penalite' => 136800, 'remboursement' => 200, 'reste_du' => 0]);
essai('Net 456 000, versé 137 000, 5 jours : pénalité 319 200, reste dû 182 200',
    Annulation::calculer(456000, 137000, 5, false),
    ['pourcentage' => 70, 'penalite' => 319200, 'remboursement' => 0, 'reste_du' => 182200]);
essai('Pénalité arrondie à l\'ariary le plus proche (0,5 vers le haut) : 30 % de 5 Ar = 2 Ar',
    Annulation::calculer(5, 0, 7, false)['penalite'], 2);

/** Annule la réservation de Rakoto (Ylang, 10 → 14 janvier 2027) à la date donnée, sur une base neuve. */
$annulerRakoto = function (string $jour): array {
    $db = baseDemo();
    $id = (int) $db->query("SELECT id FROM reservation WHERE email = 'rakoto@exemple.mg' AND arrivee = '2027-01-10'")->fetchColumn();
    $resultat = (new Annulation($db))->annuler($id, $jour);
    $ligne = $db->query("SELECT statut, penalite, remboursement, annulee_le FROM reservation WHERE id = $id")->fetch();
    return [$resultat['ok'], $ligne];
};

titre('Annulation de Rakoto (Ylang, 10 → 14 janvier 2027, net 456 000, versé 137 000)');
essai('Le 27 décembre 2026 (14 jours) : pénalité 0, remboursement 137 000',
    $annulerRakoto('2026-12-27'), [true, ['statut' => 'ANNULEE', 'penalite' => 0, 'remboursement' => 137000, 'annulee_le' => '2026-12-27']]);
essai('Le 3 janvier 2027 (7 jours) : pénalité 136 800, remboursement 200',
    $annulerRakoto('2027-01-03'), [true, ['statut' => 'ANNULEE', 'penalite' => 136800, 'remboursement' => 200, 'annulee_le' => '2027-01-03']]);
essai('Le 5 janvier 2027 (5 jours) : pénalité 319 200, remboursement 0',
    $annulerRakoto('2027-01-05'), [true, ['statut' => 'ANNULEE', 'penalite' => 319200, 'remboursement' => 0, 'annulee_le' => '2027-01-05']]);
essai('Le jour de l\'arrivée (10 janvier) : 100 % du net',
    $annulerRakoto('2027-01-10')[1]['penalite'], 456000);

titre('Refus d\'annulation');
$db = baseDemo();
$annulation = new Annulation($db);
$idRakoto = (int) $db->query("SELECT id FROM reservation WHERE email = 'rakoto@exemple.mg' AND arrivee = '2027-01-10'")->fetchColumn();
essai('Réservation inconnue : refus', $annulation->annuler(999, '2026-12-18'), ['ok' => false, 'texte' => 'Réservation inconnue.']);
essai('Annulation à la date du départ : refus (séjour terminé)',
    $annulation->annuler($idRakoto, '2027-01-14')['ok'], false);
essai('Annulation après le départ : refus', $annulation->annuler($idRakoto, '2027-01-20')['ok'], false);
essai('Après ces refus, la réservation est toujours CONFIRMEE',
    $db->query("SELECT statut FROM reservation WHERE id = $idRakoto")->fetchColumn(), 'CONFIRMEE');
essai('Annulation pendant le séjour (13 janvier, avant le départ) : acceptée à 100 %',
    $annulation->annuler($idRakoto, '2027-01-13')['ok'], true);
essai('Annuler une réservation déjà annulée : refus',
    $annulation->annuler($idRakoto, '2027-01-13'), ['ok' => false, 'texte' => 'Cette réservation est déjà annulée.']);
essai('Date du jour invalide : refus', $annulation->annuler($idRakoto, '2027-13-40')['ok'], false);

titre('Annulation de haute saison (Vanille, 10 → 15 août 2027, net 1 458 000, versé 438 000)');
$annulerAout = function (string $jour): array {
    $db = baseDemo();
    $demande = demandeType(['arrivee' => '2027-08-10', 'depart' => '2027-08-15']);
    $reservation = (new Reservations($db))->reserver($demande, '2026-12-18');
    (new Annulation($db))->annuler($reservation['id'], $jour);
    $ligne = $db->query('SELECT net, verse, penalite, remboursement FROM reservation WHERE id = ' . $reservation['id'])->fetch();
    return [$ligne['net'], $ligne['verse'], $ligne['penalite'], $ligne['remboursement']];
};
essai('Le 13 juillet 2027 (28 jours) : pénalité 0, remboursement 438 000', $annulerAout('2027-07-13'), [1458000, 438000, 0, 438000]);
essai('Le 28 juillet 2027 (13 jours) : 70 % = 1 020 600, remboursement 0', $annulerAout('2027-07-28'), [1458000, 438000, 1020600, 0]);
essai('Le 6 août 2027 (4 jours) : 70 % = 1 020 600', $annulerAout('2027-08-06'), [1458000, 438000, 1020600, 0]);
essai('Le 7 août 2027 (3 jours) : 100 % = 1 458 000', $annulerAout('2027-08-07'), [1458000, 438000, 1458000, 0]);
essai('Reste dû le 7 août : 1 458 000 - 438 000 = 1 020 000',
    Annulation::calculer(1458000, 438000, 3, true)['reste_du'], 1020000);

titre('Seule la nuit d\'arrivée décide de la saison (R14), question 5');
essai('Arrivée le 14 juillet (moyenne), 13 jours avant : 30 %', Annulation::pourcentage(13, false), 30);
essai('Arrivée le 15 juillet (haute), 13 jours avant : 70 %', Annulation::pourcentage(13, true), 70);
$db = baseDemo();
$reservation = (new Reservations($db))->reserver(
    demandeType(['arrivee' => '2027-07-12', 'depart' => '2027-07-17']), '2026-12-18'
);
$db->exec('UPDATE reservation SET net = 1000000, verse = 0 WHERE id = ' . $reservation['id']);
(new Annulation($db))->annuler($reservation['id'], '2027-06-30'); // 12 jours avant, arrivée en saison moyenne
essai('Arrivée le 12 juillet (moyenne) avec des nuits de haute saison ensuite : seuils normaux, 30 % à 12 jours',
    (int) $db->query('SELECT penalite FROM reservation WHERE id = ' . $reservation['id'])->fetchColumn(), 300000);

titre('Une réservation annulée ne bloque plus le bungalow');
$db = baseDemo();
$idRasoa = (int) $db->query("SELECT id FROM reservation WHERE nom_client = 'Rasoa Miora'")->fetchColumn();
$disponibilite = new Disponibilite($db);
essai('Avant l\'annulation : Ylang 14 → 16 janvier occupé', $disponibilite->estLibre(1, '2027-01-14', '2027-01-16'), false);
(new Annulation($db))->annuler($idRasoa, '2026-12-18');
essai('Après l\'annulation : Ylang 14 → 16 janvier libre', $disponibilite->estLibre(1, '2027-01-14', '2027-01-16'), true);

titre('Affichage des montants (Argent::formater)');
essai('1 458 000 Ar avec espaces', \Bungalows\Argent::formater(1458000), '1 458 000 Ar');
essai('0 Ar', \Bungalows\Argent::formater(0), '0 Ar');
essai('Le message d\'annulation utilise ce format',
    str_contains((new Annulation(baseDemo()))->annuler(
        (int) baseDemo()->query("SELECT id FROM reservation WHERE arrivee = '2027-01-10'")->fetchColumn(), '2027-01-03'
    )['texte'], 'Pénalité : 136 800 Ar'), true);
