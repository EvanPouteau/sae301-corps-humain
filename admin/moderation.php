<?php
// admin/moderation.php : modération de l'administration.
// Propriétaire : Manon · A4 et A5 (modération) · écrans 07 et M8

// COMMIT-DEBUT J1 · Page « Modération » (gabarit de l'administration)
require dirname(__DIR__) . '/includes/init.php';
require __DIR__ . '/gabarit.php';
admin_debut('Modération', 'moderation');
?>
<header class="admin__entete">
  <div>
    <h1>Modération</h1>
    <p class="meta">Parcours proposés et signalements d'erreur. Délai cible : 48 h.</p>
  </div>
</header>
<?php /* COMMIT-FIN J1 */ ?>