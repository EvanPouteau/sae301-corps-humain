<?php
// public/carnet.php : « Mon carnet » (favoris, parcours et signalements de l'utilisateur).
// Propriétaire : Julian · V7 (carnet), V8 (mes parcours), V9 (suivi des signalements) · règles 9 et 13

// COMMIT-DEBUT J3-JU6 · Mon carnet : favoris, parcours et signalements avec leur statut
require dirname(__DIR__) . '/includes/init.php';
exiger_page();

$utilisateurId = utilisateur_id();
$favoris = Favori::lireDe($utilisateurId);
$mesParcours = Parcours::lireDe($utilisateurId);
$signalements = Signalement::lireDe($utilisateurId);
$visite = is_file(RACINE . '/public/visite.php');
$guide = is_file(RACINE . '/public/parcours.php');
$creation = is_file(RACINE . '/public/creer-parcours.php');

$titre = 'Mon carnet';
$page = 'carnet';
require RACINE . '/includes/header.php';

/** Date courte en français : « 5 déc. 2026 ». */
function date_courte(string $date): string
{
    $mois = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $t = strtotime($date);
    return date('j', $t) . ' ' . $mois[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}
?>
<div class="conteneur carnet">
  <header class="carnet__entete">
    <div>
      <p class="surtitre">Votre carnet</p>
      <h1>Mon carnet</h1>
      <p class="meta"><?= icone('utilisateur', 'icone--petite') ?> <?= e($_SESSION['utilisateur']['email']) ?></p>
    </div>
    <button type="button" class="bouton bouton--secondaire" data-deconnexion-site><?= icone('deconnexion') ?>Se déconnecter</button>
  </header>

  <section class="carnet__section" aria-labelledby="titre-favoris">
    <h2 id="titre-favoris" tabindex="-1">Mes favoris (<span data-nombre-favoris><?= count($favoris) ?></span>)</h2>
<?php if (!$favoris): ?>
    <p class="alerte"><?= icone('info') ?><span>Aucune structure pour l’instant. Ouvrez une fiche et choisissez « Ajouter au carnet ».</span></p>
<?php else: ?>
    <ul class="grille grille--3 carnet__liste">
<?php foreach ($favoris as $f): ?>
      <li class="carte calque-<?= e($f['calque']) ?>" data-favori="<?= (int) $f['id'] ?>">
        <p class="etiquette-calque"><span class="pastille pastille--petite"><?= icone(PICTOS_CALQUE[$f['calque']]) ?></span><?= e(LIBELLES['calque'][$f['calque']]) ?> · <?= e($f['categorie']) ?></p>
        <h3><?= e($f['nom']) ?></h3>
        <p><?= e($f['description_courte']) ?></p>
        <div class="ligne">
<?php if ($visite): ?>
          <a class="bouton bouton--secondaire bouton--petit" href="<?= e(url('public/visite.php?structure=' . (int) $f['id'])) ?>"><?= icone('explorer') ?>Voir sur le corps</a>
<?php endif; ?>
          <button type="button" class="bouton bouton--texte bouton--petit" data-retirer-favori="<?= (int) $f['id'] ?>"><?= icone('corbeille') ?>Retirer<span class="visuellement-cache"> <?= e($f['nom']) ?> du carnet</span></button>
        </div>
      </li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
  </section>

  <section class="carnet__section" aria-labelledby="titre-mes-parcours">
    <div class="carnet__titre-section">
      <h2 id="titre-mes-parcours">Mes parcours (<?= count($mesParcours) ?>)</h2>
<?php if ($creation): ?>
      <a class="bouton bouton--petit" href="<?= e(url('public/creer-parcours.php')) ?>"><?= icone('plus') ?>Créer mon parcours</a>
<?php endif; ?>
    </div>
<?php if (!$mesParcours): ?>
    <p class="alerte"><?= icone('info') ?><span>Vous n’avez pas encore créé de parcours.</span></p>
<?php else: ?>
    <ul class="carnet__lignes">
<?php foreach ($mesParcours as $p): $donnees = $p->toArray(); ?>
      <li class="carte carnet__ligne">
        <div>
          <h3><?= e($donnees['titre']) ?></h3>
          <p class="meta"><?= icone('horloge', 'icone--petite') ?> <?= $donnees['minutes'] ?> min · <?= $donnees['nombre_etapes'] ?> étapes · <?= e(LIBELLES['profil'][$donnees['profil_cible']]) ?> · modifié le <?= e(date_courte($donnees['date_maj'])) ?></p>
        </div>
        <?= badge_statut($donnees['statut']) ?>
        <div class="ligne">
<?php if ($guide): ?>
          <a class="bouton bouton--secondaire bouton--petit" href="<?= e(url('public/parcours.php?id=' . $donnees['id'])) ?>"><?= icone('lecture') ?>Suivre<span class="visuellement-cache"> <?= e($donnees['titre']) ?></span></a>
<?php endif; ?>
<?php if ($creation): ?>
          <a class="bouton bouton--texte bouton--petit" href="<?= e(url('public/creer-parcours.php?id=' . $donnees['id'])) ?>"><?= icone('crayon') ?>Modifier<span class="visuellement-cache"> <?= e($donnees['titre']) ?></span></a>
<?php endif; ?>
        </div>
      </li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
  </section>

  <section class="carnet__section" aria-labelledby="titre-signalements">
    <h2 id="titre-signalements">Mes signalements (<?= count($signalements) ?>)</h2>
<?php if (!$signalements): ?>
    <p class="alerte"><?= icone('info') ?><span>Vous n’avez signalé aucune erreur. Le bouton « Signaler » se trouve sur chaque fiche.</span></p>
<?php else: ?>
    <ul class="carnet__lignes">
<?php foreach ($signalements as $s): $donnees = $s->toArray(); ?>
      <li class="carte carnet__ligne">
        <div>
          <h3><?= e($donnees['structure']) ?> · <?= e($donnees['champ_libelle']) ?></h3>
          <p class="meta">Envoyé le <?= e(date_courte($donnees['date_creation'])) ?> · « <?= e(mb_strimwidth($donnees['correction'], 0, 90, '…')) ?> »</p>
        </div>
        <?= badge_statut($donnees['statut']) ?>
      </li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
  </section>
</div>
<?php /* COMMIT-FIN J3-JU6 */ ?>
<?php require RACINE . '/includes/footer.php'; ?>
<?php /* COMMIT-DEBUT J4-JU7 · Mon compte : préférences de visite et suppression du compte (RGPD) */ ?>
<section class="conteneur carnet__compte" aria-labelledby="titre-compte">
  <h2 id="titre-compte">Mon compte</h2>
  <p class="meta">Connecté avec <?= e($_SESSION['utilisateur']['email']) ?>. Vos préférences suivent votre compte sur tous vos appareils.</p>
  <form class="carte carnet__preferences" data-preferences-compte novalidate>
    <div class="grille grille--2">
<?php foreach (['profil' => 'Profil', 'niveau' => 'Niveau de lecture', 'duree' => 'Durée de visite préférée'] as $champ => $libelle): ?>
      <div class="champ">
        <label for="pref-<?= $champ ?>"><?= e($libelle) ?></label>
        <select id="pref-<?= $champ ?>" name="<?= $champ ?>">
<?php if ($champ === 'duree'): ?>
          <option value="">Pas de préférence</option>
<?php endif; ?>
<?php foreach (LIBELLES[$champ] as $valeur => $texte): ?>
          <option value="<?= e($valeur) ?>"<?= preference($champ) === $valeur ? ' selected' : '' ?>><?= e($texte) ?></option>
<?php endforeach; ?>
        </select>
      </div>
<?php endforeach; ?>
      <div class="champ">
        <label for="pref-theme">Thème</label>
        <select id="pref-theme" name="theme">
          <option value="">Comme mon appareil</option>
          <option value="clair">Clair</option>
          <option value="sombre">Sombre</option>
        </select>
      </div>
    </div>
    <button type="submit" class="bouton"><?= icone('coche') ?>Enregistrer mes préférences</button>
  </form>
  <div class="carte carnet__danger">
    <h3>Supprimer mon compte</h3>
    <p>Votre adresse e-mail, vos favoris, vos parcours privés ou en attente et vos préférences sont effacés. Vos parcours déjà publiés restent en ligne, sans votre nom. Cette action est définitive.</p>
    <button type="button" class="bouton bouton--danger" data-supprimer-compte><?= icone('corbeille') ?>Supprimer mon compte</button>
  </div>
</section>
<?php /* COMMIT-FIN J4-JU7 */ ?>