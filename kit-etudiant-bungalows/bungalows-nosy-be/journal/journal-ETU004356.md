# Journal de bord individuel

**Nom et prénom :** RAKOTOZAFY Andriamirado Andy
**Numéro étudiant :** ETU004356
**Binôme avec :** ANDRIAVONONA Kanty Elnathan (ETU004103)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 11h45 | 0 | Projet de départ poussé sur le dépôt public | `3c8d8ea` | Page d'accueil affichée (HTTP 200), `vendor/` et la base SQLite ignorés | `.gitignore` posé à la racine du dépôt car le dépôt contient aussi `todo.todo` et les exemples |
| 2 | 18/12 12h03 | 0 | Architecture et répartition du travail dans `NOTES.md` | `e94eca4` | Relecture de l'énoncé, tableau A/B | Une classe = un seul auteur, signatures de `Saison` et `Tarif` fixées avant le niveau 2 |
| 3 | 18/12 12h24 | 1 | Validation des dates (R1) | `9ed68e4` | 30 février 2027, `2027-2-5`, départ = arrivée, arrivée le 10 décembre 2026 | `Dates::lire` compare le texte exact : `2027-2-5` est refusée sans code en plus |
| 4 | 18/12 12h35 | 1 | Durée, adulte et capacité (R3, R4) | `ff9b837` | Vanille 2/5 enfants, 0 adulte + 1 enfant, 10 février → 13 mars | Découpage de la validation en `erreursFormat` et `erreursPeriode` : une date mal écrite s'affiche seule, et on ne compte jamais les nuits avant d'être sûr des dates |
| 5 | 18/12 12h47 | 1 | Classe `Controle` et route `POST /devis` | `e67fc38` | `curl` : 30 février, capacité Ylang, demande acceptable Vanille, bungalow inconnu | La route reste courte : tout est dans `Controle` |
| 6 | 18/12 13h06 | 1 | Tests de validation et outillage de tests (`tests/`) | `4b3a2dd` | 15 essais réussis, dont 30 nuits pile et nombre négatif | Pas de bibliothèque : `php tests/run.php` suffit |
| 7 | 18/12 13h19 | 1 | Relecture : un nombre négatif donne un seul refus | `628f069` | Adultes = -1 : un seul refus, 32 essais réussis | Remarque de Kanty (voir relectures) |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `ca49436` | `Disponibilite` accepte une période à l'envers (départ avant l'arrivée) et la déclare « libre » : lever une exception | `1c8f1b3` |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `1c8f1b3` |
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
