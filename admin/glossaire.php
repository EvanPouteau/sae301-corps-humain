<?php
// admin/glossaire.php : glossaire de l'administration.
// Propriétaire : Manon · A2 (gestion du glossaire)

// COMMIT-DEBUT J1 · Page « Glossaire » (gabarit de l'administration)
require dirname(__DIR__) . '/includes/init.php';
require __DIR__ . '/gabarit.php';
admin_debut('Glossaire', 'glossaire');
?>
<header class="admin__entete">
  <div>
    <h1>Glossaire</h1>
    <p class="meta">Catégories du glossaire et leur calque.</p>
  </div>
</header>
<?php /* COMMIT-FIN J1 */ ?>

<?php /* COMMIT-DEBUT J3 · Catégories du glossaire : renommer, rattacher à un calque, ajouter (A2) */ ?>
<?php
$categories = Categorie::lireTout();
$noms = [];
foreach ($categories as $c) {
    $noms[$c->getId()] = $c->getNom();
}
?>
<?php foreach (LIBELLES['calque'] as $calque => $libelle): ?>
<section class="carte glossaire-admin calque-<?= e($calque) ?>" aria-labelledby="titre-<?= e($calque) ?>">
  <h2 id="titre-<?= e($calque) ?>"><span class="pastille"><?= icone(PICTOS_CALQUE[$calque]) ?></span><?= e($libelle) ?></h2>
  <ul class="glossaire-admin__liste">
<?php foreach ($categories as $c): if ($c->getCalque() !== $calque) { continue; } ?>
    <li class="<?= $c->getParentId() ? 'glossaire-admin__sous' : '' ?>">
      <form class="glossaire-admin__ligne" data-categorie="<?= $c->getId() ?>" novalidate>
        <div class="champ">
          <label for="nom-<?= $c->getId() ?>"><?= $c->getParentId() ? 'Sous-catégorie de « ' . e($noms[$c->getParentId()] ?? '') . ' »' : 'Catégorie' ?></label>
          <input id="nom-<?= $c->getId() ?>" name="nom" value="<?= e($c->getNom()) ?>" required maxlength="80" aria-describedby="erreur-nom-<?= $c->getId() ?>">
          <p class="champ__erreur" id="erreur-nom-<?= $c->getId() ?>" data-erreur="nom"></p>
        </div>
        <div class="champ">
          <label for="calque-<?= $c->getId() ?>">Calque</label>
          <select id="calque-<?= $c->getId() ?>" name="calque"<?= $c->getParentId() ? ' disabled aria-describedby="aide-calque-' . $c->getId() . '"' : '' ?>>
<?php foreach (LIBELLES['calque'] as $valeur => $nomCalque): ?>
            <option value="<?= e($valeur) ?>"<?= $valeur === $calque ? ' selected' : '' ?>><?= e($nomCalque) ?></option>
<?php endforeach; ?>
          </select>
<?php if ($c->getParentId()): ?>
          <p class="champ__aide" id="aide-calque-<?= $c->getId() ?>">Hérité de la catégorie parente.</p>
<?php endif; ?>
        </div>
        <p class="meta glossaire-admin__compte"><?= $c->compterStructures() ?> structure<?= $c->compterStructures() > 1 ? 's' : '' ?></p>
        <button type="submit" class="bouton bouton--secondaire bouton--petit"><?= icone('coche') ?>Enregistrer<span class="visuellement-cache"> <?= e($c->getNom()) ?></span></button>
      </form>
    </li>
<?php endforeach; ?>
  </ul>
</section>
<?php endforeach; ?>

<section class="carte formulaire-admin" aria-labelledby="titre-nouvelle-categorie">
  <h2 id="titre-nouvelle-categorie">Nouvelle catégorie</h2>
  <form data-nouvelle-categorie novalidate>
    <p class="alerte alerte--erreur" data-erreur-formulaire role="alert" hidden tabindex="-1"></p>
    <div class="grille grille--3">
      <div class="champ">
        <label for="nouvelle-nom">Nom <span class="obligatoire" aria-hidden="true">*</span></label>
        <input id="nouvelle-nom" name="nom" required maxlength="80" aria-describedby="erreur-nom">
        <p class="champ__erreur" id="erreur-nom"></p>
      </div>
      <div class="champ">
        <label for="nouvelle-parent">Catégorie parente</label>
        <select id="nouvelle-parent" name="parent_id" aria-describedby="aide-parent erreur-parent_id">
          <option value="">Aucune (catégorie principale)</option>
<?php foreach ($categories as $c): if ($c->getParentId()) { continue; } ?>
          <option value="<?= $c->getId() ?>"><?= e(LIBELLES['calque'][$c->getCalque()] . ' · ' . $c->getNom()) ?></option>
<?php endforeach; ?>
        </select>
        <p class="champ__aide" id="aide-parent">Une sous-catégorie prend le calque de sa parente.</p>
        <p class="champ__erreur" id="erreur-parent_id"></p>
      </div>
      <div class="champ">
        <label for="nouvelle-calque">Calque</label>
        <select id="nouvelle-calque" name="calque" aria-describedby="erreur-calque">
<?php foreach (LIBELLES['calque'] as $valeur => $nomCalque): ?>
          <option value="<?= e($valeur) ?>"><?= e($nomCalque) ?></option>
<?php endforeach; ?>
        </select>
        <p class="champ__erreur" id="erreur-calque"></p>
      </div>
    </div>
    <div class="formulaire-admin__actions">
      <button type="submit" class="bouton"><?= icone('plus') ?>Ajouter la catégorie</button>
    </div>
  </form>
</section>
<?php /* COMMIT-FIN J3 */ ?>
<?php admin_fin(); ?>