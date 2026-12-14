<?php
// admin/structures.php : structures de l'administration.
// Propriétaire : Manon · A1 (gestion des fiches) · écran 06

// COMMIT-DEBUT J1 · Page « Structures » (gabarit de l'administration)
require dirname(__DIR__) . '/includes/init.php';
require __DIR__ . '/gabarit.php';
admin_debut('Structures', 'structures');
?>
<header class="admin__entete">
  <div>
    <h1>Structures</h1>
    <p class="meta"><?= Structure::compter() ?> structures dans le glossaire.</p>
  </div>
</header>
<?php /* COMMIT-FIN J1 */ ?>