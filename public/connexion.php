<?php
// public/connexion.php : connexion (et, via inscription.php, création de compte).
// Propriétaire : Julian · V7 (compte et carnet) · écran 09 · rendu §5.7
// inscription.php définit $mode = 'inscription' puis inclut ce fichier : une seule mise en page, deux onglets.

// COMMIT-DEBUT J2-JU4 · Pages de connexion et d'inscription (onglets, erreurs de la maquette)
require_once dirname(__DIR__) . '/includes/init.php';

$mode = ($mode ?? 'connexion') === 'inscription' ? 'inscription' : 'connexion';
// Après la connexion : la page demandée (?retour=), sinon le carnet s'il existe, sinon la visite.
$retour = adresse_retour(is_file(RACINE . '/public/carnet.php') ? 'public/carnet.php' : 'public/visite.php');
if (!empty($_SESSION['utilisateur'])) {
    header('Location: ' . $retour);
    exit;
}
$suffixeRetour = isset($_GET['retour']) ? '?retour=' . urlencode($retour) : '';

$titre = $mode === 'connexion' ? 'Se connecter' : 'Créer un compte';
$page = 'profil';
require RACINE . '/includes/header.php';
?>
<div class="conteneur compte">
  <section class="compte__presentation" aria-labelledby="titre-carnet">
    <p class="surtitre">Votre carnet</p>
    <h1 id="titre-carnet">La visite reste libre. Le compte sert à garder vos traces.</h1>
    <ul class="compte__avantages">
      <li><?= icone('carnet') ?><span><strong>Vos favoris :</strong> retrouvez vos structures sur tous vos appareils.</span></li>
      <li><?= icone('parcours') ?><span><strong>Vos parcours :</strong> créez-les et proposez-les à la communauté.</span></li>
      <li><?= icone('drapeau') ?><span><strong>Vos signalements :</strong> suivez leur statut (à examiner, validé ou refusé).</span></li>
    </ul>
    <p class="alerte"><?= icone('cadenas') ?><span>Données minimales (e-mail, mot de passe chiffré). Suppression du compte en un clic.</span></p>
  </section>

  <section class="carte compte__carte" aria-labelledby="titre-formulaire">
    <nav class="onglets" aria-label="Connexion ou inscription">
      <a href="<?= e(url('public/connexion.php' . $suffixeRetour)) ?>"<?= $mode === 'connexion' ? ' aria-current="page"' : '' ?>>Se connecter</a>
      <a href="<?= e(url('public/inscription.php' . $suffixeRetour)) ?>"<?= $mode === 'inscription' ? ' aria-current="page"' : '' ?>>Créer un compte</a>
    </nav>
    <h2 id="titre-formulaire"><?= e($titre) ?></h2>

    <form data-formulaire-compte="<?= e($mode) ?>" data-retour="<?= e($retour) ?>" novalidate>
      <p class="alerte alerte--erreur" data-erreur-formulaire role="alert" hidden></p>
      <div class="champ">
        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" required autocomplete="email" placeholder="Ex. prenom.nom@exemple.fr" aria-describedby="erreur-email">
        <p class="champ__erreur" id="erreur-email"></p>
      </div>
      <div class="champ">
        <label for="mot_de_passe">Mot de passe</label>
        <input id="mot_de_passe" name="mot_de_passe" type="password" required minlength="<?= $mode === 'inscription' ? 8 : 1 ?>"
               autocomplete="<?= $mode === 'inscription' ? 'new-password' : 'current-password' ?>"
               aria-describedby="<?= $mode === 'inscription' ? 'aide-mot-de-passe ' : '' ?>erreur-mot_de_passe">
<?php if ($mode === 'inscription'): ?>
        <p class="champ__aide" id="aide-mot-de-passe">8 caractères minimum.</p>
<?php endif; ?>
        <p class="champ__erreur" id="erreur-mot_de_passe"></p>
      </div>
      <button type="submit" class="bouton bouton--large"><?= e($mode === 'connexion' ? 'Se connecter' : 'Créer mon compte') ?></button>
    </form>

    <p class="compte__ou" aria-hidden="true"><span>ou</span></p>
    <a class="bouton bouton--secondaire bouton--large" href="<?= e(url(is_file(RACINE . '/public/visite.php') ? 'public/visite.php' : 'public/index.php')) ?>">Continuer sans compte</a>
  </section>
</div>
<?php /* COMMIT-FIN J2-JU4 */ ?>
<?php require RACINE . '/includes/footer.php'; ?>