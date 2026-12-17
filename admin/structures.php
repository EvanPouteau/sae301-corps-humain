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

<?php /* COMMIT-DEBUT J4 · Tableau des structures filtrable par calque et formulaire de fiche (A1) */ ?>
<?php
// ?id=12 : modifier une fiche ; ?nouveau=1 : en créer une. Les deux formulaires envoient à l'API.
$enCours = isset($_GET['id']) ? Structure::lire((int) $_GET['id']) : null;
$creation = isset($_GET['nouveau']);
$fiche = $enCours?->toArray() ?? ['nom' => '', 'id_svg' => '', 'id_source' => '', 'categorie_id' => '', 'description_courte' => '',
    'description_detaillee' => '', 'role' => '', 'position' => ''];
$notes = $enCours ? NoteProfil::lireParStructure($enCours->getId()) : [];
$categories = Categorie::lireTout();
?>
<div class="outils">
  <label class="outils__recherche">
    <span class="visuellement-cache">Rechercher une structure</span>
    <?= icone('recherche') ?>
    <input type="search" placeholder="Rechercher une structure…" data-filtre-texte aria-controls="table-structures">
  </label>
  <div class="puces" role="group" aria-label="Filtrer par calque">
    <button type="button" class="puce" aria-pressed="true" data-filtre-calque=""><?= icone('coche') ?>Tous</button>
<?php foreach (LIBELLES['calque'] as $calque => $libelle): ?>
    <button type="button" class="puce" aria-pressed="false" data-filtre-calque="<?= e($calque) ?>"><?= icone('coche') ?><?= e($libelle) ?></button>
<?php endforeach; ?>
  </div>
  <a class="bouton outils__nouveau" href="<?= e(url('admin/structures.php?nouveau=1#formulaire-structure')) ?>"><?= icone('plus') ?>Nouvelle structure</a>
</div>

<div class="carte table-conteneur">
  <table class="table" id="table-structures">
    <caption class="visuellement-cache">Structures du glossaire</caption>
    <thead>
      <tr><th scope="col">Nom</th><th scope="col">Calque</th><th scope="col">Catégorie</th><th scope="col">Statut</th><th scope="col">Actions</th></tr>
    </thead>
    <tbody>
<?php foreach (Structure::lireTout() as $s): $d = $s->toArray(); ?>
      <tr data-calque="<?= e($d['calque']) ?>" data-texte="<?= e(mb_strtolower($d['nom'] . ' ' . $d['categorie'])) ?>"<?= $enCours?->getId() === $d['id'] ? ' aria-current="true"' : '' ?>>
        <th scope="row"><?= e($d['nom']) ?></th>
        <td class="calque-<?= e($d['calque']) ?>"><span class="pastille pastille--petite"><?= icone(PICTOS_CALQUE[$d['calque']]) ?></span> <?= e(LIBELLES['calque'][$d['calque']]) ?></td>
        <td><?= e($d['categorie']) ?></td>
        <td><?= badge_statut($s->aUnSignalementEnAttente() ? 'signale' : 'publie') ?></td>
        <td class="table__actions">
          <a class="bouton bouton--icone" href="<?= e(url('admin/structures.php?id=' . $d['id'] . '#formulaire-structure')) ?>"><?= icone('crayon') ?><span class="visuellement-cache">Modifier <?= e($d['nom']) ?></span></a>
          <a class="bouton bouton--icone" href="<?= e(url('public/visite.php?structure=' . $d['id'])) ?>"><?= icone('oeil') ?><span class="visuellement-cache">Voir <?= e($d['nom']) ?> sur le site</span></a>
          <button type="button" class="bouton bouton--icone bouton--danger" data-supprimer-structure="<?= $d['id'] ?>" data-nom="<?= e($d['nom']) ?>"><?= icone('corbeille') ?><span class="visuellement-cache">Supprimer <?= e($d['nom']) ?></span></button>
        </td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  <p class="meta table__vide" data-aucun-resultat hidden>Aucune structure ne correspond à la recherche.</p>
</div>

<?php if ($enCours || $creation): ?>
<section class="carte formulaire-admin" id="formulaire-structure" aria-labelledby="titre-formulaire-structure">
  <p class="surtitre"><?= $enCours ? 'Modifier' : 'Nouvelle structure' ?></p>
  <h2 id="titre-formulaire-structure" tabindex="-1"><?= e($enCours ? $fiche['nom'] : 'Nouvelle structure') ?></h2>
  <form data-formulaire-structure="<?= $enCours ? (int) $fiche['id'] : '' ?>" novalidate>
    <p class="alerte alerte--erreur" data-erreur-formulaire role="alert" hidden tabindex="-1"></p>
    <div class="grille grille--2">
      <div class="champ">
        <label for="nom">Nom en français <span class="obligatoire" aria-hidden="true">*</span></label>
        <input id="nom" name="nom" required maxlength="100" value="<?= e($fiche['nom']) ?>" aria-describedby="erreur-nom">
        <p class="champ__erreur" id="erreur-nom"></p>
      </div>
      <div class="champ">
        <label for="categorie_id">Catégorie (glossaire) <span class="obligatoire" aria-hidden="true">*</span></label>
        <select id="categorie_id" name="categorie_id" required aria-describedby="aide-categorie erreur-categorie_id">
          <option value="">Choisir…</option>
<?php foreach (LIBELLES['calque'] as $calque => $libelle): ?>
          <optgroup label="<?= e($libelle) ?>">
<?php foreach ($categories as $c): if ($c->getCalque() !== $calque) { continue; } ?>
            <option value="<?= $c->getId() ?>"<?= (int) $fiche['categorie_id'] === $c->getId() ? ' selected' : '' ?>><?= e($c->getNom()) ?></option>
<?php endforeach; ?>
          </optgroup>
<?php endforeach; ?>
        </select>
        <p class="champ__aide" id="aide-categorie">Le calque est celui de la catégorie.</p>
        <p class="champ__erreur" id="erreur-categorie_id"></p>
      </div>
      <div class="champ">
        <label for="id_svg">Identifiant du corps 3D <span class="obligatoire" aria-hidden="true">*</span></label>
        <input id="id_svg" name="id_svg" required maxlength="60" pattern="[a-z0-9-]+" value="<?= e($fiche['id_svg']) ?>" aria-describedby="aide-id_svg erreur-id_svg">
        <p class="champ__aide" id="aide-id_svg">Clé du catalogue 3D, ex. biceps-brachial.</p>
        <p class="champ__erreur" id="erreur-id_svg"></p>
      </div>
      <div class="champ">
        <label for="id_source">Identifiant BodyParts3D</label>
        <input id="id_source" name="id_source" maxlength="30" value="<?= e($fiche['id_source']) ?>">
      </div>
    </div>
    <div class="champ">
      <label for="description_courte">Description <span class="obligatoire" aria-hidden="true">*</span></label>
      <textarea id="description_courte" name="description_courte" required maxlength="300" aria-describedby="aide-description erreur-description_courte"><?= e($fiche['description_courte']) ?></textarea>
      <p class="champ__aide" id="aide-description">Niveau « Découverte » : une ou deux phrases, 300 caractères au plus.</p>
      <p class="champ__erreur" id="erreur-description_courte"></p>
    </div>
    <div class="champ">
      <label for="description_detaillee">Description détaillée</label>
      <textarea id="description_detaillee" name="description_detaillee" aria-describedby="aide-detaillee"><?= e($fiche['description_detaillee']) ?></textarea>
      <p class="champ__aide" id="aide-detaillee">Niveau « Détaillé ». Vide : la description courte s’affiche.</p>
    </div>
    <div class="grille grille--2">
      <div class="champ">
        <label for="role">Rôle</label>
        <textarea id="role" name="role" maxlength="300" aria-describedby="erreur-role"><?= e($fiche['role']) ?></textarea>
        <p class="champ__erreur" id="erreur-role"></p>
      </div>
      <div class="champ">
        <label for="position">Position</label>
        <textarea id="position" name="position" maxlength="300" aria-describedby="erreur-position"><?= e($fiche['position']) ?></textarea>
        <p class="champ__erreur" id="erreur-position"></p>
      </div>
    </div>
    <fieldset class="formulaire-admin__notes">
      <legend>Notes adaptées au profil</legend>
      <div class="grille grille--3">
<?php foreach (LIBELLES['profil'] as $profil => $libelle): ?>
        <div class="champ">
          <label for="note-<?= e($profil) ?>"><?= e($libelle) ?></label>
          <textarea id="note-<?= e($profil) ?>" name="notes[<?= e($profil) ?>]" data-note="<?= e($profil) ?>" maxlength="500" aria-describedby="erreur-notes_<?= e($profil) ?>"><?= e($notes[$profil] ?? '') ?></textarea>
          <p class="champ__erreur" id="erreur-notes_<?= e($profil) ?>"></p>
        </div>
<?php endforeach; ?>
      </div>
    </fieldset>
    <div class="formulaire-admin__actions">
<?php if ($enCours): ?>
      <button type="button" class="bouton bouton--danger" data-supprimer-structure="<?= (int) $fiche['id'] ?>" data-nom="<?= e($fiche['nom']) ?>"><?= icone('corbeille') ?>Supprimer la structure</button>
<?php endif; ?>
      <a class="bouton bouton--secondaire" href="<?= e(url('admin/structures.php')) ?>">Annuler</a>
      <button type="submit" class="bouton"><?= icone('coche') ?>Enregistrer</button>
    </div>
  </form>
</section>
<?php endif; ?>
<?php /* COMMIT-FIN J4 */ ?>
<?php admin_fin(); ?>