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

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `ff9b837` | Un nombre d'adultes négatif donne deux refus qui se contredisent (« au moins un adulte » et « négatif ») : n'en garder qu'un | `628f069` |
| 2 | `631189c` | Les constantes de `Saison` (Noël, séjour minimal) sont au milieu de la classe : les regrouper en tête pour trouver tous les chiffres au même endroit | `8289b45` |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` (vérifiée en ligne) | `1c8f1b3` |
| 2 | `niveau-2` | `5d28377` |
| 3 | `niveau-3` | |
