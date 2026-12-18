# Notes du binôme

**Binôme :** Fanilo Tsitohaina ANDRIAMIADANARIVO (A) et Bariaina Mahenitsoa Parson ANDRIAMAHASETRA (B)
**Groupe / classe :** P18-A P18-B

## Répartition du travail

| Niveau | Personne A (Fanilo, ETU004043) | Personne B (Mahenitsoa, ETU004173) |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal (R5 à R7) | Remises, taxe, acompte (R8 à R12) |
| 3 | Annulation (R13, R14) | Réservation sûre (R9, R15) |

## Architecture choisie

| Classe | Rôle |
|---|---|
| `src/Base.php` | Ouvre la base SQLite et la crée avec les migrations si besoin. |
| `src/Dates.php` | Lit une date, calcule un écart en jours, liste les nuits d'un séjour. |
| `app/model/Bungalow.php` | Bungalows : disponibilité (R2), saison (R5), prix des nuits (R6), séjour minimal (R7). |
| `app/model/Reservation.php` | Réservations : remises (R8 à R10), taxe (R11), acompte (R12), pénalité (R13, R14), enregistrement sûr (R15). |
| `app/controller/ReservationController.php` | Routes `/devis`, `/reserver` et `/annuler/@id` : lit le formulaire, appelle les modèles, affiche le résultat. |

Les pourcentages, seuils et montants (remises, taxe, acompte) sont stockés en base (`migrations/schema.sql` et `seed.sql`), pas écrits dans le code.

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R2 | Départ le 16 janvier et arrivée le 16 janvier | Pas de chevauchement : comparaisons strictes `<` | Ylang 16→18 janvier : accepté |
| 2 | R2 | Fermeture de Vanille du 1er au 8 mars (exclu) | Mêmes bornes qu'une réservation | 27 fév→1er mars et 8→10 mars acceptés, 2→4 mars refusé |
| 3 | R1 | 30 février | Date refusée, seul ce refus s'affiche | Requête `curl` : « Dates invalides. » |
| 4 | R8 | Exactement 7 nuits et exactement 14 nuits | Le seuil est atteint (≥) | 6 nuits : aucune, 7 nuits : 10 %, 14 nuits : 15 % |
| 5 | R10 | Les deux remises au même pourcentage | La longue durée est retenue | Test 8 % contre 8 % : longue durée |
| 6 | R9 | Départ le jour même de la date du jour | Le séjour compte comme terminé (≤) | Rakoto au 12 juin 2026 : 1 séjour ; au 13 juin : 2 séjours |
| 7 | R9 | Courriel ` FALY@Exemple.MG ` | Majuscules et espaces ignorés | 5 séjours trouvés, fidélité 8 % |
| 8 | R11 | Séjour de 14 nuits | Taxe sur 7 nuits seulement | Baobab 1→15 mars : 28 000 Ar |
| 9 | R12 | Arrivée dans moins de 7 jours | Le net entier est exigé | Baobab 1→11 mars, date du jour 26 février : 2 340 000 Ar |
| 10 | R13 | Annulation le jour du départ | Refus : séjour terminé | Rakoto annulé le 14 janvier 2027 : refus |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison (nuit d'arrivée à 150 %) |
|---|---|---|
| 14 ou plus / 28 ou plus | 0 % | 0 % |
| 7 à 13 / 14 à 27 | 30 % | 30 % |
| 2 à 6 / 4 à 13 | 70 % | 70 % |
| 0 ou 1 / 0 à 3, ou arrivée dépassée | 100 % | 100 % |

Pénalité = net × pourcentage / 100. Remboursement = max(0, versé − pénalité). Reste dû = max(0, pénalité − versé).

## Réponses aux questions

1. Deux séjours se chevauchent si `arrivée1 < départ2` **et** `arrivée2 < départ1`.
2. Le client qui part libère le bungalow le matin, le suivant arrive l'après-midi : ils ne dorment pas la même nuit. Exemple : Rakoto part de Ylang le 14 janvier au matin, Rasoa y arrive le 14 au soir. Sinon le bungalow resterait vide une nuit pour rien.
3. Dans C, les deux remises existent (10 % et 8 %) : on garde la plus forte, la fidélité est écartée (non cumulable). Dans E, une nuit est en haute saison : la fidélité n'existe pas du tout (non applicable).
4. La taxe ne compte que les 7 premières nuits : 2 000 × 2 adultes × 7 nuits = 28 000 Ar, et non 14 nuits.
5. Seule la nuit d'arrivée compte (R14). Le 14 juillet est en moyenne saison : 13 jours tombe dans « 7 à 13 », donc 30 %. Le 15 juillet est en haute saison : les seuils sont doublés, 13 jours tombe dans « 4 à 13 », donc 70 %.
6. Avec un `DELETE`, la gérante perd la pénalité et le remboursement calculés, et la date d'annulation. Elle perd aussi l'historique du client et la trace de l'acompte versé.
7. Séquence : A vérifie (libre), B vérifie (libre), A insère, B insère : double réservation. Avec `BEGIN IMMEDIATE`, A prend le verrou d'écriture dès le début. B doit attendre la fin de A. Quand B vérifie, il voit la réservation de A et il est refusé.

## Bogue le plus instructif

Symptôme : l'exemple C (Vanille 8→15 février, faly@exemple.mg) donnait la fidélité 8 % au lieu de la longue durée 10 %.
Cause : après une fusion, le contrôleur faisait `$ecart -= 1`, donc 7 nuits étaient comptées comme 6.
Le seuil de 7 nuits de R8 n'était jamais atteint, et la fidélité devenait la plus forte.
Correction : suppression de `$ecart -= 1` et test `if ($ecart <= 0)` au lieu de `<= 1`.
Leçon : vérifier le nombre de nuits affiché sur un cas limite après chaque fusion.
