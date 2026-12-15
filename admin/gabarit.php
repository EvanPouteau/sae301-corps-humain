<?php
// admin/gabarit.php : début et fin des pages de l'administration (barre latérale, en-tête mobile).
// Propriétaire : Manon · écrans 06, 07, 10, 11, M7, M8 · A1 à A6
// Usage dans une page :  admin_debut('Structures', 'structures'); … admin_fin();
// admin.js est chargé sur toutes les pages ; $scripts ajoute d'autres modules si besoin.

// COMMIT-DEBUT J1 · Gabarit de l'administration : barre latérale et en-tête mobile
// Ce fichier s'inclut dans une page ; ouvert directement, il n'a ni session ni fonctions : on répond 404.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

const MENU_ADMIN = [
    'index' => ['index.php', 'Tableau de bord', 'graphique'],
    'structures' => ['structures.php', 'Structures', 'coeur'],
    'glossaire' => ['glossaire.php', 'Glossaire', 'livre'],
    'parcours' => ['parcours.php', 'Parcours', 'parcours'],
    'moderation' => ['moderation.php', 'Modération', 'bulle'],
];

function admin_debut(string $titre, string $actif, array $scripts = []): void
{
    $theme = preference('theme');
    ?>
<!DOCTYPE html>
<html lang="fr"<?= $theme ? ' data-theme="' . e($theme) . '"' : '' ?>>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titre) ?> · Administration insideOut</title>
  <meta name="robots" content="noindex">
  <meta name="csrf" content="<?= e(jeton_csrf()) ?>">
  <meta name="base-url" content="<?= e(url()) ?>">
  <link rel="icon" href="<?= e(url('assets/svg/favicon.png')) ?>" type="image/png">
  <link rel="stylesheet" href="<?= e(url('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
  <script src="<?= e(url('assets/js/prefs.js')) ?>"></script>
  <script type="module" src="<?= e(url('assets/js/admin.js')) ?>"></script>
<?php foreach ($scripts as $script): ?>
  <script type="module" src="<?= e(url('assets/js/' . $script)) ?>"></script>
<?php endforeach; ?>
</head>
<body class="admin">
  <a class="lien-evitement" href="#contenu">Aller au contenu</a>
  <div class="admin__cadre">
    <header class="admin__barre">
      <div class="admin__haut">
        <a class="admin__logo" href="<?= e(url('admin/index.php')) ?>">
          <img src="<?= e(url('assets/svg/logo_classique_sombre.webp')) ?>" alt="insideOut, administration" width="166" height="31">
        </a>
        <p class="admin__titre-mobile"><span class="surtitre">Administration</span><?= e($titre) ?></p>
        <button type="button" class="bouton bouton--icone admin__menu-bouton" aria-expanded="false" aria-controls="menu-admin">
          <?= icone('menu') ?><span class="visuellement-cache">Menu de l'administration</span>
        </button>
      </div>
      <nav id="menu-admin" class="admin__menu" aria-label="Administration">
        <ul>
<?php foreach (MENU_ADMIN as $cle => [$fichier, $libelle, $picto]): ?>
<?php if (is_file(__DIR__ . '/' . $fichier)): ?>
          <li><a href="<?= e(url('admin/' . $fichier)) ?>"<?= $cle === $actif ? ' aria-current="page"' : '' ?> data-menu="<?= e($cle) ?>"><?= icone($picto) ?><?= e($libelle) ?></a></li>
<?php endif; ?>
<?php endforeach; ?>
        </ul>
        <ul class="admin__menu-bas">
          <li><a href="<?= e(url('public/index.php')) ?>"><?= icone('oeil') ?>Voir le site public</a></li>
<?php if (!empty($_SESSION['utilisateur'])): ?>
          <li class="admin__compte"><?= icone('utilisateur', 'icone--petite') ?><?= e($_SESSION['utilisateur']['email']) ?></li>
          <li><button type="button" class="admin__lien" data-deconnexion><?= icone('deconnexion') ?>Déconnexion</button></li>
<?php endif; ?>
        </ul>
      </nav>
    </header>
    <main id="contenu" class="admin__contenu" tabindex="-1">
    <?php
}

function admin_fin(): void
{
    ?>
    </main>
  </div>
  <div id="annonce" class="annonce" role="status" aria-live="polite"></div>
</body>
</html>
    <?php
}
// COMMIT-FIN J1

// COMMIT-DEBUT J2 · Garde de l'administration : rôle admin vérifié côté serveur
// Toute page d'admin inclut ce gabarit avant d'afficher quoi que ce soit : la vérification
// est donc faite une seule fois ici, et une nouvelle page est protégée d'office (règle 10).
// Le rôle est relu en base (exiger_page) : un compte rétrogradé perd l'accès tout de suite.
exiger_page(true);
// COMMIT-FIN J2