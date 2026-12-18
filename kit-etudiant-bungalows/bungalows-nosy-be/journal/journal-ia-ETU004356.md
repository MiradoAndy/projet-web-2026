# Journal d'usage de l'IA individuel

**Nom et prénom :** RAKOTOZAFY Andriamirado Andy
**Numéro étudiant :** ETU004356
**Binôme avec :** ANDRIAVONONA Kanty Elnathan (ETU004103)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

Le code de ce projet a été écrit avec l'assistant IA indiqué ci-dessous, après accord de l'enseignant. Seuls les échanges qui ont demandé une vraie réflexion sont listés ; les tâches simples ne sont pas détaillées, comme l'a indiqué l'enseignant.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 12h30 | Claude Code, Claude Sonnet 5.5 | Qu'une date mal écrite s'affiche seule, tandis que les refus de durée, d'adulte et de capacité s'affichent ensemble (R1, R3, R4) | Modifiée | Validation séparée en `erreursFormat` et `erreursPeriode` ; on ne compte jamais les nuits avant d'être sûr des dates (risque de boucle infinie dans `Dates::nuits`) | Vanille 2/5 enfants, 0 adulte + 1 enfant, 31 nuits, 30 février | `ff9b837` |
| 2 | 13h15 | Claude Code, Claude Sonnet 5.5 | Corriger la remarque de relecture : un nombre négatif ne doit donner qu'un refus | Modifiée | Refus unique pour un nombre négatif, ajout d'un essai | 32 essais réussis | `628f069` |
| 3 | 13h55 | Claude Code, Claude Sonnet 5.5 | Saisons et période de Noël qui traversent le changement d'année (R5, R7) | Modifiée | Haute saison de fin d'année coupée en deux périodes (15 → 31 décembre, 1er → 5 janvier), Noël testé avec « ou » ; séjour minimal testé sur TOUTES les nuits | Bornes 1er mai, 14 et 15 juillet, 15 décembre, 5 janvier ; 24 → 27 décembre 2027 refusé ; nuit du 31 décembre seule refusée | `f87770e`, `631189c` |
| 4 | 15h20 | Claude Code, Claude Sonnet 5.5 | Paliers d'annulation et seuils doublés en haute saison, d'après la nuit d'arrivée seulement (R13, R14) | Gardée | Aucune ; paliers rangés dans un tableau de constantes plutôt qu'en `if` successifs | Valeurs juste sous et sur chaque seuil, Rakoto (27 décembre, 3 et 5 janvier), Vanille en août (13 juillet, 28 juillet, 6 et 7 août) | `4a1f2ac`, `b935391` |
| 5 | 16h05 | Claude Code, Claude Sonnet 5.5 | Déclencheurs SQL contre le chevauchement à l'insertion et à la modification (bonus B) | Modifiée | Ajout du déclencheur de modification, et correction de la démonstration : un séjour de remplacement chevauchait un autre `INSERT` | `php bonus-declencheur.php` : second `INSERT` refusé avec `CHEVAUCHEMENT`, réactivation refusée | `8a4b5c0` |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré : la première version de la validation s'arrêtait dès que les dates étaient mal ordonnées ou dans le passé, et cachait les refus de durée, d'adulte et de capacité. Je l'ai repéré en relisant le § 2.4 de l'énoncé : seule une date mal écrite doit s'afficher seule ; la validation a été séparée en `erreursFormat` et `erreursPeriode`.
2. Une chose comprise grâce à elle : la période de Noël (24 décembre → 1er janvier) traverse le changement d'année, donc le test se fait en « 12-24 ou 01-01 » sur le mois et le jour, pas avec « et ».
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle : R14. Seule la nuit d'arrivée décide si les seuils d'annulation sont doublés : une arrivée le 14 juillet (30 %) et une arrivée le 15 juillet (70 %), annulées 13 jours avant, n'ont pas la même pénalité.

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
