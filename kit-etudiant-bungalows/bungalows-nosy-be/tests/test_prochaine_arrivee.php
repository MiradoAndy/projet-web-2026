<?php
declare(strict_types=1);

use Bungalows\Disponibilite;

// Bonus A : première date d'arrivée libre pour un nombre de nuits consécutives.

titre('Prochaine arrivée libre (bonus A)');
$db = baseDemo();
$disponibilite = new Disponibilite($db);

essai('Ylang 3 nuits dès le 8 janvier 2027 : le 16 (10 → 14 et 14 → 16 sont pris)',
    $disponibilite->prochaineArrivee(1, 3, '2027-01-08'), '2027-01-16');
essai('Vanille 4 nuits dès le 26 février 2027 : le 8 mars (fermée du 1er au 8 mars, 8 exclu)',
    $disponibilite->prochaineArrivee(2, 4, '2027-02-26'), '2027-03-08');
essai('Une période déjà libre : la date de début elle-même',
    $disponibilite->prochaineArrivee(3, 3, '2027-01-30'), '2027-01-30');
essai('Baobab 3 nuits dès le 1er février 2027 : le 9 (occupé du 2 au 9)',
    $disponibilite->prochaineArrivee(3, 3, '2027-02-01'), '2027-02-09');
essai('Les nuits doivent être consécutives : Ylang 2 nuits dès le 14 janvier est libre à partir du 16',
    $disponibilite->prochaineArrivee(1, 2, '2027-01-14'), '2027-01-16');

$db->exec("INSERT INTO fermeture (id_bungalow, debut, fin, motif) VALUES (1, '2027-01-01', '2029-01-01', 'Fermé deux ans')");
essai('Aucune arrivée libre dans l\'année : null', $disponibilite->prochaineArrivee(1, 3, '2027-01-08'), null);
