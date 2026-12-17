<?php
// footer.php : fin de chaque page du site public (pied de page, avertissement médical).
// Propriétaire : Julian · rendu §5.8 (« chaque page rappelle que le contenu est pédagogique »)

// COMMIT-DEBUT J1-JU2 · Pied de page commun
$liensPied = [
    ['public/mentions.php#accessibilite', 'Accessibilité'],
    ['public/mentions.php#eco-conception', 'Éco-conception'],
    ['public/mentions.php', 'Mentions légales'],
    ['admin/index.php', 'Administration'],
];
?>
  </main>

  <footer class="pied">
    <div class="pied__haut">
      <span class="pied__logo">
        <img class="logo--clair" src="<?= e(url('assets/svg/logo_classique_clair.webp')) ?>" alt="insideOut" width="186" height="36" loading="lazy">
        <img class="logo--sombre" src="<?= e(url('assets/svg/logo_classique_sombre.webp')) ?>" alt="insideOut" width="193" height="36" loading="lazy">
      </span>
      <ul>
<?php foreach ($liensPied as [$chemin, $libelle]): ?>
<?php if (is_file(RACINE . '/' . strtok($chemin, '#'))): ?>
        <li><a href="<?= e(url($chemin)) ?>"><?= e($libelle) ?></a></li>
<?php endif; ?>
<?php endforeach; ?>
      </ul>
    </div>
    <p class="pied__avertissement"><?= icone('info', 'icone--petite') ?>Contenu pédagogique : ne remplace pas un avis médical.</p>
  </footer>

  <!-- Messages annoncés aux lecteurs d'écran (ajout au carnet, erreurs…). -->
  <div id="annonce" class="annonce" role="status" aria-live="polite"></div>
</body>
</html>
<?php // COMMIT-FIN J1-JU2 ?>