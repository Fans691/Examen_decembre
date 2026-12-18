# Journal de bord individuel

**Nom et prénom :** ANDRIAMIADANARIVO Fanilo Tsitohaina
**Numéro étudiant :** ETU004043
**Binôme avec :** Andriamahasetra Bariaina Mahenitsoa Parson(ETU004173)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 | 18/12 12h05 | 1 | Validation des dates (R1) | `7ec78b7` | Ylang 18/12/26 → 16/12/26, 2/0 : refus (départ avant arrivée) | aucun |
| 2 | 18/12 12h49 | 1 | Contrôle de capacité (R3) | `7cf465d` | Ylang 10 → 13/02/27, 1/2 : accepté (1 + 1 = 2 places) | aucun |
| 3 | 18/12 12h49 | 1 | Au moins un adulte (R4) | `7cf465d` | Vanille 10 → 13/02/27, 0/1 : refus (aucun adulte) | aucun |
| 4 | 18/12 14h01 | 2 | Tarification saison (R5) | `a0693b1` | Ylang 17 → 18/12/26, 2/0 : 1 nuit basse saison, 120 000 Ar | aucun |
| 5 | 18/12 14h10 | 2 | Majoration week-end (R6) | `441c64a` | Ylang 18 → 19/12/26 (vendredi), 2/0 : 144 000 Ar (120 000 × 120 %) | aucun |
| 6 | 18/12 14h25 | 2 | Séjour minimal (R7) | `f1403b2` | Vanille 26 → 28/12/26, 2/0 : refus (5 nuits minimum, fêtes) | aucun |
| 7 | 18/12 14h57 | 3 | Pénalité d'annulation (R13) | `b51c68e` | Rakoto Ylang 10 → 14/01/27, annulé le 03/01 : 30 % = 136 800 Ar, remb. 200 Ar | aucun |
| 8 | 18/12 14h57 | 3 | Annulation haute saison (R14) | `b51c68e` | Vanille 10 → 15/08/27, annulé le 28/07 : 70 % = 1 020 600 Ar (seuils doublés) | aucun |


## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | | | |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | 92e166a|
| 2 | `niveau-2` | 92ce7db|
| 3 | `niveau-3` | e082be4|
