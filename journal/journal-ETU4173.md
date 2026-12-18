# Journal de bord individuel

**Nom et prénom :** ANDRIAMAHASETRA Bariaina Mahenitsoa Parson
**Numéro étudiant :** ETU004173
**Binôme avec :** ANDRIAMIADANARIVO Fanilo Tsitohaina  (ETU004043)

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
| 1 | 18/12 11h50 | 1 | Controle de chevauchement (R2) | 38701f6 | Reservation qui chevauche refus  | |
| 2 | 18/12 14h50 | 2 | Remise longue duree pour nuit (R8) | eb38993 | Nuit + 10 remises sur  Ylang| |
| 3 | 18/12 15h25 | 2 | Remise de fidélité (R9) | 8a7d1b1 | Vanille 8→13 fév, faly@exemple.mg : 8 % ; rakoto@exemple.mg : 5 % ; juillet : aucune | |
| 4 | 18/12 15h25 | 2 | Choix de la remise la plus forte (R10) | 8a7d1b1 | C : longue durée 10 % retenue | Fait avec R9 |
| 5 | 18/12 15h45 | 2 | Taxe de séjour (R11) | a7226e3 | A : 12 000, D : 30 000, F : 28 000 | Enfants exonérés, 7 nuits max |
| 6 | | | | | | |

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
| 1 | `niveau-1` |  92e166a |
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
