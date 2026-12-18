<?php
declare(strict_types=1);

use Bungalows\Argent;
use Bungalows\Devis;
use Bungalows\Remises;

// Jeux d'essai du niveau 2 : remises, taxe, acompte (R8 à R12) et exemples B, C, D, D2, F, G.

$db = baseDemo();

titre('Arrondis en entiers (Argent)');
essai('7 / 2 arrondi à 4 (0,5 vers le haut)', Argent::diviser(7, 2), 4);
essai('5 / 2 arrondi à 3', Argent::diviser(5, 2), 3);
essai('10 % de 1 332 000 = 133 200', Argent::pourcentage(1332000, 10), 133200);
essai('8 % de 936 000 = 74 880', Argent::pourcentage(936000, 8), 74880);
essai('Millier supérieur de 359 640 = 360 000', Argent::milliersSuperieur(359640), 360000);
essai('Millier supérieur d\'un millier exact reste inchangé', Argent::milliersSuperieur(360000), 360000);

titre('Remises (R8 à R10)');
essai('6 nuits : pas de remise de durée', Remises::pourcentageLongueDuree(6), 0);
essai('7 nuits : 10 %', Remises::pourcentageLongueDuree(7), 10);
essai('13 nuits : 10 %', Remises::pourcentageLongueDuree(13), 10);
essai('14 nuits : 15 %', Remises::pourcentageLongueDuree(14), 15);
essai('1 séjour terminé : pas de fidélité', Remises::pourcentageFidelite(1, false), 0);
essai('2 séjours terminés : 5 %', Remises::pourcentageFidelite(2, false), 5);
essai('4 séjours terminés : 5 %', Remises::pourcentageFidelite(4, false), 5);
essai('5 séjours terminés : 8 %', Remises::pourcentageFidelite(5, false), 8);
essai('Fidélité non applicable en haute saison (0 %, pas « écartée »)', Remises::pourcentageFidelite(5, true), 0);
essai('Non cumulables : la durée 10 % l\'emporte sur la fidélité 8 %',
    Remises::choisir(7, 5, false), ['type' => 'longue durée', 'pourcentage' => 10]);
essai('Fidélité retenue quand elle est la seule', Remises::choisir(5, 5, false), ['type' => 'fidélité', 'pourcentage' => 8]);
essai('Séjour de haute saison : seule la durée peut s\'appliquer', Remises::choisir(3, 5, true), ['type' => 'aucune', 'pourcentage' => 0]);

$remises = new Remises($db);
essai('Séjours terminés de Faly au 18/12/2026 : 5', $remises->sejoursTermines('faly@exemple.mg', '2026-12-18'), 5);
essai('Séjours terminés de Rakoto au 18/12/2026 : 2 (le séjour de janvier 2027 est futur)', $remises->sejoursTermines('rakoto@exemple.mg', '2026-12-18'), 2);
essai('Courriel avec espaces et majuscules : même client', $remises->sejoursTermines('  Faly@Exemple.MG ', '2026-12-18'), 5);
essai('Client inconnu : 0', $remises->sejoursTermines('inconnu@exemple.mg', '2026-12-18'), 0);
essai('Séjour terminé le jour du départ : il compte (départ le 14 mai 2026, date du jour = 14 mai)',
    $remises->sejoursTermines('faly@exemple.mg', '2026-05-14'), 4);
essai('La veille du départ, le séjour n\'est pas terminé',
    $remises->sejoursTermines('faly@exemple.mg', '2026-05-13'), 3);
$db->exec("UPDATE reservation SET statut = 'ANNULEE' WHERE email = 'faly@exemple.mg' AND arrivee = '2026-09-07'");
essai('Un séjour annulé ne compte pas', $remises->sejoursTermines('faly@exemple.mg', '2026-12-18'), 4);
$db = baseDemo();

titre('Taxe de séjour (R11) et acompte (R12)');
$devis = new Devis($db);
essai('Taxe : 2 adultes, 3 nuits = 12 000', $devis->taxe(2, 3), 12000);
essai('Taxe : plafonnée à 7 nuits (14 nuits = 28 000 pour 2 adultes)', $devis->taxe(2, 14), 28000);
essai('Taxe : les enfants ne comptent pas (calculée sur les adultes seulement)', $devis->taxe(3, 5), 30000);
essai('Acompte : 30 % de 1 198 800 = 359 640, arrondi à 360 000', $devis->acompte(1198800, false), 360000);
essai('Acompte : jamais plus que le net', $devis->acompte(500, false), 500);
essai('Acompte : net entier si arrivée dans moins de 7 jours', $devis->acompte(2340000, true), 2340000);

titre('Devis : exemples B, C, D, D2, F, G de l\'énoncé (date du jour 2026-12-18 sauf G)');
$b = devisDe($db, ['arrivee' => '2027-02-08', 'depart' => '2027-02-15']);
essai('B : durée 10 %', [$b['sous_total'], $b['remise_type'], $b['remise'], $b['net'], $b['taxe'], $b['acompte']],
    [1332000, 'longue durée', 133200, 1198800, 28000, 360000]);

$c = devisDe($db, ['arrivee' => '2027-02-08', 'depart' => '2027-02-15', 'email' => 'faly@exemple.mg']);
essai('C : même devis que B pour Faly (la durée 10 % écarte la fidélité 8 %)',
    [$c['remise_type'], $c['remise'], $c['net'], $c['acompte']], ['longue durée', 133200, 1198800, 360000]);

$d = devisDe($db, ['arrivee' => '2027-02-08', 'depart' => '2027-02-13', 'email' => 'faly@exemple.mg', 'adultes' => 3, 'enfants' => 1]);
essai('D : fidélité 8 %, 3 adultes + 1 enfant',
    [$d['nuits'], $d['sous_total'], $d['remise_type'], $d['remise'], $d['net'], $d['taxe'], $d['acompte']],
    [5, 936000, 'fidélité', 74880, 861120, 30000, 259000]);

$d2 = devisDe($db, ['arrivee' => '2027-02-08', 'depart' => '2027-02-13', 'email' => 'rakoto@exemple.mg']);
essai('D2 : fidélité 5 % pour Rakoto', [$d2['remise'], $d2['net'], $d2['taxe'], $d2['acompte']], [46800, 889200, 20000, 267000]);

$f = devisDe($db, ['id_bungalow' => 3, 'arrivee' => '2027-03-01', 'depart' => '2027-03-15']);
essai('F : 14 nuits, durée 15 %, taxe sur 7 nuits seulement',
    [$f['nuits'], $f['sous_total'], $f['remise'], $f['net'], $f['taxe'], $f['acompte']],
    [14, 3700000, 555000, 3145000, 28000, 944000]);

$g = devisDe($db, ['id_bungalow' => 3, 'arrivee' => '2027-03-01', 'depart' => '2027-03-11'], '2027-02-26');
essai('G : arrivée dans moins de 7 jours, net entier exigé',
    [$g['nuits'], $g['sous_total'], $g['remise'], $g['net'], $g['taxe'], $g['acompte'], $g['acompte_total']],
    [10, 2600000, 260000, 2340000, 28000, 2340000, true]);

$septJours = devisDe($db, ['arrivee' => '2027-02-10', 'depart' => '2027-02-13'], '2027-02-03');
essai('Arrivée dans exactement 7 jours : acompte de 30 % (pas le net entier)', $septJours['acompte_total'], false);
$sixJours = devisDe($db, ['arrivee' => '2027-02-10', 'depart' => '2027-02-13'], '2027-02-04');
essai('Arrivée dans 6 jours : net entier', $sixJours['acompte_total'], true);

titre('Lignes affichées par la page');
$lignes = Devis::lignes($a = devisDe($db, ['arrivee' => '2027-02-04', 'depart' => '2027-02-07']));
essai('Le nombre de nuits est du texte (sinon la page écrirait « 3 Ar »)', $lignes[0], ['Nombre de nuits', '3']);
essai('Les montants sont des entiers', is_int($lignes[1][1]) && is_int($lignes[3][1]) && is_int($lignes[6][1]), true);
