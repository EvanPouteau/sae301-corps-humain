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
    calquesVisibles: calquesVisibles.length ? calquesVisibles : ['muscles'],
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