<?php
// public/index.php : accueil et questionnaire de départ.
// Propriétaire : Dorian · V1 (questionnaire), V5 (parcours populaires) · écrans 01 et M1

// COMMIT-DEBUT J1-DO1 · Accueil et questionnaire (4 questions + affichage)
require dirname(__DIR__) . '/includes/init.php';

$titre = 'Explorez le corps humain';
$page = 'accueil';
$styles = ['parcours.css'];
$scripts = ['questionnaire.js'];
$nombreStructures = Structure::compter(); // le vrai nombre, pas les « 120 » d'exemple de la maquette
$destination = is_file(RACINE . '/public/visite.php') ? url('public/visite.php') : url('public/index.php');
require RACINE . '/includes/header.php';

/** Une puce de choix (bouton radio ou case à cocher dessiné en puce). */
function puce(string $type, string $nom, string $valeur, string $libelle): string
{
    return '<label class="puce"><input type="' . $type . '" name="' . e($nom) . '" value="' . e($valeur) . '">'
        . icone('coche') . e($libelle) . '</label>';
}
?>
<section class="accueil-hero conteneur">
  <div class="accueil-hero__texte">
    <p class="surtitre">Visite virtuelle adaptative</p>
    <h1>Explorez le corps humain, à votre rythme.</h1>
    <p class="texte-grand">Choisissez un profil, une durée et ce que vous voulez voir : os, muscles, organes ou nerfs. La visite s'adapte à vous, sans jargon inutile.</p>
    <div class="ligne">
      <a class="bouton" href="#questionnaire"><?= icone('lecture') ?>Commencer la visite</a>
<?php if (is_file(RACINE . '/public/parcours.php')): ?>
      <a class="bouton bouton--secondaire" href="<?= e(url('public/parcours.php')) ?>">Voir les parcours</a>
<?php endif; ?>
    </div>
    <ul class="chiffres-cles">
      <li><?= icone('explorer', 'icone--petite') ?>4 calques anatomiques</li>
      <li><?= icone('livre', 'icone--petite') ?><?= $nombreStructures ?> structures</li>
      <li><?= icone('coche', 'icone--petite') ?>Contenus relus</li>
    </ul>
  </div>

  <!-- Illustration décorative : la visite réelle se fait sur le corps 3D. -->
  <div class="accueil-hero__visuel" aria-hidden="true">
    <ul class="accueil-hero__calques">
      <li class="calque-muscles"><span class="pastille"></span>Muscles<span class="bascule__piste bascule__piste--active"></span></li>
      <li class="calque-organes"><span class="pastille"></span>Organes<span class="bascule__piste bascule__piste--active"></span></li>
      <li class="calque-squelette"><span class="pastille"></span>Squelette<span class="bascule__piste"></span></li>
    </ul>
    <svg class="accueil-hero__corps" viewBox="0 0 200 330">
      <g fill="none" stroke="#C9D8F2" stroke-width="3">
        <circle cx="100" cy="30" r="22"/>
        <path d="M88 52v10l-30 12-10 70-6 60M112 52v10l30 12 10 70 6 60M70 80v90l-6 150M130 80v90l6 150M100 170v150"/>
      </g>
      <g fill="#C9524A">
        <ellipse cx="62" cy="88" rx="9" ry="12"/><ellipse cx="138" cy="88" rx="9" ry="12"/>
        <ellipse cx="55" cy="130" rx="6" ry="18"/><ellipse cx="145" cy="130" rx="6" ry="18"/>
        <ellipse cx="84" cy="235" rx="10" ry="28"/><ellipse cx="116" cy="235" rx="10" ry="28"/>
      </g>
      <g fill="#7B5EA7">
        <ellipse cx="100" cy="30" rx="13" ry="10"/><ellipse cx="88" cy="100" rx="10" ry="16"/>
        <ellipse cx="112" cy="100" rx="10" ry="16"/><ellipse cx="100" cy="140" rx="16" ry="10"/>
      </g>
    </svg>
    <div class="accueil-hero__fiche">
      <span class="pastille calque-organes"></span>
      <span><strong>Le cœur</strong><br><span class="meta">Système cardiovasculaire</span></span>
    </div>
  </div>
</section>

<section class="conteneur">
  <form id="questionnaire" class="carte questionnaire" action="<?= e($destination) ?>" method="get" aria-labelledby="titre-questionnaire">
    <div class="questionnaire__entete">
      <div>
        <h2 id="titre-questionnaire">Personnalisez votre visite</h2>
        <p class="meta">4 questions, 20 secondes. Vos réponses restent modifiables à tout moment.</p>
      </div>
      <p class="questionnaire__duree meta"><?= icone('horloge', 'icone--petite') ?><span id="duree-estimee">Durée estimée de la visite : 30 min</span></p>
    </div>

    <div class="questionnaire__questions">
      <fieldset>
        <legend>1 · Je suis…</legend>
        <div class="puces">
          <?= puce('radio', 'profil', 'sportif', 'Sportif') ?>
          <?= puce('radio', 'profil', 'etudiant', 'Étudiant') ?>
          <?= puce('radio', 'profil', 'curieux', 'Curieux') ?>
        </div>
      </fieldset>
      <fieldset>
        <legend>2 · Je veux voir</legend>
        <div class="puces">
          <?= puce('checkbox', 'calques', 'muscles', 'Muscles') ?>
          <?= puce('checkbox', 'calques', 'squelette', 'Squelette') ?>
          <?= puce('checkbox', 'calques', 'organes', 'Organes') ?>
          <?= puce('checkbox', 'calques', 'systeme_nerveux', 'Système nerveux') ?>
        </div>
      </fieldset>
      <fieldset>
        <legend>3 · J'ai…</legend>
        <div class="puces">
          <?= puce('radio', 'duree', 'courte', '15 min') ?>
          <?= puce('radio', 'duree', 'moyenne', '30 min') ?>
          <?= puce('radio', 'duree', 'longue', '60 min') ?>
        </div>
      </fieldset>
      <fieldset>
        <legend>4 · Niveau de détail</legend>
        <div class="puces">
          <?= puce('radio', 'niveau', 'decouverte', 'Découverte') ?>
          <?= puce('radio', 'niveau', 'detaille', 'Détaillé') ?>
        </div>
      </fieldset>
    </div>

    <div class="questionnaire__pied">
      <fieldset class="questionnaire__ligne">
        <legend>Affichage</legend>
        <div class="puces">
          <?= puce('radio', 'theme', 'clair', 'Clair') ?>
          <?= puce('radio', 'theme', 'sombre', 'Sombre') ?>
        </div>
      </fieldset>
      <fieldset class="questionnaire__ligne">
        <legend>Corps affiché</legend>
        <div class="puces">
          <?= puce('radio', 'corps', 'femme', 'Femme') ?>
          <?= puce('radio', 'corps', 'homme', 'Homme') ?>
        </div>
      </fieldset>
      <p class="meta questionnaire__info">Sans compte : vos choix sont gardés dans ce navigateur.</p>
      <button class="bouton" type="submit"><?= icone('chevron-droite') ?>Lancer ma visite</button>
    </div>
  </form>
</section>
<?php /* COMMIT-FIN J1-DO1 */ ?>
<?php /* COMMIT-DEBUT J3-DO3 · Accueil : parcours populaires */ ?>
<?php if (is_file(RACINE . '/public/parcours.php')): ?>
<section class="conteneur populaires" aria-labelledby="titre-populaires">
  <div class="populaires__entete">
    <div>
      <h2 id="titre-populaires">Parcours populaires</h2>
      <p>Conçus par l'équipe pédagogique ou proposés par des visiteurs, puis validés.</p>
    </div>
    <a href="<?= e(url('public/parcours.php')) ?>">Tous les parcours<?= icone('chevron-droite', 'icone--petite') ?></a>
  </div>
  <ul class="grille grille--3">
<?php foreach (Parcours::lirePopulaires(3) as $p): $d = $p->toArray(); ?>
    <li class="carte carte-parcours">
      <p><span class="etiquette-profil">Profil <?= e(mb_strtolower(LIBELLES['profil'][$d['profil_cible']])) ?></span></p>
      <h3><a href="<?= e(url('public/parcours.php?id=' . $d['id'])) ?>"><?= e($d['titre']) ?></a></h3>
      <p class="meta"><?= e(implode(', ', array_column(array_slice($d['etapes'], 0, 3), 'nom'))) ?><?= $d['nombre_etapes'] > 3 ? '…' : '' ?></p>
      <p class="carte-parcours__infos meta"><?= icone('horloge', 'icone--petite') ?><?= $d['minutes'] ?> min <?= icone('parcours', 'icone--petite') ?><?= $d['nombre_etapes'] ?> étapes</p>
    </li>
<?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
<?php /* COMMIT-FIN J3-DO3 */ ?>
<?php require RACINE . '/includes/footer.php'; ?>