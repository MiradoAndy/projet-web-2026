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
| 8 | 18/12 13h58 | 2 | Saison de chaque nuit et prix d'une nuit avec le week-end (R5, R6) | `f87770e` | Vanille jeudi 4 février : 180 000 ; vendredi 5 février : 216 000 ; vendredi 16 juillet : 324 000 ; bornes 1er mai, 14 et 15 juillet, 15 décembre | La haute saison de fin d'année est coupée en deux périodes (15 → 31 décembre, 1er → 5 janvier) : « ou », pas « et » |
| 9 | 18/12 14h09 | 2 | Séjour minimal (R7) branché dans `Controle` | `631189c` | 24 → 27 décembre 2027 : refus (5 nuits) ; 14 → 16 juillet : refus (3 nuits) ; 20 → 23 décembre : accepté | On teste TOUTES les nuits, et la période de Noël traverse le 31 décembre : une nuit du 31 décembre seule est refusée |
| 10 | 18/12 14h47 | 2 | Tests des saisons, des prix et du séjour minimal | `5cbd67c` | 31 nouveaux essais, exemples A, E et H du devis | Dimanche non majoré, vendredi et samedi majorés, arrondi à 0,5 vérifié avec un petit prix |
| 11 | 18/12 14h59 | 2 | Relecture : constantes de `Saison` regroupées en tête de classe | `8289b45` | 105 essais réussis | Remarque de Kanty (voir relectures) |
| 12 | 18/12 15h22 | 3 | Table de décision de l'annulation dans `NOTES.md` | `4a1f2ac` | Valeurs juste sous et sur chaque seuil, hors haute saison et en haute saison | Seuils de haute saison = seuils normaux doublés (14 → 28, 7 → 14, 2 → 4) |
| 13 | 18/12 15h31 | 3 | Annulation (R13, R14) et route `POST /annuler/@id` | `b935391` | Rakoto : 27 décembre, 3 janvier, 5 janvier ; Vanille 10 → 15 août : 13 juillet, 28 juillet, 6 et 7 août | Seule la nuit d'arrivée décide de la saison ; la suppression est logique (statut `ANNULEE`) |
| 14 | 18/12 15h57 | 3 | Tests de l'annulation | `d91f726` | 43 essais : paliers, refus (inconnue, déjà annulée, séjour terminé), réservation annulée qui ne bloque plus | Tous réussis au premier lancement |
| 15 | 18/12 16h11 | Bonus | Bonus B : déclencheurs `BEFORE INSERT` et `BEFORE UPDATE`, questions 5 et bonus | `8a4b5c0` | `php bonus-declencheur.php` : le second `INSERT` est refusé avec `CHEVAUCHEMENT` | La démonstration d'origine se trompait : un séjour de remplacement chevauchait un autre `INSERT`, corrigé |
| 16 | 18/12 16h15 | 3 | Relecture : format des montants factorisé dans `Argent::formater` | `1d916f5` | 177 essais réussis | Remarque de Kanty (voir relectures) |
| 17 | 18/12 16h21 | 3 | Captures d'écran : un devis et un refus | `6468d35` | Faly 8 → 13 février (acompte 259 000 Ar) et Ylang 2 adultes + 1 enfant (capacité) | Pages enregistrées avec `curl` puis photographiées avec Edge sans fenêtre |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `ca49436` | `Disponibilite` accepte une période à l'envers (départ avant l'arrivée) et la déclare « libre » : lever une exception | `1c8f1b3` |
| 2 | `09e761c` | `taxe` et `acompte` de `Devis` ne lisent pas la base : en faire des méthodes statiques, comme `Remises::choisir`, pour les tester sans créer un `Devis` | `5d28377` |
| 3 | `06834cb` | Le test « transaction fermée » utilise `PDO::inTransaction()`, qui ne voit pas un `BEGIN IMMEDIATE` envoyé avec `exec()` : il réussit toujours. Détecter vraiment une transaction ouverte | `0a7405e` |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `1c8f1b3` |
| 2 | `niveau-2` (posée par Kanty) | |
| 3 | `niveau-3` | `0a7405e` |
