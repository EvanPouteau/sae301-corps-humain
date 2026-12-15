<?php
// public/visite.php : explorer le corps de référence (glossaire à gauche, corps 3D au centre, fiche à droite).
// Propriétaire : Serena · V2 (corps et calques), V3 (glossaire), V4 (fiche) · écrans 02, 03, M2, M3

// COMMIT-DEBUT J1-SE1 · Gabarit de la visite : glossaire, corps 3D et bascules de calques
require dirname(__DIR__) . '/includes/init.php';

$titre = 'Explorer le corps';
$page = 'explorer';
$styles = ['visite.css'];
$scripts = ['corps.js'];
$importmap = true; // Three.js (assets/3d/lib) pour le corps 3D
require RACINE . '/includes/header.php';
?>
<h1 class="visuellement-cache">Explorer le corps de référence</h1>

<div class="visite" data-visite>
  <aside class="visite__glossaire panneau" aria-labelledby="titre-glossaire">
    <h2 id="titre-glossaire" class="panneau__titre"><?= icone('explorer') ?>Glossaire</h2>
    <!-- L'arbre est construit par assets/js/glossaire.js à partir de l'API. -->
    <div id="glossaire"></div>
    <p class="alerte visite__note"><?= icone('info', 'icone--petite') ?>Toutes les structures sont aussi accessibles au clavier depuis cette liste.</p>
  </aside>

  <section class="visite__scene" aria-label="Corps de référence">
    <fieldset class="visite__calques">
      <legend class="visuellement-cache">Calques affichés</legend>
<?php foreach (LIBELLES['calque'] as $calque => $libelle): ?>
      <label class="bascule calque-carte calque-<?= e($calque) ?>">
        <span class="pastille"><?= icone(PICTOS_CALQUE[$calque]) ?></span>
        <span class="calque-carte__nom"><?= e($libelle) ?></span>
        <input type="checkbox" role="switch" data-calque="<?= e($calque) ?>">
        <span class="bascule__piste"></span>
      </label>
<?php endforeach; ?>
    </fieldset>

    <div id="corps" class="visite__corps"></div>

    <div class="visite__zoom" role="group" aria-label="Zoom">
      <button type="button" class="bouton bouton--icone" data-zoom="0.8"><?= icone('zoom-plus') ?><span class="visuellement-cache">Zoom avant</span></button>
      <button type="button" class="bouton bouton--icone" data-zoom="1.25"><?= icone('zoom-moins') ?><span class="visuellement-cache">Zoom arrière</span></button>
      <button type="button" class="bouton bouton--icone" data-zoom="reinitialiser"><?= icone('reinitialiser') ?><span class="visuellement-cache">Réinitialiser la vue</span></button>
    </div>

    <p class="visite__rappel">
      <?= icone('utilisateur', 'icone--petite') ?><span id="rappel-choix">Curieux · Découverte</span>
      <a href="<?= e(url('public/index.php#questionnaire')) ?>">Modifier</a>
    </p>
    <p class="visite__credits meta" id="credits-modele"></p>
  </section>

  <aside class="visite__fiche panneau" id="panneau-fiche" aria-label="Fiche de la structure">
    <p class="meta visite__aide" id="aide-fiche">Ou cliquez sur une structure du corps pour ouvrir sa fiche.</p>
  </aside>
</div>
<?php /* COMMIT-FIN J1-SE1 */ ?>
<?php /* COMMIT-DEBUT J2-SE3 · Recherche du glossaire (cloné dans le glossaire par corps.js) */ ?>
<template id="modele-recherche-glossaire">
  <div class="champ glossaire__recherche">
    <label for="recherche-glossaire">Rechercher une structure</label>
    <span class="glossaire__saisie">
      <?= icone('recherche') ?>
      <input id="recherche-glossaire" type="search" data-recherche-glossaire placeholder="Ex. biceps, fémur, cœur…" autocomplete="off" aria-describedby="aide-recherche-glossaire">
    </span>
    <p class="champ__aide" id="aide-recherche-glossaire">Entrée pour localiser sur le corps</p>
  </div>
</template>
<?php /* COMMIT-FIN J2-SE3 */ ?>
<?php /* COMMIT-DEBUT J2-SE4 · Vues du corps et choix du corps affiché (clonés par corps.js) */ ?>
<template id="modele-commandes-corps">
  <div class="visite__vues" role="group" aria-label="Vue du corps">
    <button type="button" class="bouton bouton--secondaire bouton--petit" data-vue="face">Face</button>
    <button type="button" class="bouton bouton--secondaire bouton--petit" data-vue="dos">Dos</button>
    <button type="button" class="bouton bouton--secondaire bouton--petit" data-vue="gauche">Profil</button>
  </div>
  <fieldset class="visite__modele puces">
    <legend>Corps affiché</legend>
    <label class="puce"><input type="radio" name="corps" value="femme"><?= icone('coche') ?>Femme</label>
    <label class="puce"><input type="radio" name="corps" value="homme"><?= icone('coche') ?>Homme</label>
  </fieldset>
</template>
<?php /* COMMIT-FIN J2-SE4 */ ?>
<?php require RACINE . '/includes/footer.php'; ?>