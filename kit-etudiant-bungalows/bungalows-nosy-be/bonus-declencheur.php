<?php
declare(strict_types=1);

/**
 * Démonstration du bonus B : deux INSERT directs, sans passer par l'application.
 * Lancer : php bonus-declencheur.php   (base en mémoire : la vraie base n'est pas touchée)
 */
require __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;

$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__ . '/seed.sql'));
$db->exec(file_get_contents(__DIR__ . '/bonus-declencheur.sql'));

$insertion = $db->prepare(
    "INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, net, taxe, verse, cree_le)
     VALUES (1, :nom, :email, :arrivee, :depart, 2, 0, 360000, 12000, 108000, '2026-12-18')"
);

$essais = [
    ['Premier Client', 'premier@exemple.mg', '2027-03-20', '2027-03-23'],
    ['Second Client', 'second@exemple.mg', '2027-03-22', '2027-03-25'],
    ['Arrivée le jour du départ', 'suivant@exemple.mg', '2027-03-23', '2027-03-25'],
];
foreach ($essais as [$nom, $email, $arrivee, $depart]) {
    try {
        $insertion->execute(['nom' => $nom, 'email' => $email, 'arrivee' => $arrivee, 'depart' => $depart]);
        echo "INSERT Ylang $arrivee -> $depart ($nom) : accepté\n";
    } catch (PDOException $e) {
        echo "INSERT Ylang $arrivee -> $depart ($nom) : refusé, " . $e->getMessage() . "\n";
    }
}

// Le déclencheur de modification : « ressusciter » une réservation annulée qui chevauche est refusé aussi.
$db->exec("UPDATE reservation SET statut = 'ANNULEE' WHERE nom_client = 'Premier Client'");
$db->exec("INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, net, taxe, verse, cree_le)
           VALUES (1, 'Remplaçant', 'remplacant@exemple.mg', '2027-03-20', '2027-03-22', 2, 0, 360000, 12000, 108000, '2026-12-18')");
try {
    $db->exec("UPDATE reservation SET statut = 'CONFIRMEE' WHERE nom_client = 'Premier Client'");
    echo "UPDATE (réactivation) : accepté\n";
} catch (PDOException $e) {
    echo 'UPDATE (réactivation de l\'annulée sur un séjour déjà repris) : refusé, ' . $e->getMessage() . "\n";
}
