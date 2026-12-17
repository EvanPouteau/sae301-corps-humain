<?php
// admin/index.php : tableau de bord de l'administration.
// Propriétaire : Manon · A6 (statistiques) · écrans 10 et M7

// COMMIT-DEBUT J1-MA1 · Page « Tableau de bord » (gabarit de l'administration)
require dirname(__DIR__) . '/includes/init.php';
require __DIR__ . '/gabarit.php';
admin_debut('Tableau de bord', 'index');
?>
<header class="admin__entete">
  <div>
    <h1>Tableau de bord</h1>
    <p class="meta">Suivi de l'usage du site et des contributions.</p>
  </div>
</header>
<?php /* COMMIT-FIN J1-MA1 */ ?>
<?php /* COMMIT-DEBUT J2-MA2 · Tableau de bord minimal : indicateurs, profils, structures les plus vues */ ?>
<?php
// Les 30 derniers jours par défaut ; les données viennent de la table consultation (règle 14).
$jours = 30;
$indicateurs = [
    ['Visites', Consultation::compter($jours), 'oeil'],
    ['Fiches ouvertes', Consultation::compter($jours, 'structure'), 'livre'],
    ['Parcours lancés', Consultation::compter($jours, 'parcours'), 'parcours'],
    ['Calques activés', Consultation::compter($jours, 'calque'), 'coeur'],
];
$profils = Consultation::parProfil($jours);
$maxProfil = max([1, ...array_values($profils)]); // tableau : max(1) seul planterait sans consultation
$structures = Consultation::structuresLesPlusVues($jours);
$maxStructure = max([1, ...array_column($structures, 'n')]);
?>
<section class="tableau" data-tableau aria-label="Statistiques des <?= $jours ?> derniers jours">
  <ul class="tableau__indicateurs" data-indicateurs>
<?php foreach ($indicateurs as [$libelle, $valeur, $picto]): ?>
    <li class="carte indicateur">
      <p class="indicateur__libelle"><?= icone($picto) ?><?= e($libelle) ?></p>
      <p class="indicateur__valeur"><?= number_format($valeur, 0, ',', ' ') ?></p>
    </li>
<?php endforeach; ?>
  </ul>

  <section class="carte tableau__bloc" aria-labelledby="titre-profils">
    <h2 id="titre-profils">Visites par profil</h2>
    <ul class="barres" data-profils>
<?php foreach ($profils as $profil => $n): ?>
      <li class="barres__ligne">
        <span class="barres__nom"><?= e(LIBELLES['profil'][$profil]) ?></span>
        <span class="barres__piste"><span class="barres__barre barres__barre--<?= e($profil) ?>" style="width: <?= round($n / $maxProfil * 100) ?>%"></span></span>
        <span class="barres__valeur"><?= $n ?></span>
      </li>
<?php endforeach; ?>
    </ul>
  </section>

  <section class="carte tableau__bloc" aria-labelledby="titre-structures">
    <h2 id="titre-structures">Structures les plus consultées</h2>
<?php if (!$structures): ?>
    <p class="meta" data-structures-vide>Aucune fiche consultée sur la période.</p>
<?php endif; ?>
    <ul class="barres" data-structures>
<?php foreach ($structures as $s): ?>
      <li class="barres__ligne calque-<?= e($s['calque']) ?>">
        <span class="barres__nom"><?= e($s['nom']) ?></span>
        <span class="barres__piste"><span class="barres__barre" style="width: <?= round($s['n'] / $maxStructure * 100) ?>%"></span></span>
        <span class="barres__valeur"><?= (int) $s['n'] ?></span>
      </li>
<?php endforeach; ?>
    </ul>
  </section>
</section>
<?php /* COMMIT-FIN J2-MA2 */ ?>
<?php /* COMMIT-DEBUT J4-MA7 · Tableau de bord : période (7 jours, 30 jours, année), export CSV, parcours suivis, file d'attente */ ?>
<?php
$parcoursSuivis = Consultation::parcoursLesPlusSuivis($jours);
$maxParcours = max([1, ...array_column($parcoursSuivis, 'n')]);
$attente = count(Signalement::lireTous('en_attente'))
    + count(array_filter(Parcours::lireParStatut(['en_attente']), fn ($p) => $p->getAuteurId() !== null));
?>
<div class="tableau__outils">
  <div class="puces" role="group" aria-label="Période">
<?php foreach ([7 => '7 jours', 30 => '30 jours', 365 => 'Année'] as $valeur => $libelle): ?>
    <button type="button" class="puce" data-periode="<?= $valeur ?>" aria-pressed="<?= $valeur === $jours ? 'true' : 'false' ?>"><?= icone('coche') ?><?= e($libelle) ?></button>
<?php endforeach; ?>
  </div>
  <a class="bouton bouton--secondaire" href="<?= e(url('api/admin/stats.php?format=csv&periode=' . $jours)) ?>" data-export download><?= icone('telecharger') ?>Exporter (CSV)</a>
</div>
<div class="tableau__suite">
  <section class="carte tableau__bloc" aria-labelledby="titre-parcours-suivis">
    <h2 id="titre-parcours-suivis">Parcours les plus suivis</h2>
    <p class="meta" data-parcours-vide<?= $parcoursSuivis ? ' hidden' : '' ?>>Aucun parcours lancé sur la période.</p>
    <ul class="barres" data-parcours-suivis>
<?php foreach ($parcoursSuivis as $p): ?>
      <li class="barres__ligne">
        <span class="barres__nom"><?= e($p['titre']) ?></span>
        <span class="barres__piste"><span class="barres__barre barres__barre--<?= e($p['profil_cible']) ?>" style="width: <?= round($p['n'] / $maxParcours * 100) ?>%"></span></span>
        <span class="barres__valeur"><?= (int) $p['n'] ?></span>
      </li>
<?php endforeach; ?>
    </ul>
  </section>
  <section class="carte tableau__bloc tableau__attente" aria-labelledby="titre-attente">
    <h2 id="titre-attente">En attente de modération</h2>
    <p class="indicateur__valeur"><?= $attente ?></p>
    <p class="meta">Parcours proposés et signalements. Délai cible : 48 h.</p>
    <a class="bouton" href="<?= e(url('admin/moderation.php')) ?>">Ouvrir la modération</a>
  </section>
</div>
<?php /* COMMIT-FIN J4-MA7 */ ?>
<?php admin_fin(); ?>
