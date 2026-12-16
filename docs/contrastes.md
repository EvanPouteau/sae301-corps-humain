# Contrastes des couleurs (WCAG 2.1 AA)

Rôle : vérifier que les couleurs de la charte (`assets/css/base.css` et `assets/css/admin.css`) sont lisibles, en thème clair et en thème sombre. Propriétaire : Evan.

Méthode : ratio de contraste WCAG 2.1, `(L1 + 0,05) / (L2 + 0,05)`, où L est la luminance relative de chaque couleur. Seuils retenus :

- **4,5:1** pour le texte courant, les liens et les libellés de statut ;
- **3:1** pour les éléments graphiques utiles à la compréhension (bordure d'un champ, pastille de calque).

Les valeurs du thème sombre ont été déduites de la charte claire (les planches Figma du thème sombre n'ont pas pu être lues), puis ajustées jusqu'à passer tous les seuils. Le calcul a été refait le 18/12 sur les valeurs finales.

Résultat : **43 paires vérifiées, toutes conformes.**

## Thème clair

| Paire | Couleurs | Ratio | Seuil | Résultat |
|---|---|---|---|---|
| Texte principal | `#172033` sur `#F5F7FA` | 15.16:1 | 4.5:1 | conforme |
| Texte principal sur carte | `#172033` sur `#FFFFFF` | 16.27:1 | 4.5:1 | conforme |
| Texte secondaire | `#4E5B70` sur `#F5F7FA` | 6.41:1 | 4.5:1 | conforme |
| Texte secondaire sur carte | `#4E5B70` sur `#FFFFFF` | 6.88:1 | 4.5:1 | conforme |
| Texte secondaire sur surface secondaire | `#4E5B70` sur `#E3ECF7` | 5.76:1 | 4.5:1 | conforme |
| Lien / accent sur fond | `#2457C5` sur `#F5F7FA` | 6.03:1 | 4.5:1 | conforme |
| Lien / accent sur carte | `#2457C5` sur `#FFFFFF` | 6.47:1 | 4.5:1 | conforme |
| Texte sur bouton principal | `#FFFFFF` sur `#2457C5` | 6.47:1 | 4.5:1 | conforme |
| Texte sur bouton survolé | `#FFFFFF` sur `#1C479F` | 8.57:1 | 4.5:1 | conforme |
| Message d'erreur | `#C2453D` sur `#FFFFFF` | 4.99:1 | 4.5:1 | conforme |
| Bordure de champ (élément graphique) | `#8592A6` sur `#FFFFFF` | 3.15:1 | 3:1 | conforme |
| Calque Squelette (pastille) | `#8A6F4E` sur `#FFFFFF` | 4.70:1 | 3:1 | conforme |
| Calque Muscles (pastille) | `#C9524A` sur `#FFFFFF` | 4.38:1 | 3:1 | conforme |
| Calque Organes (pastille) | `#7B5EA7` sur `#FFFFFF` | 5.25:1 | 3:1 | conforme |
| Calque Système nerveux (pastille) | `#B07A0E` sur `#FFFFFF` | 3.73:1 | 3:1 | conforme |
| Statut « Validé » | `#276B4E` sur `#E2F1E9` | 5.45:1 | 4.5:1 | conforme |
| Statut « À examiner » | `#855A08` sur `#FBF0D9` | 5.36:1 | 4.5:1 | conforme |
| Statut « Signalé » | `#A63D35` sur `#F9E4E2` | 5.16:1 | 4.5:1 | conforme |
| Statut « Refusé » | `#6E5A6B` sur `#EEE7ED` | 5.18:1 | 4.5:1 | conforme |

## Thème sombre

| Paire | Couleurs | Ratio | Seuil | Résultat |
|---|---|---|---|---|
| Texte principal | `#E8EDF5` sur `#0F141C` | 15.71:1 | 4.5:1 | conforme |
| Texte principal sur carte | `#E8EDF5` sur `#172030` | 13.89:1 | 4.5:1 | conforme |
| Texte secondaire | `#A9B4C6` sur `#0F141C` | 8.82:1 | 4.5:1 | conforme |
| Texte secondaire sur carte | `#A9B4C6` sur `#172030` | 7.80:1 | 4.5:1 | conforme |
| Texte secondaire sur surface secondaire | `#A9B4C6` sur `#1D2B42` | 6.79:1 | 4.5:1 | conforme |
| Lien / accent sur fond | `#7EA6F2` sur `#0F141C` | 7.58:1 | 4.5:1 | conforme |
| Lien / accent sur carte | `#7EA6F2` sur `#172030` | 6.71:1 | 4.5:1 | conforme |
| Texte sur bouton principal | `#0F141C` sur `#7EA6F2` | 7.58:1 | 4.5:1 | conforme |
| Texte sur bouton survolé | `#0F141C` sur `#A3C0F6` | 10.05:1 | 4.5:1 | conforme |
| Message d'erreur | `#F08A80` sur `#172030` | 6.73:1 | 4.5:1 | conforme |
| Bordure de champ (élément graphique) | `#6B7A92` sur `#172030` | 3.75:1 | 3:1 | conforme |
| Calque Squelette (pastille) | `#D2B48C` sur `#172030` | 8.28:1 | 3:1 | conforme |
| Calque Muscles (pastille) | `#F08A80` sur `#172030` | 6.73:1 | 3:1 | conforme |
| Calque Organes (pastille) | `#B9A3E6` sur `#172030` | 7.35:1 | 3:1 | conforme |
| Calque Système nerveux (pastille) | `#F0C25E` sur `#172030` | 9.79:1 | 3:1 | conforme |
| Statut « Validé » | `#6FCF9E` sur `#173A2C` | 6.61:1 | 4.5:1 | conforme |
| Statut « À examiner » | `#F0C25E` sur `#3A2E12` | 7.97:1 | 4.5:1 | conforme |
| Statut « Signalé » | `#F08A80` sur `#3D1F1D` | 6.13:1 | 4.5:1 | conforme |
| Statut « Refusé » | `#CDB8CA` sur `#2E2530` | 7.94:1 | 4.5:1 | conforme |

## Administration (barre latérale, identique dans les deux thèmes)

| Paire | Couleurs | Ratio | Seuil | Résultat |
|---|---|---|---|---|
| Texte du menu | `#E8EDF5` sur `#173A8A` | 8.89:1 | 4.5:1 | conforme |
| Lien actif | `#FFFFFF` sur `#2D52AD` | 7.19:1 | 4.5:1 | conforme |
| Surtitre (mobile) | `#A9B4C6` sur `#173A8A` | 4.99:1 | 4.5:1 | conforme |
| Contour de focus | `#7EA6F2` sur `#173A8A` | 4.29:1 | 3:1 | conforme |
| Pastille de modération | `#FFFFFF` sur `#C0392B` | 5.44:1 | 4.5:1 | conforme |

## Ce qui n'est pas couvert par ce tableau

- Les couleurs du corps 3D (matériaux des modèles) : ce sont des aplats sur un fond uni, et chaque structure a toujours son nom écrit dans l'étiquette et dans la fiche. La couleur n'est jamais la seule information.
- Le mode « contraste élevé » de Windows : il remplace les couleurs du site. `base.css` (bloc J5-JU8) y redonne une bordure aux puces, cartes et boutons, pour qu'ils restent visibles.
