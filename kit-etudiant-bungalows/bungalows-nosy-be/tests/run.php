<?php
declare(strict_types=1);

/** Lance tous les fichiers tests/test_*.php puis affiche le bilan. Code de sortie 1 s'il y a un échec. */
require __DIR__ . '/outils.php';

foreach (glob(__DIR__ . '/test_*.php') as $fichier) {
    require $fichier;
}

$bilan = $GLOBALS['essais'];
echo "\n" . $bilan['reussis'] . ' essai(s) réussi(s), ' . $bilan['rates'] . " raté(s).\n";
exit($bilan['rates'] === 0 ? 0 : 1);
