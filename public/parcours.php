<?php
// public/parcours.php : liste des parcours et parcours guidé (étape par étape, puis écran de fin).
// Propriétaire : Dorian · V5 (parcours guidé) · écrans 04 et 05a, M4 · règles 5, 9 et 14
// Sans ?id : la liste, triée selon le profil et la durée du visiteur. Avec ?id=3 : le guidage.

// COMMIT-DEBUT J3-DO3 · Liste des parcours, parcours guidé et écran de fin
require dirname(__DIR__) . '/includes/init.php';

$parcours = isset($_GET['id']) ? Parcours::lire((int) $_GET['id']) : null;
if (isset($_GET['id']) && ($parcours === null || !$parcours->estVisiblePar(utilisateur_id()))) {
    http_response_code(404);
}
if ($parcours !== null && http_response_code() !== 404) {
    // Règle 14 : chaque parcours lancé est compté, avec le profil du visiteur et sans donnée personnelle.
    Consultation::enregistrer('parcours', (string) $parcours->getId(), preference('profil'));
}
$guide = $parcours !== null && http_response_code() !== 404;

$titre = $guide ? $parcours->getTitre() : 'Parcours';
$page = 'parcours';
$styles = $guide ? ['visite.css', 'parcours.css'] : ['parcours.css'];
$scripts = $guide ? ['parcours.js'] : [];
$importmap = $guide;
require RACINE . '/includes/header.php';
?>
<?php if (!$guide): ?>
<div class="conteneur liste-parcours">
<?php if (http_response_code() === 404): ?>
  <p class="alerte alerte--erreur" role="alert"><?= icone('alerte') ?><span>Ce parcours n’existe pas ou n’est pas public. Choisissez-en un autre ci-dessous.</span></p>
<?php endif; ?>
  <p class="surtitre">Parcours guidés</p>
  <h1>Parcours</h1>
  <p class="texte-grand">Conçus par l'équipe pédagogique ou proposés par des visiteurs, puis validés.</p>
  <ul class="grille grille--3 liste-parcours__cartes">
<?php foreach (Parcours::lireVisibles(preference('profil'), preference('duree')) as $p): $d = $p->toArray(); ?>
    <li class="carte carte-parcours">
      <p><span class="etiquette-profil">Profil <?= e(mb_strtolower(LIBELLES['profil'][$d['profil_cible']])) ?></span><?= $d['officiel'] ? '' : ' <span class="meta">· proposé par un visiteur</span>' ?></p>
      <h2><a href="<?= e(url('public/parcours.php?id=' . $d['id'])) ?>"><?= e($d['titre']) ?></a></h2>
      <p class="meta"><?= e(implode(', ', array_column(array_slice($d['etapes'], 0, 4), 'nom'))) ?><?= $d['nombre_etapes'] > 4 ? '…' : '' ?></p>
      <p class="carte-parcours__infos meta"><?= icone('horloge', 'icone--petite') ?><?= $d['minutes'] ?> min <?= icone('parcours', 'icone--petite') ?><?= $d['nombre_etapes'] ?> étapes</p>
    </li>
<?php endforeach; ?>
  </ul>
</div>
<?php else: $d = $parcours->toArray(); ?>
<div class="guide" data-guide="<?= (int) $d['id'] ?>" data-minutes="<?= (int) $d['minutes'] ?>">
  <header class="guide__barre">
    <div>
      <p class="surtitre">Parcours · profil <?= e(mb_strtolower(LIBELLES['profil'][$d['profil_cible']])) ?></p>
      <h1 class="guide__titre"><?= e($d['titre']) ?></h1>
    </div>
    <div class="guide__progression">
      <progress max="<?= (int) $d['nombre_etapes'] ?>" value="1" aria-labelledby="texte-progression"></progress>
      <p id="texte-progression" class="meta" aria-live="polite" data-progression></p>
    </div>
    <a class="bouton bouton--texte" href="<?= e(url('public/parcours.php')) ?>"><?= icone('croix') ?>Quitter le parcours</a>
  </header>

  <div class="guide__corps-de-page">
    <nav class="panneau guide__etapes" aria-labelledby="titre-etapes">
      <h2 id="titre-etapes">Les <?= (int) $d['nombre_etapes'] ?> étapes</h2>
      <ol data-liste-etapes></ol>
    </nav>

    <section class="visite__scene guide__scene" aria-label="Corps de référence">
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
      <div class="guide__navigation">
        <button type="button" class="bouton bouton--secondaire" data-precedente><?= icone('chevron-gauche') ?>Étape précédente</button>
        <button type="button" class="bouton" data-suivante><?= icone('chevron-droite') ?><span data-suivante-libelle>Étape suivante</span></button>
      </div>
    </section>

    <aside class="panneau guide__detail" aria-labelledby="titre-etape">
      <p class="surtitre" data-numero></p>
      <h2 id="titre-etape" tabindex="-1" data-nom></h2>
      <p class="guide__commentaire" data-commentaire></p>
      <div class="guide__saviez" data-saviez hidden>
        <p class="guide__saviez-titre"><?= icone('eclair', 'icone--petite') ?>Le saviez-vous ?</p>
        <p data-saviez-texte></p>
      </div>
      <p class="guide__sans-3d meta" data-sans-3d hidden>Cette structure n'a pas de modèle 3D : lisez sa fiche complète.</p>
      <div class="guide__actions">
<?php if (is_file(RACINE . '/public/visite.php')): ?>
        <a class="bouton bouton--secondaire bouton--large" data-fiche href="<?= e(url('public/visite.php')) ?>"><?= icone('livre') ?>Ouvrir la fiche complète</a>
<?php endif; ?>
        <button type="button" class="bouton bouton--texte" data-carnet aria-pressed="false"><?= icone('carnet') ?><span data-carnet-libelle>Ajouter au carnet</span></button>
        <p class="meta" data-message-carnet hidden></p>
      </div>
    </aside>
  </div>
</div>

<template id="modele-fin">
  <div class="conteneur fin">
    <section class="carte fin__bilan" aria-labelledby="titre-fin">
      <p class="fin__pastille" aria-hidden="true"><?= icone('coche') ?></p>
      <p class="surtitre">Parcours terminé</p>
      <h1 id="titre-fin" tabindex="-1" data-bravo></h1>
      <p class="meta"><?= e($d['titre']) ?> · <?= (int) $d['minutes'] ?> min · profil <?= e(mb_strtolower(LIBELLES['profil'][$d['profil_cible']])) ?></p>
      <ul class="fin__structures" data-structures></ul>
      <p class="meta" data-message-fin hidden></p>
      <div class="ligne">
        <button type="button" class="bouton" data-tout-ajouter><?= icone('carnet') ?>Tout ajouter au carnet</button>
        <button type="button" class="bouton bouton--secondaire" data-refaire><?= icone('reinitialiser') ?>Refaire le parcours</button>
      </div>
    </section>
    <section class="fin__suite" aria-labelledby="titre-suite">
      <h2 id="titre-suite">Et maintenant ?</h2>
      <ul class="fin__autres" data-autres></ul>
    </section>
  </div>
</template>
<?php endif; ?>
<?php /* COMMIT-FIN J3-DO3 */ ?>
<?php require RACINE . '/includes/footer.php'; ?>