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
| 1 | | | | |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. 
2. 

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
