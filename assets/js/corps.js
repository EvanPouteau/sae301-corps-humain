// corps.js : page de visite. Relie le corps 3D (corps3d.js), les bascules de calques,
// le glossaire et la fiche.
// Propriétaire : Serena · V2 (corps et calques), V3 (glossaire), V4 (fiche) · écrans 02, 03, M2, M3
//
// Organisation : le corps est créé au chargement de la page (fonction demarrer). Les blocs
// ajoutés ensuite s'y branchent par deux listes :
//   preparations : fonctions qui complètent la liste des structures avant la création du corps ;
//   auDemarrage  : fonctions appelées une fois le corps créé (corps vaut null sans WebGL).

// COMMIT-DEBUT J1-SE1 · Corps 3D et bascules de calques (données du catalogue)
import { Corps3D } from './corps3d.js';
import { CALQUES, STRUCTURES, MODELES } from './catalogue.js';

// Les 4 calques de la charte. « Vaisseaux » existe dans les modèles mais pas dans la charte
// ni dans la base : il n'est jamais proposé.
const CALQUES_SITE = Object.fromEntries(Object.entries(CALQUES).filter(([, def]) => !def.horsCharte));
const BASE = document.querySelector('meta[name="base-url"]').content;
const zone = document.querySelector('[data-visite]');
const preparations = [];
const auDemarrage = [];
let corps = null;

function webglDisponible() {
  try {
    const canvas = document.createElement('canvas');
    return Boolean(window.WebGLRenderingContext && (canvas.getContext('webgl2') || canvas.getContext('webgl')));
  } catch {
    return false;
  }
}

function afficherMessageCorps(texte) {
  const message = document.createElement('p');
  message.className = 'alerte alerte--erreur visite__message';
  message.setAttribute('role', 'alert');
  message.textContent = texte;
  zone.querySelector('#corps').append(message);
}

async function structuresDuCorps() {
  let liste = STRUCTURES.filter((s) => CALQUES_SITE[s.calque]);
  for (const preparer of preparations) liste = await preparer(liste);
  return liste;
}

// Bascules de calques : chaque case affiche ou masque un calque, et suit l'état du corps.
function brancherCalques() {
  const cases = zone.querySelectorAll('input[data-calque]');
  const maj = (visibles) => { for (const c of cases) c.checked = visibles.includes(c.dataset.calque); };
  maj(corps.calquesVisibles());
  for (const c of cases) {
    c.addEventListener('change', () => corps.afficherCalque(c.dataset.calque, c.checked));
  }
  corps.addEventListener('calques', (e) => maj(e.detail));
}

// Zoom avant, zoom arrière et réinitialisation (V2). On rapproche ou éloigne la caméra du
// point visé ; OrbitControls respecte ses distances minimale et maximale.
function brancherZoom() {
  for (const bouton of zone.querySelectorAll('[data-zoom]')) {
    bouton.addEventListener('click', () => {
      if (bouton.dataset.zoom === 'reinitialiser') {
        corps.vueDe('face');
        return;
      }
      const cible = corps.controles.target;
      corps.camera.position.sub(cible).multiplyScalar(Number(bouton.dataset.zoom)).add(cible);
      corps.controles.update();
    });
  }
}

// Rappel des choix du questionnaire, sous le corps.
function afficherRappel() {
  const LIBELLES = { sportif: 'Sportif', etudiant: 'Étudiant', curieux: 'Curieux', decouverte: 'Découverte', detaille: 'Détaillé', courte: '15 min', moyenne: '30 min', longue: '60 min' };
  const prefs = window.Prefs.lire();
  zone.querySelector('#rappel-choix').textContent = [prefs.profil, prefs.duree, prefs.niveau]
    .filter(Boolean).map((v) => LIBELLES[v]).join(' · ');
}

// Crédits des modèles affichés (licences CC BY-SA et CC BY : l'attribution est obligatoire).
function afficherCredits(modele) {
  zone.querySelector('#credits-modele').textContent = MODELES[modele].credits;
}

async function demarrer() {
  if (!zone) return;
  afficherRappel();
  const structures = await structuresDuCorps();
  if (!webglDisponible()) {
    afficherMessageCorps('Votre navigateur ne peut pas afficher le corps en 3D. Le glossaire et les fiches restent disponibles.');
    for (const brancher of auDemarrage) await brancher(null, structures);
    return;
  }
  const prefs = window.Prefs.lire();
  const calquesVisibles = prefs.calques.filter((c) => CALQUES_SITE[c]);
  corps = new Corps3D(zone.querySelector('#corps'), {
    structures,
    calques: CALQUES_SITE,
    modele: MODELES[prefs.corps] ? prefs.corps : 'homme',
    cheminModeles: `${BASE}assets/3d/modeles/`,
    calquesVisibles: calquesVisibles.length ? calquesVisibles : ['squelette'],
  });
  corps.addEventListener('erreur', () => afficherMessageCorps('Le modèle 3D n\'a pas pu être chargé. Rechargez la page ou réessayez plus tard.'));
  corps.addEventListener('modele', (e) => afficherCredits(e.detail));
  afficherCredits(corps.modele);
  brancherCalques();
  brancherZoom();
  for (const brancher of auDemarrage) await brancher(corps, structures);
}

// Les modules s'exécutent avant DOMContentLoaded : tous les blocs ci-dessous sont donc
// déjà inscrits dans preparations et auDemarrage quand demarrer() s'exécute.
document.addEventListener('DOMContentLoaded', demarrer);
// COMMIT-FIN J1-SE1
// COMMIT-DEBUT J2-SE3 · Glossaire de la visite, chargé depuis l'API
import { chargerArbre, creerGlossaire } from './glossaire.js';

let glossaire = null;
// Le glossaire est créé avec ou sans WebGL : c'est l'alternative clavier au corps 3D.
auDemarrage.push(async () => {
  const conteneur = zone.querySelector('#glossaire');
  conteneur.append(document.getElementById('modele-recherche-glossaire').content.cloneNode(true));
  glossaire = creerGlossaire(conteneur, await chargerArbre());
});
// COMMIT-FIN J2-SE3
// COMMIT-DEBUT J2-SE4 · Glossaire relié au corps 3D, vues, corps Homme/Femme, thème
// Le catalogue 3D (clé id_svg) est croisé avec la base (clé id) : le corps ne garde que les
// structures qui ont une fiche, avec le nom de la base et leur identifiant en base (idBase).
preparations.push(async (liste) => {
  const enBase = new Map();
  const parcourir = (categories) => {
    for (const c of categories) {
      for (const s of c.structures) enBase.set(s.id_svg, s);
      parcourir(c.enfants);
    }
  };
  parcourir(await chargerArbre());
  if (!enBase.size) return liste; // API indisponible : le corps reste utilisable avec le catalogue seul
  return liste
    .filter((s) => enBase.has(s.id))
    .map((s) => ({ ...s, nom: enBase.get(s.id).nom, idBase: enBase.get(s.id).id }));
});

auDemarrage.push(async (corps) => {
  if (!corps) return;
  const conteneurGlossaire = zone.querySelector('#glossaire');

  // Glossaire → corps : cliquer sélectionne et cadre la structure, cocher l'allume (règle 2).
  conteneurGlossaire.addEventListener('activation', (e) => corps.selectionner(e.detail.id_svg));
  conteneurGlossaire.addEventListener('coche', (e) => corps.allumer(e.detail.map((s) => s.id_svg)));
  // Corps → glossaire : la structure cliquée sur le corps est mise en avant dans l'arbre.
  corps.addEventListener('selection', (e) => {
    if (e.detail?.idBase) glossaire?.marquerActif(e.detail.idBase);
  });
  // Les calques affichés sont retenus pour la prochaine visite.
  corps.addEventListener('calques', (e) => window.Prefs.ecrire({ calques: e.detail }));

  // Vues Face / Dos / Profil et choix du corps (la bascule garde calques et sélection).
  const scene = zone.querySelector('.visite__scene');
  scene.append(document.getElementById('modele-commandes-corps').content.cloneNode(true));
  for (const bouton of scene.querySelectorAll('[data-vue]')) {
    bouton.addEventListener('click', () => corps.vueDe(bouton.dataset.vue));
  }
  for (const choix of scene.querySelectorAll('input[name="corps"]')) {
    choix.checked = choix.value === corps.modele;
    choix.addEventListener('change', () => {
      corps.changerModele(choix.value);
      window.Prefs.ecrire({ corps: choix.value });
      window.annoncer(`Corps affiché : ${choix.value === 'femme' ? 'Femme' : 'Homme'}`);
    });
  }

  // Thème : la scène relit ses couleurs (variables CSS) quand le thème change.
  const majTheme = () => requestAnimationFrame(() => corps.majTheme());
  document.addEventListener('prefs', majTheme);
  window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', majTheme);
});
// COMMIT-FIN J2-SE4
// COMMIT-DEBUT J3-SE6 · Fiche d'une structure : chargée selon le profil et le niveau, carnet, signalement
import { ouvrirSignalement } from './signalement.js';

const NOMS_CALQUES = { squelette: 'Squelette', muscles: 'Muscles', organes: 'Organes', systeme_nerveux: 'Système nerveux' };
const NOMS_PROFILS = { sportif: 'sportif', etudiant: 'étudiant', curieux: 'curieux' };
const panneauFiche = zone?.querySelector('#panneau-fiche');
const contenuAide = panneauFiche?.innerHTML;
let ficheOuverte = null; // id en base de la structure affichée

/** Ouvre la fiche d'une structure (id en base). Les textes passent par textContent (pas de HTML injecté). */
async function afficherFiche(id) {
  if (!id || id === ficheOuverte) return;
  ficheOuverte = id;
  const prefs = window.Prefs.lire();
  const reponse = await window.appelApi(`api/structure.php?id=${id}&profil=${prefs.profil}&niveau=${prefs.niveau}`);
  if (ficheOuverte !== id) return; // une autre fiche a été demandée entretemps
  if (!reponse.ok) {
    ficheOuverte = null;
    window.annoncer(reponse.erreur);
    return;
  }
  const fiche = reponse.data;
  const vue = document.getElementById('modele-fiche').content.cloneNode(true);
  const article = vue.querySelector('.fiche');
  const remplir = (cle, texte) => {
    const bloc = article.querySelector(`[data-bloc="${cle}"]`);
    bloc.hidden = !texte;
    article.querySelector(`[data-${cle}]`).textContent = texte ?? '';
  };
  article.classList.add(`calque-${fiche.calque}`);
  article.dataset.structure = fiche.id;
  article.querySelector('[data-calque]').textContent = `Calque · ${NOMS_CALQUES[fiche.calque]}`;
  article.querySelector('[data-nom]').textContent = fiche.nom;
  article.querySelector('[data-description]').textContent = fiche.description;
  article.querySelector('[data-signale]').hidden = !fiche.signale;
  remplir('role', fiche.role);
  remplir('position', fiche.position);
  // Règle 4 : sans note pour le profil du visiteur, la description générale suffit.
  remplir('note', fiche.note?.texte);
  article.querySelector('[data-note-titre]').textContent = `Pour le profil ${NOMS_PROFILS[fiche.profil]}`;
  majBoutonCarnet(article, fiche.favori);
  panneauFiche.replaceChildren(vue);
  panneauFiche.dataset.ouvert = '';
  window.annoncer(`Fiche ouverte : ${fiche.nom}`);
  document.dispatchEvent(new CustomEvent('fiche', { detail: fiche }));
}

function fermerFiche() {
  ficheOuverte = null;
  panneauFiche.innerHTML = contenuAide;
  delete panneauFiche.dataset.ouvert;
  document.dispatchEvent(new CustomEvent('fiche', { detail: null }));
}

/** Une pièce du corps sans fiche (ex. un os non décrit) : on le dit au lieu de rester muet. */
function afficherSansFiche(nom) {
  ficheOuverte = null;
  const message = document.createElement('p');
  message.className = 'alerte';
  message.textContent = `« ${nom} » n'a pas encore de fiche. Choisissez une structure du glossaire.`;
  panneauFiche.replaceChildren(message);
}

function majBoutonCarnet(article, dansLeCarnet) {
  const bouton = article.querySelector('[data-carnet]');
  bouton.setAttribute('aria-pressed', String(Boolean(dansLeCarnet)));
  bouton.querySelector('[data-carnet-libelle]').textContent = dansLeCarnet ? 'Dans votre carnet' : 'Ajouter au carnet';
}

// « Ajouter au carnet » : 201 ajouté, 401 il faut un compte, 409 déjà présent. Un second clic retire.
async function basculerCarnet(article) {
  const id = Number(article.dataset.structure);
  const present = article.querySelector('[data-carnet]').getAttribute('aria-pressed') === 'true';
  const reponse = await window.appelApi('api/favori.php', { methode: present ? 'DELETE' : 'POST', donnees: { structure_id: id } });
  const message = article.querySelector('[data-message-carnet]');
  message.hidden = false;
  if (reponse.statut === 401) {
    const retour = encodeURIComponent(`${window.location.pathname}?structure=${id}`);
    message.innerHTML = `Connectez-vous pour ajouter cette structure à votre carnet. <a href="${BASE}public/connexion.php?retour=${retour}">Se connecter</a>`;
    return;
  }
  if (!reponse.ok && reponse.statut !== 409) {
    message.textContent = reponse.erreur;
    return;
  }
  majBoutonCarnet(article, !present);
  message.textContent = present ? 'Retiré de votre carnet.' : 'Ajouté à votre carnet.';
  window.annoncer(message.textContent);
}

panneauFiche?.addEventListener('click', (e) => {
  const article = e.target.closest('.fiche');
  if (!article) return;
  if (e.target.closest('[data-fermer-fiche]')) {
    fermerFiche();
    corps?.selectionner(null, { cadrer: false });
  }
  else if (e.target.closest('[data-carnet]')) basculerCarnet(article);
  else if (e.target.closest('[data-signaler]')) ouvrirSignalement(Number(article.dataset.structure));
});

// Après un signalement envoyé, la fiche affiche tout de suite la mention « Signalé ».
document.addEventListener('signalement', (e) => {
  const article = panneauFiche?.querySelector(`.fiche[data-structure="${e.detail.structure_id}"]`);
  if (article) article.querySelector('[data-signale]').hidden = false;
});

auDemarrage.push(async (corps) => {
  // Glossaire : ouvre la fiche, avec ou sans corps 3D (le glossaire suffit pour tout consulter).
  zone.querySelector('#glossaire').addEventListener('activation', (e) => afficherFiche(e.detail.id));
  if (!corps) return;
  corps.addEventListener('selection', (e) => {
    if (!e.detail) fermerFiche();
    else if (e.detail.sansFiche) afficherSansFiche(e.detail.nom);
    else afficherFiche(e.detail.idBase);
  });
});
// COMMIT-FIN J3-SE6
// COMMIT-DEBUT J3-SE7 · Niveau de détail dans la fiche, liens directs (?structure=), clavier et parcours proposé
const PROFILS_LIBELLES = { sportif: 'Sportif', etudiant: 'Étudiant', curieux: 'Curieux' };
const NIVEAUX_LIBELLES = { decouverte: 'Découverte', detaille: 'Détaillé' };

function majRappel() {
  const rappel = zone?.querySelector('#rappel-choix');
  if (!rappel) return;
  const prefs = window.Prefs.lire();
  rappel.textContent = `${PROFILS_LIBELLES[prefs.profil]} · ${NIVEAUX_LIBELLES[prefs.niveau]}`;
}
majRappel();

// À chaque fiche ouverte, on insère les deux boutons « Découverte / Détaillé » sous le titre
// et on synchronise la sélection dans le glossaire (le clic 3D met aussi à jour l'arbre).
document.addEventListener('fiche', (e) => {
  const fiche = e.detail;
  if (!fiche) return;
  glossaire?.marquerActif(fiche.id);
  const article = panneauFiche.querySelector('.fiche');
  const blocNiveau = document.getElementById('modele-niveau').content.cloneNode(true);
  for (const radio of blocNiveau.querySelectorAll('input')) {
    radio.checked = radio.value === fiche.niveau;
    radio.addEventListener('change', async () => {
      await window.Prefs.ecrire({ niveau: radio.value });
      majRappel();
      ficheOuverte = null;
      afficherFiche(fiche.id);
    });
  }
  article.querySelector('.fiche__titre').after(blocNiveau);
});

// Échap ferme la fiche (règle 15 : navigation complète au clavier).
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && ficheOuverte) {
    fermerFiche();
    corps?.selectionner(null, { cadrer: false });
  }
});

// Liens directs depuis le carnet ou le tableau de bord : ?structure=12 ou ?calque=muscles.
auDemarrage.push(async (corps, structures) => {
  const params = new URLSearchParams(window.location.search);
  const calque = params.get('calque');
  if (calque) {
    const caseCalque = zone.querySelector(`input[data-calque="${calque}"]`);
    if (caseCalque && !caseCalque.checked) caseCalque.click();
  }
  const idStructure = Number(params.get('structure'));
  if (idStructure) {
    await afficherFiche(idStructure);
    const s = structures?.find((x) => x.idBase === idStructure);
    if (s) corps?.selectionner(s.id);
  }
});

// Parcours proposé (V1) : quand aucune fiche n'est ouverte, le panneau de droite affiche le
// parcours adapté au profil et au niveau du visiteur, s'il a déjà enregistré ses choix.
let contenuParDefaut = contenuAide;
async function chargerParcoursPropose() {
  const prefs = window.Prefs.lire();
  // L'API renvoie les parcours visibles, ceux du profil et de la durée du visiteur en premier.
  const reponse = await window.appelApi(`api/parcours.php?profil=${prefs.profil}${prefs.duree ? `&duree=${prefs.duree}` : ''}`);
  if (!reponse.ok || !reponse.data.length) return;
  const [propose, ...autres] = reponse.data;
  const vue = document.getElementById('modele-parcours-propose').content.cloneNode(true);
  vue.querySelector('[data-titre]').textContent = propose.titre;
  vue.querySelector('[data-minutes]').textContent = `${propose.minutes} min`;
  vue.querySelector('[data-etapes]').textContent = `${propose.nombre_etapes} étapes`;
  const liste = vue.querySelector('[data-liste]');
  for (const etape of propose.etapes) {
    const li = document.createElement('li');
    li.textContent = etape.nom;
    liste.append(li);
  }
  vue.querySelector('[data-autres]').textContent = autres.length
    ? `${autres.length} autre${autres.length > 1 ? 's' : ''} parcours disponible${autres.length > 1 ? 's' : ''}.`
    : '';
  const lienDemarrer = vue.querySelector('[data-demarrer]');
  if (lienDemarrer) lienDemarrer.href = `${lienDemarrer.getAttribute('href')}?id=${propose.id}`;
  const conteneur = document.createElement('div');
  conteneur.append(vue);
  contenuParDefaut = conteneur.innerHTML;
  if (!ficheOuverte) panneauFiche.innerHTML = contenuParDefaut;
}

// Lorsque la fiche est fermée, on réaffiche le parcours proposé (et non le seul message d'aide).
document.addEventListener('fiche', (e) => {
  if (!e.detail && contenuParDefaut !== contenuAide) panneauFiche.innerHTML = contenuParDefaut;
});

auDemarrage.push(chargerParcoursPropose);
// COMMIT-FIN J3-SE7
// COMMIT-DEBUT J5-SE9 · Mobile : la fiche en panneau du bas prend le focus ; le canevas 3D est décrit
const ecranEtroit = window.matchMedia('(max-width: 860px)');
document.addEventListener('fiche', (e) => {
  // Sur mobile, la fiche recouvre le bas de l'écran : on y place le focus pour que le lecteur d'écran la lise.
  if (e.detail && ecranEtroit.matches) panneauFiche?.querySelector('#fiche-titre')?.focus({ preventScroll: true });
});
auDemarrage.push(() => {
  // Le canevas WebGL n'a pas de texte : on lui donne un nom et on renvoie vers le glossaire, son équivalent clavier.
  const canevas = zone.querySelector('#corps canvas');
  if (!canevas) return;
  canevas.setAttribute('role', 'img');
  canevas.setAttribute('aria-label', 'Corps de référence en 3D. Utilisez le glossaire pour choisir une structure au clavier.');
});
// COMMIT-FIN J5-SE9