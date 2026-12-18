<?php
declare(strict_types=1);

use Bungalows\Disponibilite;

// Jeux d'essai du niveau 1 : disponibilité (R2). Date du jour : 2026-12-18.

$db = baseDemo();
$disponibilite = new Disponibilite($db);
titre('Disponibilité (R2) : chevauchement, annulations, fermetures');

/** Refus de disponibilité pour une demande Ylang (1) ou Vanille (2), adultes = 2. */
$occupe = fn (int $bungalow, string $arrivee, string $depart) => $disponibilite->estLibre($bungalow, $arrivee, $depart) === false;

// Tableau de chevauchement de l'énoncé (Rasoa occupe Ylang du 14 au 16 janvier ; Rakoto du 10 au 14)
essai('Ylang 14 → 16 janvier : occupé (séjour de Rasoa)', $occupe(1, '2027-01-14', '2027-01-16'), true);
essai('Ylang 13 → 15 janvier : occupé (une nuit en commun)', $occupe(1, '2027-01-13', '2027-01-15'), true);
essai('Ylang 12 → 16 janvier : occupé', $occupe(1, '2027-01-12', '2027-01-16'), true);
essai('Ylang 16 → 18 janvier : libre (arrivée le jour d\'un départ)', $occupe(1, '2027-01-16', '2027-01-18'), false);
essai('Ylang 8 → 10 janvier : libre (départ le jour d\'une arrivée)', $occupe(1, '2027-01-08', '2027-01-10'), false);
essai('Séjour contenu dans un autre (12 → 13 janvier) : occupé', $occupe(1, '2027-01-12', '2027-01-13'), true);
essai('Même période exacte (10 → 14 janvier) : occupé', $occupe(1, '2027-01-10', '2027-01-14'), true);

// Fermeture de Vanille : du 1er mars (inclus) au 8 mars (exclu)
essai('Vanille 2 → 4 mars : occupé (fermeture)', $occupe(2, '2027-03-02', '2027-03-04'), true);
essai('Vanille 27 février → 1er mars : libre (départ le jour de la fermeture)', $occupe(2, '2027-02-27', '2027-03-01'), false);
essai('Vanille 8 → 10 mars : libre (arrivée le jour de la réouverture)', $occupe(2, '2027-03-08', '2027-03-10'), false);
essai('Le message distingue la fermeture de l\'occupation',
    contient($disponibilite->refus(2, '2027-03-02', '2027-03-04'), 'fermé'), true);

// Autres bungalows : pas d'interférence
essai('Vanille 14 → 16 janvier : libre (la réservation est dans Ylang)', $occupe(2, '2027-01-14', '2027-01-16'), false);

// Réservation annulée : ne bloque plus
$db->exec("UPDATE reservation SET statut = 'ANNULEE' WHERE nom_client = 'Rasoa Miora'");
essai('Ylang 14 → 16 janvier après annulation de Rasoa : libre', $occupe(1, '2027-01-14', '2027-01-16'), false);

// Paramètre « ignorer une réservation » (modification d'un séjour existant)
$db->exec("UPDATE reservation SET statut = 'CONFIRMEE' WHERE nom_client = 'Rasoa Miora'");
$idRasoa = (int) $db->query("SELECT id FROM reservation WHERE nom_client = 'Rasoa Miora'")->fetchColumn();
essai('Ylang 14 → 16 janvier en ignorant la réservation de Rasoa : libre',
    $disponibilite->estLibre(1, '2027-01-14', '2027-01-16', $idRasoa), true);
essai('Ylang 14 → 16 janvier sans ignorer : occupé', $disponibilite->estLibre(1, '2027-01-14', '2027-01-16'), false);

// Garde : une période à l'envers est une erreur de programmation, pas un bungalow « libre »
try {
    $disponibilite->estLibre(1, '2027-01-16', '2027-01-14');
    $refusee = false;
} catch (InvalidArgumentException $e) {
    $refusee = true;
}
essai('Période à l\'envers : exception au lieu de « libre »', $refusee, true);

// Contrôle complet par la route : les refus de disponibilité passent par Controle
essai('Demande valide sur Ylang 14 → 16 janvier : refus « occupé »',
    contient(refusDe($db, demandeType(['id_bungalow' => 1, 'arrivee' => '2027-01-14', 'depart' => '2027-01-16'])), 'occupé'), true);
