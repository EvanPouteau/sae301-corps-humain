# Rapport d'audit : performance, accessibilité et sécurité

Projet : **insideOut – Visite du corps humain** (SAÉ 301)
Site audité : https://insideout.infinityfreeapp.com/public/index.php (version de production, hébergée sur InfinityFree)
Date de l'audit : 18 décembre 2026

## 1. Résumé

| Page | Performance | Accessibilité | Bonnes pratiques | SEO |
|---|---|---|---|---|
| Accueil (`public/index.php`), mobile | **100** | **100** | **100** | **100** |
| Visite (`public/visite.php`), mobile, avant optimisation | 84 | 100 | 100 | 100 |
| Visite (`public/visite.php`), mobile, **après optimisation** | **95** | **100** | **100** | **100** |

- Les scores viennent de Google PageSpeed Insights (Lighthouse 13.8, Moto G Power émulé, 4G lente). C'est le test le plus sévère.
- Le premier test de la page Visite donnait 84 en performance, à cause du chargement du corps 3D (voir §3). Après optimisation (police allégée, calque Squelette par défaut), elle passe à **95**.
- Aucun défaut d'accessibilité n'a été détecté, ni par Lighthouse, ni par l'audit automatique réalisé sur 6 pages.
- Les fichiers internes sont protégés et les écritures sans jeton de sécurité sont refusées.

## 2. Méthode

1. **Google PageSpeed Insights** (Lighthouse) en mobile sur l'accueil et la visite.
2. **Mesures dans un navigateur réel** (navigateur intégré) : temps de chargement, poids, nombre de requêtes, en-têtes HTTP.
3. **Audit d'accessibilité par script** sur 6 pages (accueil, visite, parcours, connexion, inscription, mentions) : langue, titres, repères, lien d'évitement, images, champs, identifiants, contrastes (seuils WCAG AA 4,5 / 3), tailles de cibles. Il a été fait en thème sombre et en thème clair.
4. **Navigation au clavier** : visibilité du focus, ordre de tabulation.
5. **Contrôle de sécurité** : accès aux fichiers internes, API protégées, jeton CSRF, en-têtes.
6. **Test mobile** en 375 px : débordement horizontal, mise en page.

## 3. Performance

### 3.1 Résultats Lighthouse (mobile, 4G lente)

| Métrique | Accueil | Visite avant | Visite après | Repère « bon » |
|---|---|---|---|---|
| First Contentful Paint | 1,2 s | 1,2 s | 1,2 s | < 1,8 s |
| Largest Contentful Paint | 1,2 s | 1,2 s | 1,2 s | < 2,5 s |
| Total Blocking Time | 0 ms | 590 ms | **240 ms** | < 200 ms |
| Cumulative Layout Shift | 0,001 | 0,041 | 0,041 | < 0,1 |
| Speed Index | 1,3 s | 3,2 s | **1,6 s** | < 3,4 s |

### 3.2 Mesures réelles (connexion normale)

| Page | Temps de chargement | Poids transféré | Requêtes |
|---|---|---|---|
| Accueil | 0,58 s | 371 Ko | 8 |
| Visite | 0,70 s | 3,3 Mo | 21 |
| Parcours | 0,22 s | 10 Ko | – |
| Connexion | 0,15 s | – | – |

- Le premier octet arrive en 0,2 à 0,3 s.
- Le HTML, le CSS, le JS et le JSON sont compressés (brotli).
- Les modèles 3D sont gardés 7 jours par le navigateur, la police 30 jours.
- Le décalage de mise en page (CLS) mesuré est de 0,006 sur l'accueil.

### 3.3 Page Visite : de 84 à 95

- La page charge Three.js (environ 155 Ko) puis décode le modèle du calque affiché par défaut. Le calque Muscles pèse **2,7 Mo** à lui seul, d'où un total de 3,7 Mo.
- Pendant ce décodage, le processeur d'un téléphone d'entrée de gamme est occupé : Lighthouse relève 4 tâches longues et **590 ms de blocage**.
- L'affichage reste rapide : le LCP est de 1,2 s, car le texte et la mise en page apparaissent avant le corps 3D.
- Les 82 Ko de JavaScript « inutilisé » signalés par Lighthouse viennent de Three.js lui-même.
- **Optimisation faite le 18 décembre** : la police est passée de 352 Ko à 30 Ko, et le calque Squelette (0,9 Mo) remplace Muscles (2,7 Mo) comme calque par défaut. Résultat : Speed Index 3,2 s → 1,6 s, blocage 590 ms → 240 ms, score 84 → 95. Il reste le décodage du modèle 3D et le JavaScript de Three.js (TBT de 240 ms, juste au-dessus du repère de 200 ms).

### 3.4 Remarque sur les mesures

Le navigateur intégré a rapporté un LCP de 4,8 s sur l'accueil. Ce chiffre est faussé (la page était entièrement chargée en 0,58 s, et le navigateur fausse les mesures de temps quand il tourne en arrière-plan). Seules les valeurs Lighthouse ci-dessus font foi.

## 4. Accessibilité

- **Lighthouse : 100** sur l'accueil et sur la visite.
- **Audit par script : aucun défaut** sur les 6 pages en thème sombre. L'accueil et la visite ont aussi été vérifiés en thème clair.
  - Chaque page a une langue, un titre, un seul `h1`, un seul `<main>` et un lien d'évitement.
  - Aucun saut de niveau de titre.
  - Toutes les images ont un `alt`, tous les champs ont une étiquette, aucun identifiant n'est dupliqué.
  - Tous les textes testés respectent le contraste minimum.
- **Clavier** : le focus est visible partout (contour de 3 px). Le thème respecte `prefers-reduced-motion`.
- **Mobile (375 px)** : aucun débordement horizontal. La navigation passe en barre du bas.
- **Points mineurs relevés** :
  - le lien du logo sur mobile mesure 20 × 32 px (minimum WCAG 2.2 : 24 px) ;
  - le champ de recherche du glossaire sur mobile mesure 26 px de haut (conforme, mais 44 px serait plus confortable) ;
  - pas de balise `theme-color`.

## 5. Sécurité

| Contrôle | Résultat |
|---|---|
| `config.php`, `config.exemple.php` | 403 (refusé) |
| `sql/`, `src/`, `includes/`, `docs/` | 403 (refusé) |
| Liste du dossier `assets/` | 403 (refusé) |
| API d'administration sans connexion | 401 |
| Écriture (PUT) sans jeton CSRF | 403, message « Jeton de sécurité absent ou expiré » |
| En-têtes `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` | présents |
| HTTPS | actif |

Non testé : les pages réservées aux comptes connectés (carnet, création de parcours, administration), faute de compte de test en ligne.

## 6. Points d'amélioration

Les points 1, 2 et 4 ont été réalisés après le premier test ; le score de la page Visite est passé de 84 à 95.

| # | Action | Gain attendu | Priorité |
|---|---|---|---|
| 1 | Afficher le squelette (0,9 Mo) par défaut au lieu des muscles (2,7 Mo) | environ 2 Mo en moins au premier chargement, TBT réduit | **Fait** (à mesurer de nouveau après mise en ligne) |
| 2 | Alléger la police `Inter-latin.woff2` (344 Ko) en ne gardant que les graisses utilisées | 200 à 250 Ko sur chaque page | **Fait** : 30 Ko (latin, graisses 400 à 700) |
| 3 | Minifier les fichiers de `assets/3d/lib/addons` | environ 12 Ko de JavaScript | faible |
| 4 | Agrandir la zone cliquable du logo mobile (`padding`) | conformité WCAG 2.2 (24 px) | **Fait** : 44 × 44 px |
| 5 | Ajouter `<meta name="theme-color">` | confort sur mobile | faible |
| 6 | Durcissements avancés : CSP, HSTS, COOP | score de sécurité avancé (hors notation Lighthouse) | facultatif |

Les suggestions de Google sur le HTTP moderne et la durée de cache dépendent de l'hébergeur InfinityFree et ne peuvent pas être modifiées.

## 7. Limites de l'audit

- PageSpeed a été lancé uniquement en mobile et sur deux pages ; le test en ordinateur n'est pas inclus.
- L'audit d'accessibilité par script est automatique : il ne remplace ni un test avec un lecteur d'écran, ni une relecture manuelle.
- Les pages protégées par connexion n'ont pas été auditées.
- Le test du site en ligne a été fait dans un navigateur normal : la protection anti-robot d'InfinityFree empêche les outils en ligne de commande d'y accéder.

## 8. Conclusion

Le site est rapide (chargement complet en moins d'une seconde sur une bonne connexion), accessible et correctement protégé. La page d'accueil obtient 100 partout. La page Visite obtient 100 en accessibilité, bonnes pratiques et SEO. Sa performance, de 84 au premier test, est passée à 95 après l'allègement de la police et le choix du calque Squelette par défaut ; ce qui reste est le coût du corps 3D lui-même.
