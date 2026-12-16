<?php
// header.php : début de chaque page du site public (balise <head>, en-tête, navigation).
// Propriétaire : Julian · charte « Navigation & cartes » · accessibilité (lien d'évitement, aria-current)
//
// Avant de l'inclure, la page peut définir :
//   $titre    : titre de la page (onglet du navigateur) ;
//   $page     : 'accueil', 'explorer', 'parcours', 'carnet' ou 'profil' (lien actif du menu) ;
//   $styles   : feuilles de assets/css/ en plus de base.css, ex. ['visite.css'] ;
//   $scripts  : modules de assets/js/, ex. ['corps.js'] ;
//   $importmap: true si la page charge le corps 3D (Three.js).

// COMMIT-DEBUT J1-JU2 · En-tête commun : head, navigation (pages existantes seulement), thème
$titre = $titre ?? 'Visite du corps humain';
$page = $page ?? '';
$styles = $styles ?? [];
$scripts = $scripts ?? [];

/** Le menu ne montre que les pages déjà écrites : un lien vers une page absente serait une impasse. */
function page_existe(string $chemin): bool
{
    return is_file(RACINE . '/' . $chemin);
}

$connecte = $_SESSION['utilisateur'] ?? null;
// Initiales de l'avatar, tirées de l'adresse : « ines.martin@… » donne « IM ».
$initiales = '';
if ($connecte) {
    $identifiant = strstr($connecte['email'], '@', true) ?: $connecte['email'];
    $morceaux = preg_split('/[._-]+/', $identifiant, -1, PREG_SPLIT_NO_EMPTY);
    $initiales = count($morceaux) >= 2 ? $morceaux[0][0] . $morceaux[1][0] : substr($identifiant, 0, 2);
    $initiales = strtoupper($initiales);
}

$menu = [
    'explorer' => ['public/visite.php', 'Explorer', 'explorer'],
    'parcours' => ['public/parcours.php', 'Parcours', 'parcours'],
    'carnet'   => ['public/carnet.php', 'Mon carnet', 'carnet'],
];
$courant = fn (string $cle) => $cle === $page ? ' aria-current="page"' : '';
?>
<!DOCTYPE html>
<html lang="fr"<?= preference('theme') ? ' data-theme="' . e(preference('theme')) . '"' : '' ?>>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titre) ?> · insideOut</title>
  <meta name="description" content="insideOut, visite virtuelle et pédagogique du corps humain : squelette, muscles, organes et système nerveux, à votre rythme.">
  <meta name="color-scheme" content="light dark">
  <meta name="csrf" content="<?= e(jeton_csrf()) ?>">
  <meta name="base-url" content="<?= e(url()) ?>">
  <link rel="icon" href="<?= e(url('assets/svg/favicon.png')) ?>" type="image/png">
  <link rel="stylesheet" href="<?= e(url('assets/css/base.css')) ?>">
<?php foreach ($styles as $feuille): ?>
  <link rel="stylesheet" href="<?= e(url('assets/css/' . $feuille)) ?>">
<?php endforeach; ?>
  <!-- Thème appliqué avant l'affichage : pas de flash clair puis sombre. -->
  <script src="<?= e(url('assets/js/prefs.js')) ?>"></script>
<?php if (!empty($importmap)): ?>
  <!-- Three.js est auto-hébergé dans assets/3d/lib : aucun appel à un service externe. -->
  <script type="importmap">
    { "imports": { "three": "<?= e(url('assets/3d/lib/three.module.min.js')) ?>", "three/addons/": "<?= e(url('assets/3d/lib/addons/')) ?>" } }
  </script>
<?php endif; ?>
<?php foreach ($scripts as $script): ?>
  <script type="module" src="<?= e(url('assets/js/' . $script)) ?>"></script>
<?php endforeach; ?>
</head>
<body>
  <a class="lien-evitement" href="#contenu">Aller au contenu</a>

  <header class="entete">
    <a class="entete__logo" href="<?= e(url('public/index.php')) ?>" aria-label="insideOut, accueil">
      <!-- Quatre logos, un seul affiché (thème et largeur) : loading="lazy" évite de télécharger les trois cachés. -->
      <img class="logo-classique logo--clair" src="<?= e(url('assets/svg/logo_classique_clair.webp')) ?>" alt="" width="186" height="36" loading="lazy">
      <img class="logo-classique logo--sombre" src="<?= e(url('assets/svg/logo_classique_sombre.webp')) ?>" alt="" width="193" height="36" loading="lazy">
      <img class="logo-mobile logo--clair" src="<?= e(url('assets/svg/logo_mobile_clair.webp')) ?>" alt="" width="19" height="32" loading="lazy">
      <img class="logo-mobile logo--sombre" src="<?= e(url('assets/svg/logo_mobile_sombre.webp')) ?>" alt="" width="20" height="32" loading="lazy">
    </a>

    <nav class="nav-principale" aria-label="Navigation principale">
      <ul>
<?php foreach ($menu as $cle => [$chemin, $libelle, $picto]): ?>
<?php if (page_existe($chemin)): ?>
        <li><a href="<?= e(url($chemin)) ?>"<?= $courant($cle) ?>><?= icone($picto) ?><?= e($libelle) ?></a></li>
<?php endif; ?>
<?php endforeach; ?>
      </ul>
    </nav>

<?php if (page_existe('public/visite.php')): ?>
    <form class="recherche-entete" role="search" action="<?= e(url('public/visite.php')) ?>">
      <label class="visuellement-cache" for="recherche-entete">Rechercher un organe</label>
      <?= icone('recherche') ?>
      <input id="recherche-entete" name="q" type="search" placeholder="Rechercher un organe" autocomplete="off">
    </form>
<?php endif; ?>

    <button type="button" class="bouton bouton--icone bouton-theme" data-bascule-theme aria-pressed="false">
      <?= icone('lune', 'icone--lune') ?><?= icone('soleil', 'icone--soleil') ?>
      <span class="visuellement-cache">Thème sombre</span>
    </button>

<?php if ($connecte && page_existe('public/carnet.php')): ?>
    <a class="avatar" href="<?= e(url('public/carnet.php')) ?>" title="Mon compte : <?= e($connecte['email']) ?>">
      <span aria-hidden="true"><?= e($initiales) ?></span><span class="visuellement-cache">Mon compte</span>
    </a>
<?php elseif (!$connecte && page_existe('public/connexion.php')): ?>
    <a class="bouton bouton--secondaire bouton--petit lien-connexion" href="<?= e(url('public/connexion.php')) ?>">Se connecter</a>
<?php endif; ?>
  </header>

  <nav class="nav-mobile" aria-label="Navigation mobile">
    <ul>
      <li><a href="<?= e(url('public/index.php')) ?>"<?= $courant('accueil') ?>><?= icone('accueil') ?>Accueil</a></li>
<?php foreach ($menu as $cle => [$chemin, $libelle, $picto]): ?>
<?php if (page_existe($chemin)): ?>
      <li><a href="<?= e(url($chemin)) ?>"<?= $courant($cle) ?>><?= icone($picto) ?><?= e($cle === 'carnet' ? 'Carnet' : $libelle) ?></a></li>
<?php endif; ?>
<?php endforeach; ?>
<?php if (page_existe('public/connexion.php')): ?>
      <li><a href="<?= e(url($connecte && page_existe('public/carnet.php') ? 'public/carnet.php#preferences' : 'public/connexion.php')) ?>"<?= $courant('profil') ?>><?= icone('utilisateur') ?>Profil</a></li>
<?php endif; ?>
    </ul>
  </nav>

  <main id="contenu" tabindex="-1">
<?php // COMMIT-FIN J1-JU2 ?>
