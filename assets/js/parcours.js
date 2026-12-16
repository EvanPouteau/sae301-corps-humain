// parcours.js : parcours guidé (étapes, corps 3D, progression) et écran de fin.
// Propriétaire : Dorian · V5 (parcours guidé) · écrans 05a et 05b, M4
// Réutilise le module 3D de Serena (corps3d.js, catalogue.js) sans le modifier.

// COMMIT-DEBUT J3-DO3 · Parcours guidé : précédent/suivant, progression, structure allumée, écran de fin
import { CALQUES, STRUCTURES } from './catalogue.js';
// corps3d.js (et Three.js) n'est chargé que sur la page du guidage : import dynamique dans demarrer().

const NOMS_CALQUES = { squelette: 'Squelette', muscles: 'Muscles', organes: 'Organes', systeme_nerveux: 'Système nerveux' };
const CALQUES_SITE = Object.fromEntries(Object.entries(CALQUES).filter(([, def]) => !def.horsCharte));
const BASE = document.querySelector('meta[name="base-url"]').content;
const guide = document.querySelector('[data-guide]');
let parcours = null;
let etapes = [];
let courante = 0;
let corps = null;

function webglDisponible() {
  try {
    const canvas = document.createElement('canvas');
    return Boolean(window.WebGLRenderingContext && (canvas.getContext('webgl2') || canvas.getContext('webgl')));
  } catch {
    return false;
  }
}

/** « Le saviez-vous ? » fait partie du commentaire en base : on l'isole pour l'encadré de la maquette. */
function decouper(commentaire) {
  const [texte, saviez] = (commentaire ?? '').split(/\s*Le saviez-vous\s*\?\s*/i);
  return { texte, saviez: saviez ?? '' };
}

/** Durée restante après l'étape courante (« environ 8 min restantes »). */
function minutesRestantes() {
  const parEtape = Number(guide.dataset.minutes) / etapes.length;
  return Math.max(1, Math.round(parEtape * (etapes.length - courante - 1)));
}

function construireListe() {
  const liste = guide.querySelector('[data-liste-etapes]');
  const parEtape = Math.max(1, Math.round(Number(guide.dataset.minutes) / etapes.length));
  etapes.forEach((etape, i) => {
    const li = document.createElement('li');
    li.innerHTML = '<button type="button" class="guide__etape"><span class="guide__numero" aria-hidden="true"></span><span><span class="guide__etape-nom"></span><span class="meta"></span></span></button>';
    li.querySelector('.guide__numero').textContent = String(i + 1);
    li.querySelector('.guide__etape-nom').textContent = etape.nom;
    li.querySelector('.meta').textContent = `${NOMS_CALQUES[etape.calque]} · ${parEtape} min`;
    li.querySelector('button').addEventListener('click', () => allerA(i));
    liste.append(li);
  });
}

/** Affiche l'étape i : liste, progression, détail, et la structure sélectionnée sur le corps. */
function allerA(i, prendreFocus = true) {
  courante = i;
  const etape = etapes[i];
  const total = etapes.length;
  guide.querySelectorAll('[data-liste-etapes] li').forEach((li, j) => {
    const bouton = li.querySelector('button');
    li.classList.toggle('est-faite', j < i);
    if (j === i) bouton.setAttribute('aria-current', 'step');
    else bouton.removeAttribute('aria-current');
    // L'état « faite » est dit en texte, pas seulement par la coche.
    bouton.setAttribute('aria-label', `${j < i ? 'Faite : ' : ''}Étape ${j + 1} : ${etapes[j].nom}`);
  });
  guide.querySelector('progress').value = i + 1;
  guide.querySelector('[data-progression]').textContent = `Étape ${i + 1} sur ${total} · environ ${minutesRestantes()} min restantes`;
  guide.querySelector('[data-numero]').textContent = `Étape ${i + 1} sur ${total}`;
  guide.querySelector('[data-nom]').textContent = etape.nom;
  const { texte, saviez } = decouper(etape.commentaire);
  guide.querySelector('[data-commentaire]').textContent = texte;
  guide.querySelector('[data-saviez]').hidden = !saviez;
  guide.querySelector('[data-saviez-texte]').textContent = saviez;
  const lienFiche = guide.querySelector('[data-fiche]');
  if (lienFiche) lienFiche.href = `${BASE}public/visite.php?structure=${etape.structure_id}`;
  majCarnet(false);
  guide.querySelector('[data-message-carnet]').hidden = true;
  guide.querySelector('[data-precedente]').disabled = i === 0;
  guide.querySelector('[data-suivante-libelle]').textContent = i === total - 1 ? 'Terminer le parcours' : 'Étape suivante';
  const sans3d = corps && !corps.structures().some((s) => s.id === etape.id_svg);
  guide.querySelector('[data-sans-3d]').hidden = !sans3d;
  if (corps && !sans3d) corps.selectionner(etape.id_svg);
  if (prendreFocus) guide.querySelector('[data-nom]').focus();
}

function majCarnet(dansLeCarnet) {
  const bouton = guide.querySelector('[data-carnet]');
  bouton.setAttribute('aria-pressed', String(dansLeCarnet));
  bouton.querySelector('[data-carnet-libelle]').textContent = dansLeCarnet ? 'Dans votre carnet' : 'Ajouter au carnet';
}

/** Ajoute une structure au carnet. Renvoie le statut HTTP (201, 409 déjà présent, 401 sans compte). */
async function ajouterAuCarnet(structureId) {
  const reponse = await window.appelApi('api/favori.php', { methode: 'POST', donnees: { structure_id: structureId } });
  return reponse.statut;
}

function messageCarnet(zone, statut) {
  zone.hidden = false;
  if (statut === 401) {
    const retour = encodeURIComponent(window.location.pathname + window.location.search);
    zone.innerHTML = `Connectez-vous pour ajouter cette structure à votre carnet. <a href="${BASE}public/connexion.php?retour=${retour}">Se connecter</a>`;
    return false;
  }
  zone.textContent = 'Ajouté à votre carnet.';
  window.annoncer(zone.textContent);
  return true;
}

// ---------- Écran de fin ----------
async function terminer() {
  const vue = document.getElementById('modele-fin').content.cloneNode(true);
  const pluriel = etapes.length > 1 ? 's' : '';
  vue.querySelector('[data-bravo]').textContent = `Bravo, vous avez exploré ${etapes.length} structure${pluriel}.`;
  for (const etape of etapes) {
    const li = document.createElement('li');
    li.className = `fin__structure calque-${etape.calque}`;
    li.innerHTML = '<span class="pastille" aria-hidden="true"></span><span class="fin__nom"></span><button type="button" class="bouton bouton--icone" aria-pressed="false"><svg class="icone" aria-hidden="true"><use></use></svg><span class="visuellement-cache"></span></button>';
    li.querySelector('.fin__nom').textContent = etape.nom;
    li.querySelector('use').setAttribute('href', `${BASE}assets/svg/icones.svg#carnet`);
    li.querySelector('.visuellement-cache').textContent = `Ajouter ${etape.nom} au carnet`;
    li.querySelector('button').addEventListener('click', async (e) => {
      const statut = await ajouterAuCarnet(etape.structure_id);
      if (messageCarnet(document.querySelector('[data-message-fin]'), statut)) {
        e.currentTarget.setAttribute('aria-pressed', 'true');
        li.querySelector('use').setAttribute('href', `${BASE}assets/svg/icones.svg#carnet-plein`);
      }
    });
    vue.querySelector('[data-structures]').append(li);
  }
  vue.querySelector('[data-tout-ajouter]').addEventListener('click', async () => {
    const statuts = await Promise.all(etapes.map((e) => ajouterAuCarnet(e.structure_id)));
    const zone = document.querySelector('[data-message-fin]');
    if (messageCarnet(zone, statuts.includes(401) ? 401 : 201)) {
      for (const use of document.querySelectorAll('.fin__structure use')) use.setAttribute('href', `${BASE}assets/svg/icones.svg#carnet-plein`);
      zone.textContent = 'Toutes les structures sont dans votre carnet.';
    }
  });
  vue.querySelector('[data-refaire]').addEventListener('click', () => window.location.reload());
  corps?.detruire();
  corps = null;
  guide.replaceWith(vue);
  document.getElementById('titre-fin').focus();

  // « Et maintenant ? » : deux autres parcours, ceux du même profil d'abord (tri de l'API).
  const reponse = await window.appelApi(`api/parcours.php?profil=${parcours.profil_cible}`);
  const autres = (reponse.data ?? []).filter((p) => p.id !== parcours.id).slice(0, 2);
  const liste = document.querySelector('[data-autres]');
  for (const autre of autres) {
    const li = document.createElement('li');
    li.className = 'carte carte--lien';
    li.innerHTML = '<p><span class="etiquette-profil"></span></p><h3><a></a></h3><p class="meta"></p>';
    li.querySelector('.etiquette-profil').textContent = `Profil ${autre.profil_cible === 'etudiant' ? 'étudiant' : autre.profil_cible}`;
    li.querySelector('a').textContent = autre.titre;
    li.querySelector('a').href = `${BASE}public/parcours.php?id=${autre.id}`;
    li.querySelector('.meta').textContent = `${autre.minutes} min · ${autre.nombre_etapes} étapes`;
    liste.append(li);
  }
}

// ---------- Démarrage ----------
function brancherCalques() {
  const cases = guide.querySelectorAll('input[data-calque]');
  const maj = (visibles) => { for (const c of cases) c.checked = visibles.includes(c.dataset.calque); };
  maj(corps.calquesVisibles());
  for (const c of cases) c.addEventListener('change', () => corps.afficherCalque(c.dataset.calque, c.checked));
  corps.addEventListener('calques', (e) => maj(e.detail));
}

async function demarrer() {
  if (!guide) return;
  const reponse = await window.appelApi(`api/parcours.php?id=${guide.dataset.guide}`);
  if (!reponse.ok) {
    guide.querySelector('[data-progression]').textContent = reponse.erreur;
    return;
  }
  parcours = reponse.data;
  etapes = parcours.etapes;
  construireListe();

  if (webglDisponible()) {
    const { Corps3D } = await import('./corps3d.js');
    const prefs = window.Prefs.lire();
    // Les calques du parcours sont affichés d'office ; toutes ses structures sont allumées.
    const calques = [...new Set(etapes.map((e) => e.calque))];
    corps = new Corps3D(guide.querySelector('#corps'), {
      structures: STRUCTURES.filter((s) => CALQUES_SITE[s.calque]),
      calques: CALQUES_SITE,
      modele: prefs.corps === 'femme' ? 'femme' : 'homme',
      cheminModeles: `${BASE}assets/3d/modeles/`,
      calquesVisibles: calques,
    });
    brancherCalques();
    corps.allumer(etapes.map((e) => e.id_svg));
  } else {
    guide.querySelector('#corps').innerHTML = '<p class="alerte alerte--erreur visite__message" role="alert">Votre navigateur ne peut pas afficher le corps en 3D. Le parcours reste lisible étape par étape.</p>';
  }

  guide.querySelector('[data-precedente]').addEventListener('click', () => allerA(courante - 1));
  guide.querySelector('[data-suivante]').addEventListener('click', () => (courante === etapes.length - 1 ? terminer() : allerA(courante + 1)));
  guide.querySelector('[data-carnet]').addEventListener('click', async () => {
    const statut = await ajouterAuCarnet(etapes[courante].structure_id);
    if (messageCarnet(guide.querySelector('[data-message-carnet]'), statut)) majCarnet(true);
  });
  allerA(0, false);
}

document.addEventListener('DOMContentLoaded', demarrer);
// COMMIT-FIN J3-DO3