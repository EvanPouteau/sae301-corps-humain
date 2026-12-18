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
  // Pas de « # » dans l'adresse : à la deuxième sauvegarde elle serait identique à l'actuelle et le navigateur
  // ne rechargerait pas la page, donc le tableau resterait périmé. Le focus sur le titre suffit à y ramener la vue.
  if (reponse.ok) window.location.href = `${BASE_ADMIN}admin/structures.php?id=${reponse.data.id}&enregistre=1`;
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

// COMMIT-DEBUT J4 · Parcours officiels : étapes (ajout, flèches, retrait), enregistrement, suppression
const formulaireParcours = document.querySelector('[data-formulaire-parcours-admin]');
if (formulaireParcours) {
  const liste = formulaireParcours.querySelector('[data-etapes-admin]');
  const modele = document.getElementById('modele-etape-admin');

  function renumeroter() {
    [...liste.children].forEach((li, i) => {
      li.querySelector('.parcours-admin__numero').textContent = String(i + 1);
      li.querySelector('[data-monter]').disabled = i === 0;
      li.querySelector('[data-descendre]').disabled = i === liste.children.length - 1;
    });
    formulaireParcours.querySelector('[data-nombre-etapes]').textContent = String(liste.children.length);
  }

  formulaireParcours.querySelector('[data-ajouter-etape-admin]').addEventListener('click', () => {
    const choix = formulaireParcours.querySelector('[data-choix-etape]');
    if (!choix.value) { choix.focus(); return; }
    const nom = choix.selectedOptions[0].textContent;
    const li = modele.content.firstElementChild.cloneNode(true);
    li.dataset.structure = choix.value;
    li.querySelector('.parcours-admin__nom').textContent = nom;
    const zone = li.querySelector('textarea');
    zone.id = `commentaire-nouveau-${Date.now()}`;
    const libelle = li.querySelector('label');
    libelle.htmlFor = zone.id;
    libelle.textContent = `Texte d'accompagnement : ${nom}`;
    for (const [attribut, verbe] of [['data-monter', 'Monter'], ['data-descendre', 'Descendre'], ['data-retirer', 'Retirer']]) {
      li.querySelector(`[${attribut}] .visuellement-cache`).textContent = `${verbe} ${nom}`;
    }
    liste.append(li);
    renumeroter();
    choix.value = '';
    window.annoncer(`${nom} ajouté, étape ${liste.children.length}`);
  });

  // Le focus suit l'étape déplacée, comme dans « Créer mon parcours » côté visiteur.
  liste.addEventListener('click', (e) => {
    const li = e.target.closest('li');
    if (!li) return;
    if (e.target.closest('[data-monter]') && li.previousElementSibling) {
      li.previousElementSibling.before(li);
      renumeroter();
      li.querySelector(li.previousElementSibling ? '[data-monter]' : '[data-descendre]').focus();
    } else if (e.target.closest('[data-descendre]') && li.nextElementSibling) {
      li.nextElementSibling.after(li);
      renumeroter();
      li.querySelector(li.nextElementSibling ? '[data-descendre]' : '[data-monter]').focus();
    } else if (e.target.closest('[data-retirer]')) {
      const voisin = li.nextElementSibling || li.previousElementSibling;
      li.remove();
      renumeroter();
      (voisin?.querySelector('textarea') || formulaireParcours.querySelector('[data-choix-etape]')).focus();
    }
  });
  renumeroter();

  formulaireParcours.addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = formulaireParcours.dataset.formulaireParcoursAdmin;
    const champs = formulaireParcours.elements;
    const donnees = {
      titre: champs.titre.value, profil_cible: champs.profil_cible.value, duree: champs.duree.value,
      etapes: [...liste.children].map((li) => ({ structure_id: Number(li.dataset.structure), commentaire: li.querySelector('textarea').value })),
    };
    const reponse = await window.appelApi(`api/admin/parcours.php${id ? `?id=${id}` : ''}`, { methode: id ? 'PUT' : 'POST', donnees });
    window.afficherErreurs(formulaireParcours, reponse);
    if (reponse.ok) window.location.href = `${BASE_ADMIN}admin/parcours.php?id=${reponse.data.id}&enregistre=1`;
  });
  if (new URLSearchParams(window.location.search).has('enregistre')) {
    window.annoncer('Parcours enregistré.');
    document.getElementById('titre-formulaire-parcours')?.focus();
  }
}

document.addEventListener('click', async (e) => {
  const bouton = e.target.closest('[data-supprimer-parcours]');
  if (!bouton) return;
  if (!window.confirm(`Supprimer le parcours « ${bouton.dataset.nom} » et ses étapes ?`)) return;
  const reponse = await window.appelApi(`api/admin/parcours.php?id=${bouton.dataset.supprimerParcours}`, { methode: 'DELETE' });
  if (reponse.ok) window.location.href = `${BASE_ADMIN}admin/parcours.php`;
  else window.alert(reponse.erreur);
});
// COMMIT-FIN J4

// COMMIT-DEBUT J4 · Modération : décision et pastille du menu (nombre d'éléments en attente)
const detailModeration = document.querySelector('[data-decision]');
detailModeration?.addEventListener('click', async (e) => {
  const bouton = e.target.closest('[data-decider]');
  if (!bouton) return;
  const decision = bouton.dataset.decider;
  if (decision === 'refuser' && !window.confirm('Refuser cette contribution ? Elle restera visible dans l’historique.')) return;
  const reponse = await window.appelApi('api/admin/moderation.php', {
    methode: 'PUT',
    donnees: { type: detailModeration.dataset.decision, id: Number(detailModeration.dataset.id), decision },
  });
  const erreur = detailModeration.querySelector('[data-erreur-decision]');
  erreur.hidden = reponse.ok;
  erreur.textContent = reponse.ok ? '' : reponse.erreur;
  if (!reponse.ok) { erreur.focus?.(); return; }
  // On revient à la file : l'élément décidé passe dans l'historique, le suivant s'ouvre.
  window.location.href = `${BASE_ADMIN}admin/moderation.php?decide=${decision}`;
});
const decide = new URLSearchParams(window.location.search).get('decide');
if (decide) window.annoncer(decide === 'valider' ? 'Contribution validée.' : 'Contribution refusée.');

// La pastille rouge du menu « Modération » : présente sur toutes les pages de l'administration.
(async () => {
  const lien = document.querySelector('[data-menu="moderation"]');
  if (!lien) return;
  const reponse = await window.appelApi('api/admin/moderation.php');
  if (!reponse.ok || reponse.data.total === 0) return;
  const pastille = document.createElement('span');
  pastille.className = 'admin__pastille';
  pastille.innerHTML = `${reponse.data.total}<span class="visuellement-cache"> en attente</span>`;
  lien.append(pastille);
})();
// COMMIT-FIN J4

// COMMIT-DEBUT J4 · Tableau de bord : changer de période sans recharger la page
const tableau = document.querySelector('[data-tableau]');
const pucesPeriode = document.querySelectorAll('[data-periode]');
// La barre de période est écrite après les indicateurs (commit suivant) : on la remonte au-dessus,
// dans le DOM et pas seulement à l'écran, pour que l'ordre de tabulation suive l'ordre visuel.
const outilsTableau = document.querySelector('.tableau__outils');
if (tableau && outilsTableau) tableau.before(outilsTableau);

/** Redessine une liste de barres [{nom, n, classe}] (même balisage que le rendu PHP). */
function dessinerBarres(liste, lignes) {
  const max = Math.max(1, ...lignes.map((l) => l.n));
  liste.replaceChildren(...lignes.map((l) => {
    const li = document.createElement('li');
    li.className = `barres__ligne ${l.ligne ?? ''}`;
    li.innerHTML = '<span class="barres__nom"></span><span class="barres__piste"><span class="barres__barre"></span></span><span class="barres__valeur"></span>';
    li.querySelector('.barres__nom').textContent = l.nom;
    const barre = li.querySelector('.barres__barre');
    if (l.barre) barre.classList.add(l.barre);
    barre.style.width = `${Math.round((l.n / max) * 100)}%`;
    li.querySelector('.barres__valeur').textContent = String(l.n);
    return li;
  }));
}

for (const puce of pucesPeriode) {
  puce.addEventListener('click', async () => {
    const jours = puce.dataset.periode;
    const reponse = await window.appelApi(`api/admin/stats.php?periode=${jours}`);
    if (!reponse.ok) { window.annoncer(reponse.erreur); return; }
    const d = reponse.data;
    for (const autre of pucesPeriode) autre.setAttribute('aria-pressed', String(autre === puce));
    const valeurs = Object.values(d.indicateurs);
    tableau.querySelectorAll('.indicateur__valeur').forEach((p, i) => { p.textContent = valeurs[i].toLocaleString('fr-FR'); });
    tableau.setAttribute('aria-label', `Statistiques des ${jours} derniers jours`);
    const libelles = { sportif: 'Sportif', etudiant: 'Étudiant', curieux: 'Curieux' };
    dessinerBarres(tableau.querySelector('[data-profils]'),
      Object.entries(d.profils).map(([profil, n]) => ({ nom: libelles[profil], n, barre: `barres__barre--${profil}` })));
    dessinerBarres(tableau.querySelector('[data-structures]'),
      d.structures.map((s) => ({ nom: s.nom, n: Number(s.n), ligne: `calque-${s.calque}` })));
    tableau.querySelector('[data-structures-vide]')?.toggleAttribute('hidden', d.structures.length > 0);
    dessinerBarres(document.querySelector('[data-parcours-suivis]'),
      d.parcours.map((p) => ({ nom: p.titre, n: Number(p.n), barre: `barres__barre--${p.profil_cible}` })));
    document.querySelector('[data-parcours-vide]').hidden = d.parcours.length > 0;
    document.querySelector('[data-export]').href = `${BASE_ADMIN}api/admin/stats.php?format=csv&periode=${jours}`;
    window.annoncer(`Statistiques : ${puce.textContent.trim()}`);
  });
}
// COMMIT-FIN J4