# Notes du binôme

**Binôme :** RAKOTOZAFY Andriamirado Andy (A) et ANDRIAVONONA Kanty Elnathan (B)
**Groupe / classe :** P18-A

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4), route `POST /devis` | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal (R5 à R7) | Remises, taxe, acompte (R8 à R12) |
| 3 | Annulation (R13, R14) | Réservation sûre (R9, R15), `concurrence.php` |
| Bonus | B : déclencheur SQL | A : prochaine arrivée libre |

Règle de travail : une classe a un seul auteur. Après chaque niveau, chacun relit le code de l'autre.

## Architecture choisie

Classes créées dans `src/` (espace de noms `Bungalows`). Les routes de `public/index.php` restent courtes : elles lisent la demande, appellent une classe, puis affichent le résultat.

| Classe | Auteur | Rôle |
|---|---|---|
| `Argent` | B | Arrondis en entiers (0,5 vers le haut), pourcentages, millier supérieur. Aucun `float`. |
| `Validation` | A | R1, R3, R4 : renvoie la liste des refus (texte), vide si la demande est valide. |
| `Disponibilite` | B | R2 : une requête SQL compte les réservations `CONFIRMEE` et les fermetures en conflit. Peut ignorer une réservation. |
| `Controle` | A | Enchaîne les contrôles dans l'ordre de l'énoncé (validation, séjour minimal, disponibilité). Sert à `/devis` et `/reserver`. |
| `Saison` | A | R5 (coefficient d'une nuit), R7 (séjour minimal), détection de la haute saison. |
| `Tarif` | A | R6 : prix d'une nuit, détail nuit par nuit, sous-total. |
| `Remises` | B | R8 à R10 : remise de durée, remise de fidélité (comptage SQL), choix de la plus forte. |
| `Devis` | B | Assemble le devis : remise, net, taxe (R11), total, acompte (R12), lignes à afficher. |
| `Reservations` | B | R15 : transaction `BEGIN IMMEDIATE`, contrôles, insertion. |
| `Annulation` | A | R13, R14 : paliers, pénalité, remboursement, reste dû, annulation logique. |

Conventions : dates en texte `AAAA-MM-JJ`, montants en entiers (ariary), la date du jour est toujours un paramètre. Les règles chiffrées sont des constantes nommées en tête de classe.

Signatures convenues entre A et B : `Saison::coefficient(string $nuit): int`, `Saison::estHaute(string $nuit): bool`, `Tarif::detailNuits(int $prixBase, string $arrivee, string $depart): array` (liste de `[nuit, prix]`), `Validation::erreurs(...)` renvoie un tableau de textes.

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | `2027-2-5` (sans zéros) et 30 février | Refusés : on compare le texte exact lu par `Dates::lire` | Essais de `tests/test_validation.php` et `curl` |
| 2 | R2 | Arrivée le jour d'un départ (Ylang 16 → 18 janvier) | Acceptée : comparaisons strictes `<` dans la requête | Essai `Ylang 16 → 18 janvier : libre` |
| 3 | R2 | Départ le jour du début d'une fermeture, arrivée le jour de la réouverture (Vanille) | Acceptés : une fermeture est traitée comme une réservation (début inclus, fin exclue) | Essais du 27 février → 1er mars et du 8 → 10 mars |
| 4 | R3 | 2 adultes + 1 enfant dans Ylang (2 places) | Refusé : un enfant seul occupe une place entière (arrondi supérieur) | Essai Ylang 2 + 1 |
| 5 | R4 | Séjour de 30 nuits pile, puis de 31 nuits | 30 acceptées, 31 refusées | Essais 10 février → 12 mars et → 13 mars |
| 6 | R1 | Nombre d'adultes négatif | Un seul refus « nombre négatif » (pas de second refus « au moins un adulte ») | Essai de la relecture du niveau 1 |
| 7 | R5, R7 | Nuit du 31 décembre ou du 1er janvier : la période de Noël traverse le changement d'année | Test « 12-24 ou 01-01 » sur le mois et le jour ; la haute saison de fin d'année est coupée en deux périodes | Essais « nuit du 31 décembre seule » et « 1er janvier » |
| 8 | R9 | Séjour dont le départ est le jour même de la date du jour | Il est terminé (départ à la date du jour ou avant) ; la veille, il ne l'est pas | Essais Faly au 14 mai et au 13 mai 2026 |
| 9 | R12 | Arrivée dans exactement 7 jours, puis dans 6 jours | 7 jours : acompte de 30 % ; moins de 7 : net entier | Essais au 3 et au 4 février 2027 |
| 10 | R12 | Acompte supérieur au net sur un très petit net | L'acompte est plafonné au net | Essai `Devis::acompte(500)` |
| 11 | R13 | Annulation après l'arrivée mais avant le départ (arrivée dépassée) | Acceptée, pénalité de 100 % du net ; refusée seulement à partir du jour du départ | Essais « le 13 janvier » et « le 14 janvier » pour Rakoto |
| 12 | R14 | Arrivée le 14 juillet (moyenne) ou le 15 juillet (haute), annulée 13 jours avant | 30 % le 14 juillet, 70 % le 15 juillet : seule la nuit d'arrivée compte | Essais de `tests/test_annulation.php` |
| 13 | R2, R15 | Réservation annulée puis recréée à l'identique | Acceptée : l'annulée ne bloque plus | Essai « Après une annulation, recréer la même réservation » |
| 14 | R15 | Exception pendant la réservation, entre la vérification et l'insertion | `ROLLBACK` dans le `finally` : rien d'enregistré, la base reste utilisable | Essai avec une exception simulée |

## Table de décision de l'annulation

Pénalité en pourcentage du **net**. Jours avant l'arrivée = date d'arrivée - date d'annulation. La saison est celle de la **nuit d'arrivée seulement** (R14) : haute saison = coefficient 150. Les seuils de la colonne « haute saison » sont les seuils normaux **doublés**.

| Palier | Jours avant l'arrivée, hors haute saison | Jours avant l'arrivée, haute saison | Pénalité |
|---|---|---|---|
| 1 | 14 ou plus | 28 ou plus | 0 % |
| 2 | 7 à 13 | 14 à 27 | 30 % |
| 3 | 2 à 6 | 4 à 13 | 70 % |
| 4 | 0 ou 1, ou arrivée dépassée (négatif) | 0 à 3, ou arrivée dépassée (négatif) | 100 % |

Ensuite : `remboursement = max(0, versé - pénalité)` et `reste dû = max(0, pénalité - versé)`. L'annulation est refusée si la réservation est inconnue, déjà annulée, ou si la date d'annulation est égale ou postérieure au départ.

**Cas de test choisis à partir de la table** (valeurs juste sous et sur chaque seuil) :

| Saison de l'arrivée | Jours avant | Palier attendu |
|---|---|---|
| Hors haute saison | 14, 13, 7, 6, 2, 1, 0, -1 | 0 %, 30 %, 30 %, 70 %, 70 %, 100 %, 100 %, 100 % |
| Haute saison | 28, 27, 14, 13, 4, 3, 0 | 0 %, 30 %, 30 %, 70 %, 70 %, 100 %, 100 % |

## Réponses aux questions

### Niveau 1

**Tableau de chevauchement (rempli à la main avant de coder)**

| Période 1 | Période 2 | Chevauchement ? |
|---|---|---|
| 10 → 14 janvier | 14 → 16 janvier | Non : la nuit du 14 appartient seulement à la période 2 |
| 10 → 14 janvier | 13 → 15 janvier | Oui : la nuit du 13 est commune |
| 10 → 20 janvier | 12 → 13 janvier | Oui : la nuit du 12 est commune |
| 10 → 12 janvier | 10 → 12 janvier | Oui : les deux nuits sont communes |

1. **Condition unique, deux comparaisons.** Deux séjours (a1 → d1) et (a2 → d2) se chevauchent si `a1 < d2` **et** `a2 < d1`. Sur une droite, deux segments sont disjoints si l'un finit avant que l'autre commence (`d1 <= a2` ou `d2 <= a1`) ; le chevauchement est la négation, donc `a2 < d1` et `a1 < d2`. Les comparaisons sont strictes : un départ le jour J et une arrivée le jour J ne se chevauchent pas (cas 1 du tableau). Dans `Disponibilite`, la requête est `arrivee < :depart AND depart > :arrivee`.
2. **Arrivée le jour d'un départ.** Le départ se fait le matin et l'arrivée l'après-midi : la dernière nuit du premier client est celle de la veille, le bungalow est libre le soir du jour J. Exemple réel : Rakoto quitte Ylang le 14 janvier au matin, Rasoa arrive le 14 janvier en début d'après-midi. Si on refusait cette arrivée, la gérante laisserait une nuit vide pour rien, comme dans un hôtel qui refuserait d'enchaîner deux clients le même jour.

### Niveau 2

3. **« Non cumulable » (R10) et « non applicable » (R9).** Une remise *non applicable* n'existe pas pour ce séjour : en haute saison, la fidélité vaut 0 %, quel que soit le nombre de séjours terminés (exemple E : Faly a 5 séjours mais ne reçoit rien). Une remise *non cumulable* existe, mais elle est écartée parce qu'une autre est plus forte : dans l'exemple C, Faly a droit à 8 % de fidélité et à 10 % de longue durée, on garde seulement les 10 %. Dans le code : `Remises::pourcentageFidelite` renvoie 0 en haute saison (non applicable), puis `Remises::choisir` compare les pourcentages restants (non-cumul).
4. **Taxe de 28 000 Ar pour 14 nuits (exemple F).** La taxe est comptée sur les 7 premières nuits seulement (R11) : 2 000 Ar x 2 adultes x 7 nuits = 28 000 Ar. Les nuits 8 à 14 ne sont pas taxées. Dans `Devis::taxe`, c'est `min($nuits, 7)` qui plafonne le nombre de nuits. La taxe ne dépend ni de la remise, ni du prix des nuits, et elle se paie sur place : elle n'entre pas dans le calcul de l'acompte.

### Niveau 3

5. **Arrivée le 14 juillet (30 %) contre le 15 juillet (70 %).** La saison de l'annulation est celle de la **nuit d'arrivée** (R14). Le 14 juillet est en saison moyenne (1er mai au 14 juillet) : seuils normaux, donc 13 jours avant l'arrivée tombent dans le palier « 7 à 13 jours » = 30 %. Le 15 juillet est la première nuit de haute saison : les seuils sont doublés, 13 jours est alors dans le palier « 4 à 13 jours » = 70 %. La gérante est plus sévère en haute saison car elle ne peut pas revendre le bungalow, donc il faut prévenir deux fois plus tôt pour le même tarif. Un seul jour d'écart sur la date d'arrivée change donc de colonne de la table de décision. Seule la nuit d'arrivée compte : un séjour qui commence le 12 juillet et dure jusqu'en haute saison garde les seuils normaux (essai de `tests/test_annulation.php`).
6. **Pourquoi pas de `DELETE` pour une annulation.** Supprimer la ligne ferait perdre à la gérante : (1) la **pénalité et le remboursement** calculés, donc l'argent qu'elle doit encore réclamer (reste dû) ou rendre ; (2) la **trace du client et de la date d'annulation** : elle ne saurait plus qu'une annulation tardive a eu lieu, ni combien de séjours le client a annulés. Elle perdrait aussi l'historique du bungalow (il a été réservé puis libéré). Avec le statut `ANNULEE`, la ligne reste, ne bloque plus le bungalow (la requête filtre sur `CONFIRMEE`) et ne compte pas comme séjour terminé (R9).
7. **Double réservation et `BEGIN IMMEDIATE`.** Sans verrou, la séquence est :

   ```
   Client A : vérifie  -> bungalow libre
   Client B : vérifie  -> bungalow libre        (A n'a encore rien écrit)
   Client A : insère   -> réservation de A
   Client B : insère   -> réservation de B     (sa vérification date d'avant)
   ```

   Résultat : deux réservations `CONFIRMEE` sur les mêmes nuits (`concurrence.php`, partie a). Avec `BEGIN IMMEDIATE`, la transaction prend le verrou d'écriture **dès le début**, avant la vérification : A vérifie et insère en détenant le verrou, et B ne peut même pas commencer sa propre transaction tant que A n'a pas fait `COMMIT` (il reçoit « database is locked »). Quand B réessaie, il voit la réservation de A et se voit refuser le bungalow (partie b). La vérification et l'insertion forment ainsi une seule opération indivisible. `BEGIN` seul (mode différé) ne suffirait pas : le verrou ne serait pris qu'à l'écriture, après la vérification.

### Bonus

**Question bonus : le déclencheur rend-il `BEGIN IMMEDIATE` inutile ?** Non, les deux se complètent (défense en profondeur).

- Le déclencheur **suffit pour l'invariant « pas de chevauchement entre deux réservations confirmées »** : SQLite n'autorise qu'un seul écrivain à la fois, donc le contrôle du déclencheur et l'insertion qui le suit sont indivisibles. Il protège même les `INSERT` faits à la main ou par un autre programme.
- Mais `BEGIN IMMEDIATE` couvre tout le **scénario de réservation**, pas seulement l'insertion : le devis est calculé à partir de lectures (séjours terminés du client, disponibilité, fermetures). Sans verrou, ces lectures peuvent dater d'avant l'insertion d'un autre client ; avec le verrou, tout est cohérent du début à la fin.
- Le déclencheur ne contrôle **pas les fermetures** (table `fermeture`), ni la capacité, ni le séjour minimal, et son refus est un message technique (`CHEVAUCHEMENT`) au lieu d'un refus clair affiché à la gérante. L'application doit donc vérifier d'abord, et la base sert de filet de sécurité.
- Les deux se cumulent sans conflit : la transaction verrouillée vérifie et insère, le déclencheur re-vérifie à l'insertion.

## Bogue le plus instructif

**Symptôme.** Pour être « prudent », on a ajouté `if (!$terminee && $this->db->inTransaction())` avant le `ROLLBACK` de `Reservations::reserver`. Au lancement des tests, une réservation plantait : « cannot start a transaction within a transaction ». Pire, le test « la transaction est fermée » qui existait déjà réussissait toujours, même avec un `ROLLBACK` retiré.
**Cause.** `PDO::inTransaction()` ne connaît que les transactions ouvertes par PDO (`beginTransaction()`). Notre `BEGIN IMMEDIATE` est envoyé avec `exec()` : PDO ne le voit pas et répond « faux ». Le `ROLLBACK` n'était donc jamais envoyé, la transaction restait ouverte, et la réservation suivante échouait. Le test, lui, interrogeait aussi `inTransaction()` : il ne pouvait jamais échouer.
**Correction.** On a retiré la condition (le `ROLLBACK` part dans tous les cas, c'est le rôle du `finally`) et réécrit le test avec `transactionOuverte()` (`tests/outils.php`) : il essaie d'ouvrir une nouvelle transaction, ce que SQLite refuse tant que la précédente est ouverte. Leçon : un test qui ne peut pas échouer ne prouve rien, il faut le voir échouer une fois.

