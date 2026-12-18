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

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `ff9b837` | Un nombre d'adultes négatif donne deux refus qui se contredisent (« au moins un adulte » et « négatif ») : n'en garder qu'un | `628f069` |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` (vérifiée en ligne) | `1c8f1b3` |
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
