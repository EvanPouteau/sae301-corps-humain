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