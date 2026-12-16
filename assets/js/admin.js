// assets/js/admin.js : comportements communs à toutes les pages de l'administration.
// Propriétaire : Manon · A1 à A6
// Chargé en module par admin/gabarit.php ; s'appuie sur window.appelApi et window.annoncer (prefs.js).

// COMMIT-DEBUT J1 · Menu de l'administration repliable sur mobile
// Sur petit écran, le menu est masqué derrière le bouton « Menu » : aria-expanded
// reflète l'état pour les lecteurs d'écran, Échap le referme et rend le focus au bouton.
const boutonMenu = document.querySelector('.admin__menu-bouton');
const menuAdmin = document.getElementById('menu-admin');

function basculerMenu(ouvrir) {
  boutonMenu.setAttribute('aria-expanded', String(ouvrir));
  menuAdmin.classList.toggle('est-ouvert', ouvrir);
}

if (boutonMenu && menuAdmin) {
  boutonMenu.addEventListener('click', () => {
    basculerMenu(boutonMenu.getAttribute('aria-expanded') !== 'true');
  });
  menuAdmin.addEventListener('keydown', (evenement) => {
    if (evenement.key === 'Escape' && menuAdmin.classList.contains('est-ouvert')) {
      basculerMenu(false);
      boutonMenu.focus();
    }
  });
}
// COMMIT-FIN J1

// COMMIT-DEBUT J2 · Déconnexion depuis l'administration
// Le bouton n'apparaît que pour une personne connectée (gabarit) ; la session est fermée par l'API.
for (const bouton of document.querySelectorAll('[data-deconnexion]')) {
  bouton.addEventListener('click', async () => {
    const reponse = await window.appelApi('api/connexion.php', { methode: 'DELETE' });
    if (reponse.ok) {
      window.location.href = `${document.querySelector('meta[name="base-url"]').content}public/index.php`;
    } else {
      window.annoncer(reponse.erreur);
    }
  });
}
// COMMIT-FIN J2

// COMMIT-DEBUT J3 · Structures : filtres du tableau, enregistrement et suppression d'une fiche
const BASE_ADMIN = document.querySelector('meta[name="base-url"]').content;

/** Filtre les lignes d'un tableau par texte (sans accents) et par calque ; annonce le nombre de lignes. */
function brancherFiltres(table) {
  const texte = document.querySelector('[data-filtre-texte]');
  const puces = document.querySelectorAll('[data-filtre-calque]');
  const vide = document.querySelector('[data-aucun-resultat]');
  const sansAccent = (t) => t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/œ/g, 'oe');
  let calque = '';
  const appliquer = () => {
    const cherche = sansAccent(texte?.value.trim() ?? '');
    let visibles = 0;
    for (const ligne of table.tBodies[0].rows) {
      const ok = (!calque || ligne.dataset.calque === calque) && sansAccent(ligne.dataset.texte).includes(cherche);
      ligne.hidden = !ok;
      visibles += ok ? 1 : 0;
    }
    if (vide) vide.hidden = visibles > 0;
    window.annoncer(`${visibles} ligne${visibles > 1 ? 's' : ''} affichée${visibles > 1 ? 's' : ''}`);
  };
  texte?.addEventListener('input', appliquer);
  for (const puce of puces) {
    puce.addEventListener('click', () => {
      calque = puce.dataset.filtreCalque;
      for (const autre of puces) autre.setAttribute('aria-pressed', String(autre === puce));
      appliquer();
    });
  }
}

const tableStructures = document.getElementById('table-structures');
if (tableStructures) brancherFiltres(tableStructures);

// Formulaire de fiche : POST (création) ou PUT ?id= (modification), erreurs champ par champ.
const formulaireStructure = document.querySelector('[data-formulaire-structure]');
formulaireStructure?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const id = formulaireStructure.dataset.formulaireStructure;
  const champs = formulaireStructure.elements;
  const donnees = {
    nom: champs.nom.value, id_svg: champs.id_svg.value, id_source: champs.id_source.value,
    categorie_id: Number(champs.categorie_id.value), description_courte: champs.description_courte.value,
    description_detaillee: champs.description_detaillee.value, role: champs.role.value, position: champs.position.value,
    notes: Object.fromEntries([...formulaireStructure.querySelectorAll('[data-note]')].map((t) => [t.dataset.note, t.value])),
  };
  const reponse = await window.appelApi(`api/admin/structure.php${id ? `?id=${id}` : ''}`, { methode: id ? 'PUT' : 'POST', donnees });
  window.afficherErreurs(formulaireStructure, reponse);
  if (reponse.ok) window.location.href = `${BASE_ADMIN}admin/structures.php?id=${reponse.data.id}&enregistre=1#formulaire-structure`;
});
if (new URLSearchParams(window.location.search).has('enregistre')) {
  window.annoncer('Fiche enregistrée.');
  document.getElementById('titre-formulaire-structure')?.focus();
}

// Suppression : confirmation, puis 409 expliqué si la structure sert dans un parcours visible (règle 12).
document.addEventListener('click', async (e) => {
  const bouton = e.target.closest('[data-supprimer-structure]');
  if (!bouton) return;
  if (!window.confirm(`Supprimer « ${bouton.dataset.nom} » ? Ses notes, favoris et étapes seront aussi supprimés.`)) return;
  const reponse = await window.appelApi(`api/admin/structure.php?id=${bouton.dataset.supprimerStructure}`, { methode: 'DELETE' });
  if (reponse.ok) window.location.href = `${BASE_ADMIN}admin/structures.php`;
  else window.alert(reponse.erreur);
});
// COMMIT-FIN J3

// COMMIT-DEBUT J3 · Glossaire : renommer une catégorie, changer son calque, en ajouter une
for (const formulaire of document.querySelectorAll('[data-categorie]')) {
  formulaire.addEventListener('submit', async (e) => {
    e.preventDefault();
    const nom = formulaire.elements.nom;
    const donnees = { nom: nom.value };
    if (!formulaire.elements.calque.disabled) donnees.calque = formulaire.elements.calque.value;
    const reponse = await window.appelApi(`api/admin/categorie.php?id=${formulaire.dataset.categorie}`, { methode: 'PUT', donnees });
    const erreur = formulaire.querySelector('[data-erreur="nom"]');
    erreur.textContent = reponse.ok ? '' : reponse.erreur;
    nom.toggleAttribute('aria-invalid', !reponse.ok);
    if (!reponse.ok) { nom.focus(); return; }
    // Un changement de calque déplace la catégorie de section : on recharge pour le montrer.
    if (donnees.calque && !formulaire.closest(`.calque-${donnees.calque}`)) window.location.reload();
    else window.annoncer(`Catégorie « ${reponse.data.nom} » enregistrée.`);
  });
}

const nouvelleCategorie = document.querySelector('[data-nouvelle-categorie]');
if (nouvelleCategorie) {
  const parent = nouvelleCategorie.elements.parent_id;
  const calque = nouvelleCategorie.elements.calque;
  // Le calque d'une sous-catégorie vient de sa parente : le choix est alors inutile.
  parent.addEventListener('change', () => { calque.disabled = parent.value !== ''; });
  nouvelleCategorie.addEventListener('submit', async (e) => {
    e.preventDefault();
    const donnees = { nom: nouvelleCategorie.elements.nom.value, parent_id: parent.value || null, calque: calque.value };
    const reponse = await window.appelApi('api/admin/categorie.php', { methode: 'POST', donnees });
    window.afficherErreurs(nouvelleCategorie, reponse);
    if (reponse.ok) window.location.reload();
  });
}
// COMMIT-FIN J3