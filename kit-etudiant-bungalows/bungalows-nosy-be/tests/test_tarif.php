<?php
declare(strict_types=1);

use Bungalows\Saison;
use Bungalows\Tarif;

// Jeux d'essai du niveau 2 : saisons, week-end, séjour minimal (R5, R6, R7) et exemples A, E, H.

$db = baseDemo();

titre('Saison de chaque nuit (R5) : bornes incluses');
$attendus = [
    '2027-04-30' => 100, '2027-05-01' => 120, '2027-07-14' => 120, '2027-07-15' => 150,
    '2027-09-15' => 150, '2027-09-16' => 120, '2027-11-30' => 120, '2027-12-01' => 100,
    '2027-12-14' => 100, '2027-12-15' => 150, '2027-12-31' => 150, '2028-01-01' => 150,
    '2028-01-05' => 150, '2028-01-06' => 100,
];
foreach ($attendus as $nuit => $coefficient) {
    essai("Coefficient du $nuit", Saison::coefficient($nuit), $coefficient);
}

titre('Prix d\'une nuit, Vanille 180 000 Ar (R6)');
essai('Jeudi 4 février 2027 (basse saison, semaine)', Tarif::prixNuit(180000, '2027-02-04'), 180000);
essai('Vendredi 5 février 2027 (week-end +20 %)', Tarif::prixNuit(180000, '2027-02-05'), 216000);
essai('Samedi 6 février 2027 (week-end +20 %)', Tarif::prixNuit(180000, '2027-02-06'), 216000);
essai('Dimanche 7 février 2027 (pas de majoration)', Tarif::prixNuit(180000, '2027-02-07'), 180000);
essai('Vendredi 16 juillet 2027 (haute saison + week-end : 150 % x 120 %)', Tarif::prixNuit(180000, '2027-07-16'), 324000);
essai('Le départ n\'est pas une nuit : 4 → 7 février = 3 nuits', count(Tarif::detailNuits(180000, '2027-02-04', '2027-02-07')), 3);
essai('Arrondi à l\'ariary le plus proche (0,5 vers le haut) : base 5 Ar à 120 % = 6 Ar', Tarif::prixNuit(5, '2027-05-03'), 6);

titre('Séjour minimal (R7)');
essai('24 → 27 décembre 2027 : refus (5 nuits minimum)',
    contient(refusDe($db, demandeType(['arrivee' => '2027-12-24', 'depart' => '2027-12-27']), '2026-12-18'), 'minimal de 5 nuits'), true);
essai('14 → 16 juillet 2027 : refus (3 nuits minimum, la nuit du 15 est de haute saison)',
    contient(refusDe($db, demandeType(['arrivee' => '2027-07-14', 'depart' => '2027-07-16'])), 'minimal de 3 nuits'), true);
essai('20 → 23 décembre 2027 : accepté (3 nuits en haute saison)',
    refusDe($db, demandeType(['arrivee' => '2027-12-20', 'depart' => '2027-12-23'])), []);
essai('Nuit du 31 décembre seule : 5 nuits minimum (la période de Noël traverse le changement d\'année)',
    contient(refusDe($db, demandeType(['arrivee' => '2027-12-31', 'depart' => '2028-01-01'])), 'minimal de 5 nuits'), true);
essai('Le 1er janvier est encore une nuit de Noël',
    Saison::sejourMinimal(['2028-01-01']), 5);
essai('Une seule nuit de haute saison dans le séjour suffit (nuit du 15 juillet) : 3 nuits',
    Saison::sejourMinimal(['2027-07-14', '2027-07-15']), 3);
essai('Hors haute saison : 1 nuit suffit', refusDe($db, demandeType(['arrivee' => '2027-02-10', 'depart' => '2027-02-11'])), []);

titre('Devis : exemples A, E et H de l\'énoncé');
$a = devisDe($db, ['arrivee' => '2027-02-04', 'depart' => '2027-02-07']);
essai('A : sous-total, remise, net, taxe, acompte',
    [$a['nuits'], $a['sous_total'], $a['remise'], $a['net'], $a['taxe'], $a['acompte']],
    [3, 612000, 0, 612000, 12000, 184000]);

$e = devisDe($db, ['arrivee' => '2027-07-13', 'depart' => '2027-07-18', 'email' => 'faly@exemple.mg']);
essai('E : pas de fidélité en haute saison',
    [$e['nuits'], $e['sous_total'], $e['remise_type'], $e['net'], $e['taxe'], $e['acompte']],
    [5, 1350000, 'aucune', 1350000, 20000, 405000]);

$h = devisDe($db, ['arrivee' => '2027-12-28', 'depart' => '2028-01-03', 'enfants' => 2]);
essai('H : séjour de fin d\'année, enfants exonérés de la taxe',
    [$h['nuits'], $h['sous_total'], $h['remise'], $h['net'], $h['taxe'], $h['acompte']],
    [6, 1728000, 0, 1728000, 24000, 519000]);
