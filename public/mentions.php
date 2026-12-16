<?php
// public/mentions.php : mentions légales, crédits et licences, confidentialité, accessibilité, éco-conception.
// Propriétaire : Julian · rendu §5.8 (sécurité et données), §5.9 (accessibilité), annexe A (sources et licences)

// COMMIT-DEBUT J4-JU7 · Mentions légales, licences des modèles 3D, confidentialité, accessibilité, éco-conception
require dirname(__DIR__) . '/includes/init.php';

$titre = 'Mentions légales';
$page = 'mentions';
require RACINE . '/includes/header.php';
?>
<div class="conteneur texte-long">
  <p class="surtitre">insideOut · Visite du corps humain</p>
  <h1>Mentions légales</h1>
  <nav aria-label="Sur cette page">
    <ul class="sommaire">
      <li><a href="#editeur">Éditeur et hébergement</a></li>
      <li><a href="#licences">Sources et licences</a></li>
      <li><a href="#confidentialite">Données personnelles</a></li>
      <li><a href="#accessibilite">Accessibilité</a></li>
      <li><a href="#eco-conception">Éco-conception</a></li>
    </ul>
  </nav>

  <section id="editeur" aria-labelledby="t-editeur">
    <h2 id="t-editeur">Éditeur et hébergement</h2>
    <p>Site réalisé dans le cadre de la SAÉ 301 du BUT Métiers du multimédia et de l’internet, par un groupe de cinq étudiants. Projet pédagogique, sans but commercial.</p>
    <p>Hébergement : InfinityFree (offre gratuite), PHP 8 et MySQL, accès en HTTPS.</p>
    <p class="alerte"><?= icone('info') ?><span>Contenu pédagogique : il ne remplace pas un avis médical. En cas de doute sur votre santé, consultez un professionnel.</span></p>
  </section>

  <section id="licences" aria-labelledby="t-licences">
    <h2 id="t-licences">Sources et licences</h2>
    <p>Les deux « corps de référence » sont des modèles 3D adaptés de bases anatomiques libres. Leur licence impose de citer les auteurs, d’indiquer les modifications et, pour les licences « BY-SA », de partager les modèles modifiés sous la même licence.</p>
    <h3>Corps masculin</h3>
    <ul>
      <li>BodyParts3D, © The Database Center for Life Science, licence <a href="https://creativecommons.org/licenses/by-sa/2.1/jp/deed.fr" hreflang="fr">CC BY-SA 2.1 Japon</a>.</li>
      <li>Z-Anatomy, licence <a href="https://creativecommons.org/licenses/by-sa/4.0/deed.fr" hreflang="fr">CC BY-SA 4.0</a>.</li>
      <li>Modifications : regroupement des pièces en calques (squelette, muscles, organes, système nerveux, peau) et allègement pour le web.</li>
    </ul>
    <h3>Corps féminin</h3>
    <ul>
      <li>Human Reference Atlas, National Institutes of Health (NIH), licence <a href="https://creativecommons.org/licenses/by/4.0/deed.fr" hreflang="fr">CC BY 4.0</a>.</li>
      <li>Pièces complétées à partir de BodyParts3D (CC BY-SA 2.1 Japon) et de Z-Anatomy (CC BY-SA 4.0), déformées vers le corps féminin.</li>
      <li>Modifications : assemblage en calques, déformation, allègement pour le web.</li>
    </ul>
    <p>Les modèles adaptés sont donc diffusés sous licence CC BY-SA 4.0 (la plus récente des licences compatibles). Les crédits du corps affiché sont aussi rappelés sous la scène 3D.</p>
    <h3>Autres éléments</h3>
    <ul>
      <li>Affichage 3D : Three.js (licence MIT) et décodeur Draco (licence Apache 2.0), hébergés avec le site.</li>
      <li>Pictogrammes : dessinés d’après Material Symbols (licence Apache 2.0).</li>
      <li>Logo : créé par le groupe.</li>
      <li>Textes des fiches : rédigés par le groupe à partir de manuels d’anatomie ; signalez une erreur depuis la fiche concernée.</li>
    </ul>
  </section>

  <section id="confidentialite" aria-labelledby="t-confidentialite">
    <h2 id="t-confidentialite">Données personnelles</h2>
    <ul>
      <li>La visite est libre et sans compte. Vos préférences (profil, niveau, durée, thème, corps affiché, calques) restent dans votre navigateur.</li>
      <li>Si vous créez un compte, nous enregistrons votre adresse e-mail, un mot de passe chiffré (bcrypt), vos préférences, vos favoris, vos parcours et vos signalements. Rien d’autre.</li>
      <li>Les statistiques de visite comptent les fiches, calques et parcours ouverts avec le seul profil choisi : ni adresse IP, ni identifiant, ni cookie de suivi.</li>
      <li>Un seul cookie est déposé : celui de la session (connexion et protection des formulaires). Aucun service externe n’est appelé.</li>
      <li>Vous pouvez supprimer votre compte à tout moment depuis « Mon carnet » : vos données sont alors effacées ; vos parcours déjà publiés restent en ligne sans votre nom.</li>
    </ul>
  </section>

  <section id="accessibilite" aria-labelledby="t-accessibilite">
    <h2 id="t-accessibilite">Accessibilité</h2>
    <p>Objectif : niveau AA du référentiel WCAG 2.1. Le site se parcourt entièrement au clavier et reste lisible à 200 % de zoom ; il n’a pas encore été audité par un organisme extérieur.</p>
    <ul>
      <li>Toute la visite se fait sans souris : le glossaire est une arborescence navigable aux flèches, qui remplace le clic sur le corps 3D.</li>
      <li>Si la 3D n’est pas disponible, le glossaire et les fiches restent utilisables.</li>
      <li>Contrastes vérifiés en thème clair et sombre (4,5:1 au moins pour le texte), zones cliquables de 44 px au moins.</li>
      <li>Les animations sont coupées si votre système demande moins de mouvement.</li>
    </ul>
    <p>Un problème d’accès ? Signalez-le depuis une fiche (bouton « Signaler ») : l’équipe le lit lors de la modération.</p>
  </section>

  <section id="eco-conception" aria-labelledby="t-eco">
    <h2 id="t-eco">Éco-conception</h2>
    <ul>
      <li>Aucune bibliothèque ni police téléchargée depuis un autre site ; pas de framework.</li>
      <li>Les modèles 3D sont compressés (Draco) et découpés en calques : on ne télécharge que le corps choisi.</li>
      <li>Images en WebP, pictogrammes regroupés dans un seul fichier SVG.</li>
      <li>Les réponses de l’API sont mises en cache par le navigateur quand c’est possible.</li>
      <li>Le thème sombre réduit la consommation des écrans OLED.</li>
    </ul>
  </section>
</div>
<?php /* COMMIT-FIN J4-JU7 */ ?>
<?php require RACINE . '/includes/footer.php'; ?>