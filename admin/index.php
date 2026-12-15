<?php
// admin/index.php : tableau de bord de l'administration.
// Propriétaire : Manon · A6 (statistiques) · écrans 10 et M7

// COMMIT-DEBUT J1 · Page « Tableau de bord » (gabarit de l'administration)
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
<?php /* COMMIT-FIN J1 */ ?>

<?php /* COMMIT-DEBUT J2 · Tableau de bord minimal : indicateurs, profils, structures les plus vues */ ?>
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
$maxProfil = max(1, ...array_values($profils));
$structures = Consultation::structuresLesPlusVues($jours);
$maxStructure = max(1, ...array_column($structures, 'n'));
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
<?php /* COMMIT-FIN J2 */ ?>