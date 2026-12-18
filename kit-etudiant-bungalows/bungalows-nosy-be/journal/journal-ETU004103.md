# Journal de bord individuel

**Nom et prénom :** ANDRIAVONONA Kanty Elnathan
**Numéro étudiant :** ETU004103
**Binôme avec :** RAKOTOZAFY Andriamirado Andy (ETU004356)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 12h12 | 1 | Requête SQL de disponibilité : réservations `CONFIRMEE` et fermetures (R2) | `ca49436` | Ylang 14 → 16, 13 → 15, 12 → 16 et 16 → 18 janvier ; Vanille 2 → 4 mars, 27 février → 1er mars, 8 → 10 mars | Une seule requête compte les deux sortes de conflits ; `<` strict, donc un départ et une arrivée le même jour sont compatibles |
| 2 | 18/12 12h56 | 1 | Disponibilité branchée dans `Controle` (uniquement si la demande est valide) | `b6e1c35` | `curl` sur les 7 cas de disponibilité du niveau 1 | La disponibilité n'est contrôlée qu'après la validation, comme l'exige l'énoncé |
| 3 | 18/12 13h13 | 1 | Tests de disponibilité | `47241a9` | 16 essais réussis, dont réservation annulée et paramètre « ignorer » | Une réservation `ANNULEE` ne bloque plus : essai fait en changeant le statut |
| 4 | 18/12 13h24 | 1 | Relecture : garde contre une période à l'envers dans `Disponibilite` | `1c8f1b3` | Exception si départ <= arrivée, 33 essais réussis | Remarque de Mirado (voir relectures) |
| 5 | 18/12 13h47 | 2 | Classe `Argent` : arrondis en entiers | `5de403d` | 7/2 donne 4, 5/2 donne 3, 10 % de 1 332 000 = 133 200, 359 640 arrondi à 360 000 | Aucun `float` : tout passe par `intdiv(2 * numérateur + dénominateur, 2 * dénominateur)` |
| 6 | 18/12 14h20 | 2 | Remises de durée et de fidélité (R8 à R10) | `3321390` | Faly : 5 séjours terminés, Rakoto : 2, inconnu : 0 ; durée 10 % retenue contre fidélité 8 % | Fidélité « non applicable » en haute saison (0 %), différent de « écartée » par le non-cumul |
| 7 | 18/12 14h31 | 2 | Devis : taxe, acompte, assemblage (R11, R12) | `09e761c` | Les 9 exemples A à H de l'énoncé, en vrai calcul | L'acompte est arrondi à l'ariary supérieur puis au millier supérieur, sans nombre à virgule |
| 8 | 18/12 14h39 | 2 | Affichage du devis complet dans `POST /devis` | `e287ec4` | Faly, Vanille 8 → 13 février, 3 adultes + 1 enfant : acompte 259 000 Ar | Les montants sont des entiers, le nombre de nuits est du texte (sinon « 5 Ar » s'afficherait) |
| 9 | 18/12 14h53 | 2 | Tests des remises, de la taxe et de l'acompte | `b83daa5` | 41 nouveaux essais, exemples B, C, D, D2, F, G | Au premier lancement un essai a échoué : mon attendu était faux (un séjour dont le départ est le jour même est terminé) |
| 10 | 18/12 15h03 | 2 | Relecture : `taxe` et `acompte` deviennent statiques | `5d28377` | 105 essais réussis | Remarque de Mirado (voir relectures) |
| 11 | 18/12 15h41 | 3 | Réservation sûre : `BEGIN IMMEDIATE`, `COMMIT`/`ROLLBACK` dans un `finally`, route `POST /reserver` (R15) | `06834cb` | Vanille 10 → 15 août 2027 : net 1 458 000, taxe 20 000, acompte 438 000 ; le même séjour une seconde fois : refusé | `BEGIN IMMEDIATE` et non `beginTransaction()` (mode différé) ; le délai d'attente de SQLite passe de 60 à 5 secondes dans `Base` |
| 12 | 18/12 15h50 | 3 | `concurrence.php` et réponses aux questions 6 et 7 | `9885fa9` | Sans verrou : 2 réservations pour le même bungalow ; avec verrou : « database is locked » puis un seul séjour | Pour voir le refus tout de suite, `PDO::ATTR_TIMEOUT` vaut 0 dans le script |
| 13 | 18/12 16h02 | 3 | Tests de réservation et des séjours terminés (R9) | `f19993b` | 20 essais : doublon refusé, annulée puis recréée, exception pendant la réservation, séjour annulé ou futur non compté | La base reste utilisable après une exception (le `finally` ferme la transaction) |
| 14 | 18/12 16h06 | Bonus | Bonus A : prochaine arrivée libre, formulaire et affichage dans la page | `d33feda` | Ylang 3 nuits dès le 8 janvier : le 16 ; Vanille 4 nuits dès le 26 février : le 8 mars (fermeture) ; aucune dans l'année : `null` | Réutilise `Disponibilite::estLibre` : réservations et fermetures déjà gérées |
| 15 | 18/12 16h18 | 3 | Relecture : des tests de transaction qui détectent vraiment une transaction ouverte | `0a7405e` | Les tests échouent si le `ROLLBACK` est retiré ; 177 essais réussis | Remarque de Mirado (voir relectures) ; voir le bogue instructif de `NOTES.md` |
| 16 | 18/12 16h23 | 3 | Captures d'écran : une réservation et une annulation | `9ced728` | Réservation de Faly (acompte 259 000 Ar) et annulation de Rakoto le 3 janvier (pénalité 136 800 Ar) | Pages enregistrées avec `curl` puis photographiées avec Edge sans fenêtre |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `ff9b837` | Un nombre d'adultes négatif donne deux refus qui se contredisent (« au moins un adulte » et « négatif ») : n'en garder qu'un | `628f069` |
| 2 | `631189c` | Les constantes de `Saison` (Noël, séjour minimal) sont au milieu de la classe : les regrouper en tête pour trouver tous les chiffres au même endroit | `8289b45` |
| 3 | `b935391` | Le formatage des montants (`number_format`) est écrit deux fois, dans `Annulation` et dans la route : le mettre dans `Argent::formater` | `1d916f5` |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` (vérifiée en ligne) | `1c8f1b3` |
| 2 | `niveau-2` | `5d28377` |
| 3 | `niveau-3` (posée par Mirado, vérifiée en ligne) | `0a7405e` |
