<?php
// public/creer-parcours.php : créer ou modifier son parcours à partir de ses favoris.
// Propriétaire : Dorian · V8 (création de parcours) · écran 09 · règles 5, 6 et 9
// ?id=12 : modifier un de ses parcours (les parcours des autres sont introuvables).

// COMMIT-DEBUT J4-DO5 · Créer mon parcours : favoris, étapes ordonnées, profil, durée, visibilité
require dirname(__DIR__) . '/includes/init.php';
exiger_page();

$utilisateurId = utilisateur_id();
$existant = isset($_GET['id']) ? Parcours::lire((int) $_GET['id']) : null;
if (isset($_GET['id']) && ($existant === null || $existant->getAuteurId() !== $utilisateurId)) {
    http_response_code(404);
    $existant = null;
}
$favoris = Favori::lireDe($utilisateurId);
$toutes = Structure::lireTout();
$donnees = $existant?->toArray();

$titre = $existant ? 'Modifier mon parcours' : 'Créer mon parcours';
$page = 'carnet';
$styles = ['parcours.css'];
$scripts = ['parcours.js'];
require RACINE . '/includes/header.php';
?>
<div class="conteneur creation" data-creation="<?= $existant ? (int) $donnees['id'] : '' ?>"
     data-parcours="<?= e(json_encode($donnees, JSON_UNESCAPED_UNICODE)) ?>">
  <header class="creation__entete">
    <div>
      <p class="surtitre">Mon carnet · <?= $existant ? 'Modifier un parcours' : 'Nouveau parcours' ?></p>
      <h1><?= e($titre) ?></h1>
    </div>
    <p class="meta" data-brouillon aria-live="polite"></p>
  </header>
<?php if (http_response_code() === 404): ?>
  <p class="alerte alerte--erreur" role="alert"><?= icone('alerte') ?><span>Ce parcours n’existe pas. Vous pouvez en créer un nouveau.</span></p>
<?php endif; ?>
<?php if ($existant && $donnees['statut'] === 'publie'): ?>
  <p class="alerte"><?= icone('info') ?><span>Ce parcours est publié : si vous le modifiez, il repassera « À examiner » le temps que l’équipe le relise.</span></p>
<?php endif; ?>

  <form class="creation__grille" data-formulaire-parcours novalidate>
    <section class="panneau creation__favoris" aria-labelledby="titre-favoris">
      <h2 id="titre-favoris">Mes favoris (<?= count($favoris) ?>)</h2>
      <p class="meta">Ajoutez une structure à votre parcours.</p>
<?php if (!$favoris): ?>
      <p class="alerte"><?= icone('info') ?><span>Votre carnet est vide : ajoutez des structures depuis le glossaire ci-contre ou depuis leur fiche.</span></p>
<?php endif; ?>
      <ul class="creation__liste-favoris">
<?php foreach ($favoris as $f): ?>
        <li class="creation__favori">
          <span><strong><?= e($f['nom']) ?></strong><span class="meta"><?= e(LIBELLES['calque'][$f['calque']]) ?></span></span>
          <button type="button" class="bouton bouton--secondaire bouton--petit" data-ajouter-etape="<?= (int) $f['id'] ?>" data-nom="<?= e($f['nom']) ?>" data-calque="<?= e($f['calque']) ?>">
            <?= icone('plus') ?><span data-libelle>Ajouter</span><span class="visuellement-cache"> <?= e($f['nom']) ?></span>
          </button>
        </li>
<?php endforeach; ?>
      </ul>
    </section>

    <section class="panneau creation__etapes" aria-labelledby="titre-etapes">
      <p class="alerte alerte--erreur" data-erreur-formulaire role="alert" hidden tabindex="-1"></p>
      <div class="champ">
        <label for="titre">Titre du parcours <span class="obligatoire" aria-hidden="true">*</span></label>
        <input id="titre" name="titre" required maxlength="120" aria-describedby="aide-titre erreur-titre">
        <p class="champ__aide" id="aide-titre">Visible par les autres visiteurs après validation.</p>
        <p class="champ__erreur" id="erreur-titre"></p>
      </div>
      <h2 id="titre-etapes">Étapes (<span data-nombre-etapes>0</span>) <span class="meta">· glisser-déposer ou flèches ↑ ↓</span></h2>
      <p class="champ__erreur" id="erreur-etapes" tabindex="-1"></p>
      <ol class="creation__liste-etapes" data-liste-etapes aria-describedby="titre-etapes"></ol>
      <div class="creation__ajout">
        <label for="ajout-glossaire">Ajouter une étape depuis le glossaire</label>
        <div class="ligne">
          <select id="ajout-glossaire" data-choix-glossaire>
            <option value="">Choisir une structure…</option>
<?php foreach (LIBELLES['calque'] as $calque => $libelle): ?>
            <optgroup label="<?= e($libelle) ?>">
<?php foreach ($toutes as $s): if ($s->getCalque() !== $calque) { continue; } ?>
              <option value="<?= $s->getId() ?>" data-calque="<?= e($calque) ?>"><?= e($s->getNom()) ?></option>
<?php endforeach; ?>
            </optgroup>
<?php endforeach; ?>
          </select>
          <button type="button" class="bouton bouton--secondaire" data-ajouter-glossaire><?= icone('plus') ?>Ajouter</button>
        </div>
      </div>
    </section>

    <section class="panneau creation__parametres" aria-labelledby="titre-parametres">
      <h2 id="titre-parametres">Paramètres</h2>
      <fieldset class="champ">
        <legend>Profil cible</legend>
        <div class="puces">
<?php foreach (LIBELLES['profil'] as $profil => $libelle): ?>
          <label class="puce"><input type="radio" name="profil_cible" value="<?= e($profil) ?>"<?= $profil === preference('profil') ? ' checked' : '' ?>><?= icone('coche') ?><?= e($libelle) ?></label>
<?php endforeach; ?>
        </div>
        <p class="champ__erreur" id="erreur-profil_cible"></p>
      </fieldset>
      <fieldset class="champ">
        <legend>Durée estimée</legend>
        <div class="puces">
<?php foreach (LIBELLES['duree'] as $duree => $libelle): ?>
          <label class="puce"><input type="radio" name="duree" value="<?= e($duree) ?>"<?= $duree === (preference('duree') ?? 'courte') ? ' checked' : '' ?>><?= icone('coche') ?><?= e($libelle) ?></label>
<?php endforeach; ?>
        </div>
        <p class="meta" data-resume-duree><?= icone('horloge', 'icone--petite') ?><span></span></p>
        <p class="champ__erreur" id="erreur-duree"></p>
      </fieldset>
      <fieldset class="champ creation__visibilite">
        <legend>Visibilité</legend>
        <label class="creation__choix"><input type="radio" name="visibilite" value="prive" checked><span><strong>Privé</strong><span class="meta">Visible seulement par moi.</span></span></label>
        <label class="creation__choix"><input type="radio" name="visibilite" value="public"><span><strong>Proposer au public</strong><span class="meta">Publié après validation par l'équipe.</span></span></label>
      </fieldset>
      <button type="submit" class="bouton bouton--large" data-enregistrer>Enregistrer</button>
<?php if ($existant): ?>
      <a class="bouton bouton--secondaire bouton--large" href="<?= e(url('public/parcours.php?id=' . (int) $donnees['id'])) ?>"><?= icone('oeil') ?>Aperçu du parcours</a>
<?php endif; ?>
      <a class="bouton bouton--texte bouton--large" href="<?= e(url('public/carnet.php')) ?>" data-annuler>Annuler</a>
    </section>
  </form>
</div>
<template id="modele-etape">
  <li class="creation__etape" draggable="true">
    <span class="creation__poignee" aria-hidden="true"><?= icone('poignee') ?></span>
    <span class="creation__numero" aria-hidden="true"></span>
    <div class="creation__contenu">
      <p class="creation__nom"></p>
      <label class="visuellement-cache" data-libelle-commentaire></label>
      <textarea class="creation__commentaire" maxlength="300" rows="2" placeholder="Commentaire de l'étape (facultatif)"></textarea>
    </div>
    <div class="creation__boutons">
      <button type="button" class="bouton bouton--icone" data-monter><?= icone('fleche-haut') ?><span class="visuellement-cache"></span></button>
      <button type="button" class="bouton bouton--icone" data-descendre><?= icone('fleche-bas') ?><span class="visuellement-cache"></span></button>
      <button type="button" class="bouton bouton--icone bouton--danger" data-retirer><?= icone('corbeille') ?><span class="visuellement-cache"></span></button>
    </div>
  </li>
</template>
<?php /* COMMIT-FIN J4-DO5 */ ?>
<?php require RACINE . '/includes/footer.php'; ?>