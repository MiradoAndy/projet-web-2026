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

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré :
2. Une chose comprise grâce à elle :
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle :

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
