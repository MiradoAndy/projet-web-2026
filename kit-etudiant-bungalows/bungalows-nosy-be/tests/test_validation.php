<?php
declare(strict_types=1);

// Jeux d'essai du niveau 1 : validation de la demande (R1, R3, R4). Date du jour : 2026-12-18.

$db = baseDemo();
titre('Validation de la demande (R1, R3, R4)');

// R3 : capacité = adultes + enfants/2 arrondi au supérieur
essai('Ylang 2 adultes + 1 enfant : capacité refusée (3 places pour 2)',
    contient(refusDe($db, demandeType(['id_bungalow' => 1, 'enfants' => 1])), 'Capacité dépassée'), true);
essai('Vanille 2 adultes + 4 enfants : accepté (2 + 2 = 4 places)',
    refusDe($db, demandeType(['enfants' => 4])), []);
essai('Vanille 2 adultes + 5 enfants : capacité refusée (2 + 3 = 5 places pour 4)',
    contient(refusDe($db, demandeType(['enfants' => 5])), 'Capacité dépassée'), true);

// R4 : au moins un adulte, 30 nuits au plus
essai('Vanille 0 adulte + 1 enfant : « au moins un adulte »',
    refusDe($db, demandeType(['adultes' => 0, 'enfants' => 1])), ['Il faut au moins un adulte.']);
essai('Vanille 10 février → 13 mars : plus de 30 nuits',
    contient(refusDe($db, demandeType(['depart' => '2027-03-13'])), '30 nuits au plus'), true);
essai('Vanille 30 nuits pile (10 février → 12 mars) : accepté sur la durée',
    contient(refusDe($db, demandeType(['depart' => '2027-03-12'])), '30 nuits au plus'), false);

// R1 : dates
essai('30 février 2027 : date invalide, seul ce refus s\'affiche',
    refusDe($db, demandeType(['arrivee' => '2027-02-30', 'depart' => '2027-03-04'])),
    ['La date d\'arrivée n\'est pas une date valide (AAAA-MM-JJ).']);
essai('2027-2-5 : format refusé',
    contient(refusDe($db, demandeType(['arrivee' => '2027-2-5'])), 'n\'est pas une date valide'), true);
essai('Départ = arrivée : refus',
    refusDe($db, demandeType(['depart' => '2027-02-10'])), ['Le départ doit être strictement après l\'arrivée.']);
essai('Ylang 10 → 12 décembre 2026 : arrivée dans le passé',
    refusDe($db, demandeType(['id_bungalow' => 1, 'arrivee' => '2026-12-10', 'depart' => '2026-12-12'])),
    ['L\'arrivée ne peut pas être dans le passé.']);
essai('Arrivée le jour même : permise',
    contient(refusDe($db, demandeType(['arrivee' => '2026-12-18', 'depart' => '2026-12-20'])), 'passé'), false);

// Autres refus
essai('Bungalow inexistant : refus',
    refusDe($db, demandeType(['id_bungalow' => 99])), ['Ce bungalow n\'existe pas.']);
essai('Nombre d\'enfants négatif : refus',
    contient(refusDe($db, demandeType(['enfants' => -2])), 'négatif'), true);
essai('Un nombre négatif donne un seul refus (pas de « au moins un adulte » en plus)',
    refusDe($db, demandeType(['adultes' => -1])), ['Le nombre d\'adultes et d\'enfants ne peut pas être négatif.']);
essai('Refus de durée, d\'adulte et de capacité ensemble',
    count(refusDe($db, demandeType(['depart' => '2027-03-13', 'adultes' => 0, 'enfants' => 9]))), 3);
essai('Date du jour invalide : refus',
    contient(refusDe($db, demandeType(), '2026-13-40'), 'date du jour'), true);
