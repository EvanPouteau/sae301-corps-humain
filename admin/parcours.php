<?php
// admin/parcours.php : parcours & étapes de l'administration.
// Propriétaire : Manon · A3 (parcours officiels) · écran 11

// COMMIT-DEBUT J1 · Page « Parcours & étapes » (gabarit de l'administration)
require dirname(__DIR__) . '/includes/init.php';
require __DIR__ . '/gabarit.php';
admin_debut('Parcours & étapes', 'parcours');
?>
<header class="admin__entete">
  <div>
    <h1>Parcours &amp; étapes</h1>
    <p class="meta">Parcours officiels, leurs étapes et leur profil cible.</p>
  </div>
</header>
<?php /* COMMIT-FIN J1 */ ?>

<?php /* COMMIT-DEBUT J4 · Parcours officiels : liste, création, étapes ordonnées, suppression (A3) */ ?>
<?php
// Les parcours privés des visiteurs ne sont jamais listés ici (règle 6) ; ceux de la communauté
// sont visibles pour information, et se décident sur la page Modération.
$tous = Parcours::lireParStatut(['officiel', 'publie', 'en_attente', 'refuse']);
$enCours = isset($_GET['id']) ? Parcours::lire((int) $_GET['id']) : null;
if ($enCours !== null && $enCours->getStatut() !== 'officiel') {
    $enCours = null;
}
$creation = isset($_GET['nouveau']) || $enCours === null;
$donnees = $enCours?->toArray() ?? ['id' => null, 'titre' => '', 'profil_cible' => 'curieux', 'duree' => 'courte', 'etapes' => []];
$structures = Structure::lireTout();
?>
<div class="outils">
  <p class="meta"><?= count($tous) ?> parcours · <?= count(array_filter($tous, fn ($p) => $p->getStatut() === 'officiel')) ?> officiels · <?= count(array_filter($tous, fn ($p) => $p->getAuteurId() !== null)) ?> issus de la communauté</p>
  <a class="bouton outils__nouveau" href="<?= e(url('admin/parcours.php?nouveau=1#titre-formulaire-parcours')) ?>"><?= icone('plus') ?>Nouveau parcours</a>
</div>
<div class="parcours-admin">
  <nav aria-label="Liste des parcours">
    <ul class="parcours-admin__liste">
<?php foreach ($tous as $p): $d = $p->toArray(); $officiel = $d['officiel']; ?>
      <li>
<?php if ($officiel): ?>
        <a class="carte parcours-admin__item" href="<?= e(url('admin/parcours.php?id=' . $d['id'])) ?>"<?= $enCours?->getId() === $d['id'] ? ' aria-current="true"' : '' ?>>
<?php else: ?>
        <a class="carte parcours-admin__item" href="<?= e(url('admin/moderation.php?parcours=' . $d['id'])) ?>">
<?php endif; ?>
          <strong><?= e($d['titre']) ?></strong>
          <span class="meta"><?= $officiel ? 'Officiel' : 'Communauté' ?> · <?= e(LIBELLES['profil'][$d['profil_cible']]) ?> · <?= $d['nombre_etapes'] ?> étapes</span>
          <?= badge_statut($d['statut']) ?>
        </a>
      </li>
<?php endforeach; ?>
    </ul>
  </nav>

  <section class="carte formulaire-admin parcours-admin__editeur" aria-labelledby="titre-formulaire-parcours">
    <p class="surtitre"><?= $creation ? 'Nouveau parcours officiel' : 'Modifier' ?></p>
    <h2 id="titre-formulaire-parcours" tabindex="-1"><?= e($creation ? 'Nouveau parcours' : $donnees['titre']) ?></h2>
    <form data-formulaire-parcours-admin="<?= $creation ? '' : (int) $donnees['id'] ?>" novalidate>
      <p class="alerte alerte--erreur" data-erreur-formulaire role="alert" hidden tabindex="-1"></p>
      <div class="grille grille--2">
        <div class="champ">
          <label for="titre">Titre <span class="obligatoire" aria-hidden="true">*</span></label>
          <input id="titre" name="titre" required maxlength="120" value="<?= e($donnees['titre']) ?>" aria-describedby="erreur-titre">
          <p class="champ__erreur" id="erreur-titre"></p>
        </div>
        <div class="champ">
          <label for="profil_cible">Profil cible <span class="obligatoire" aria-hidden="true">*</span></label>
          <select id="profil_cible" name="profil_cible">
<?php foreach (LIBELLES['profil'] as $valeur => $libelle): ?>
            <option value="<?= e($valeur) ?>"<?= $valeur === $donnees['profil_cible'] ? ' selected' : '' ?>><?= e($libelle) ?></option>
<?php endforeach; ?>
          </select>
        </div>
        <div class="champ">
          <label for="duree">Durée estimée</label>
          <select id="duree" name="duree">
<?php foreach (LIBELLES['duree'] as $valeur => $libelle): ?>
            <option value="<?= e($valeur) ?>"<?= $valeur === $donnees['duree'] ? ' selected' : '' ?>><?= e($libelle) ?></option>
<?php endforeach; ?>
          </select>
        </div>
      </div>
      <h3>Étapes (<span data-nombre-etapes><?= count($donnees['etapes']) ?></span>) <span class="meta">· flèches pour réordonner</span></h3>
      <p class="champ__erreur" id="erreur-etapes" tabindex="-1"></p>
      <ol class="parcours-admin__etapes" data-etapes-admin>
<?php foreach ($donnees['etapes'] as $etape): ?>
        <li class="parcours-admin__etape" data-structure="<?= (int) $etape['structure_id'] ?>">
          <span class="parcours-admin__numero" aria-hidden="true"></span>
          <div>
            <p class="parcours-admin__nom"><?= e($etape['nom']) ?></p>
            <label class="visuellement-cache" for="commentaire-<?= (int) $etape['id'] ?>">Texte d'accompagnement : <?= e($etape['nom']) ?></label>
            <textarea id="commentaire-<?= (int) $etape['id'] ?>" maxlength="300" rows="2" placeholder="Texte d'accompagnement"><?= e($etape['commentaire'] ?? '') ?></textarea>
          </div>
          <div class="table__actions">
            <button type="button" class="bouton bouton--icone" data-monter><?= icone('fleche-haut') ?><span class="visuellement-cache">Monter <?= e($etape['nom']) ?></span></button>
            <button type="button" class="bouton bouton--icone" data-descendre><?= icone('fleche-bas') ?><span class="visuellement-cache">Descendre <?= e($etape['nom']) ?></span></button>
            <button type="button" class="bouton bouton--icone bouton--danger" data-retirer><?= icone('corbeille') ?><span class="visuellement-cache">Retirer <?= e($etape['nom']) ?></span></button>
          </div>
        </li>
<?php endforeach; ?>
      </ol>
      <div class="parcours-admin__ajout">
        <label for="ajout-etape">Ajouter une étape</label>
        <div class="ligne">
          <select id="ajout-etape" data-choix-etape>
            <option value="">Choisir une structure…</option>
<?php foreach (LIBELLES['calque'] as $calque => $libelle): ?>
            <optgroup label="<?= e($libelle) ?>">
<?php foreach ($structures as $st): if ($st->getCalque() !== $calque) { continue; } ?>
              <option value="<?= $st->getId() ?>"><?= e($st->getNom()) ?></option>
<?php endforeach; ?>
            </optgroup>
<?php endforeach; ?>
          </select>
          <button type="button" class="bouton bouton--secondaire" data-ajouter-etape-admin><?= icone('plus') ?>Ajouter</button>
        </div>
      </div>
      <div class="formulaire-admin__actions">
<?php if (!$creation): ?>
        <button type="button" class="bouton bouton--danger" data-supprimer-parcours="<?= (int) $donnees['id'] ?>" data-nom="<?= e($donnees['titre']) ?>"><?= icone('corbeille') ?>Supprimer</button>
        <a class="bouton bouton--secondaire" href="<?= e(url('public/parcours.php?id=' . (int) $donnees['id'])) ?>"><?= icone('oeil') ?>Prévisualiser</a>
<?php endif; ?>
        <button type="submit" class="bouton"><?= icone('coche') ?>Enregistrer</button>
      </div>
    </form>
  </section>
</div>
<template id="modele-etape-admin">
  <li class="parcours-admin__etape">
    <span class="parcours-admin__numero" aria-hidden="true"></span>
    <div>
      <p class="parcours-admin__nom"></p>
      <label class="visuellement-cache"></label>
      <textarea maxlength="300" rows="2" placeholder="Texte d'accompagnement"></textarea>
    </div>
    <div class="table__actions">
      <button type="button" class="bouton bouton--icone" data-monter><?= icone('fleche-haut') ?><span class="visuellement-cache">Monter</span></button>
      <button type="button" class="bouton bouton--icone" data-descendre><?= icone('fleche-bas') ?><span class="visuellement-cache">Descendre</span></button>
      <button type="button" class="bouton bouton--icone bouton--danger" data-retirer><?= icone('corbeille') ?><span class="visuellement-cache">Retirer</span></button>
    </div>
  </li>
</template>
<?php /* COMMIT-FIN J4 */ ?>
<?php admin_fin(); ?>