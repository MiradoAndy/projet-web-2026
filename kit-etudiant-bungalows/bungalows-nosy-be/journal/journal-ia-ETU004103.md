# Journal d'usage de l'IA individuel

**Nom et prénom :** ANDRIAVONONA Kanty Elnathan
**Numéro étudiant :** ETU004103
**Binôme avec :** RAKOTOZAFY Andriamirado Andy (ETU004356)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

Le code de ce projet a été écrit avec l'assistant IA indiqué ci-dessous, après accord de l'enseignant. Seuls les échanges qui ont demandé une vraie réflexion sont listés ; les tâches simples ne sont pas détaillées, comme l'a indiqué l'enseignant.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 12h05 | Claude Code, Claude Sonnet 5.5 | Requête SQL unique qui compte les conflits de réservation et de fermeture (R2) | Gardée | Aucune ; le paramètre « ignorer une réservation » est ajouté | Les 7 cas de chevauchement et de fermeture du niveau 1 | `ca49436` |
| 2 | 13h20 | Claude Code, Claude Sonnet 5.5 | Corriger la remarque de relecture : une période à l'envers passait pour « libre » | Modifiée | Exception au lieu de « libre », ajout d'un essai | 33 essais réussis | `1c8f1b3` |
| 3 | 14h15 | Claude Code, Claude Sonnet 5.5 | Choisir la remise : durée, fidélité non applicable en haute saison, non-cumul et égalité (R8 à R10) | Gardée | Aucune ; paliers en constantes pour ne pas écrire les pourcentages à deux endroits | Exemples C, D, D2, E ; 5, 2 et 0 séjours terminés ; courriel avec majuscules et espaces | `3321390` |
| 4 | 14h28 | Claude Code, Claude Sonnet 5.5 | Calculer l'acompte (30 % du net arrondi au millier supérieur, plafonné au net) sans nombre à virgule | Modifiée | Arrondi à l'ariary supérieur puis au millier supérieur, au lieu d'un `float` | Exemples A, B, D, D2, G (net entier dans moins de 7 jours) | `09e761c` |
| 5 | 15h35 | Claude Code, Claude Sonnet 5.5 | Réservation sûre : `BEGIN IMMEDIATE`, `COMMIT` ou `ROLLBACK` dans tous les cas, même en cas d'exception (R15) | Gardée | Aucune ; délai d'attente de SQLite ramené de 60 à 5 secondes dans `Base` | Réserver deux fois le même séjour, exception simulée pendant la réservation, nouvelle réservation ensuite | `06834cb` |
| 6 | 15h45 | Claude Code, Claude Sonnet 5.5 | Script `concurrence.php` : doublon sans verrou, refus avec verrou | Gardée | Aucune ; `PDO::ATTR_TIMEOUT` à 0 pour voir le refus tout de suite | Sortie du script : 2 réservations sans verrou, 1 avec | `9885fa9` |
| 7 | 16h15 | Claude Code, Claude Sonnet 5.5 | Corriger la remarque de relecture sur le `ROLLBACK` : tester `inTransaction()` avant de l'envoyer | Rejetée | `inTransaction()` retiré (il ne voit pas un `BEGIN IMMEDIATE` envoyé avec `exec()`) ; tests réécrits avec une vraie détection d'une transaction ouverte | Le premier lancement a planté (« cannot start a transaction within a transaction ») ; après correction, 177 essais réussis | `0a7405e` |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré : elle a proposé de n'envoyer `ROLLBACK` que si `PDO::inTransaction()` est vrai. Les tests ont planté tout de suite : pour une transaction ouverte avec `exec('BEGIN IMMEDIATE')`, `inTransaction()` renvoie faux, le `ROLLBACK` n'était donc jamais envoyé et la transaction suivante échouait.
2. Une chose comprise grâce à elle : `BEGIN` (mode différé) ne prend le verrou d'écriture qu'à la première écriture, alors que `BEGIN IMMEDIATE` le prend tout de suite, avant la vérification de disponibilité. C'est ce qui empêche la double réservation.
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle : R12. L'acompte est 30 % du net arrondi au millier supérieur sans dépasser le net, et le net entier si l'arrivée est dans moins de 7 jours (exemple G).

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
