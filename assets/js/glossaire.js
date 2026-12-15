// glossaire.js : arbre du glossaire de la visite (calques → catégories → structures).
// Propriétaire : Serena · V3 (glossaire), règle 2 (cases à cocher), accessibilité (alternative clavier au corps 3D)
// Motif ARIA « tree » : un seul élément dans l'ordre de tabulation (tabindex mobile), flèches pour
// se déplacer, Espace pour cocher, Entrée pour ouvrir la fiche. Le glossaire prévient la page par
// deux événements sur son conteneur : « activation » (structure choisie) et « coche » (structures cochées).

// COMMIT-DEBUT J2-SE3 · Glossaire : arbre ARIA, recherche sans accents, cases à cocher
const NOMS_CALQUES = { squelette: 'Squelette', muscles: 'Muscles', organes: 'Organes', systeme_nerveux: 'Système nerveux' };

let arbreEnCours = null;
/** L'arbre de l'API, chargé une seule fois par page (la visite et la fiche en ont besoin). */
export function chargerArbre() {
  arbreEnCours ??= window.appelApi('api/glossaire.php').then((r) => (r.ok ? r.data : []));
  return arbreEnCours;
}

/** Texte comparable : minuscules, sans accents ni ligatures (« Cœur » et « coeur » se trouvent). */
export function normaliser(texte) {
  return texte.toLowerCase().replace(/œ/g, 'oe').replace(/æ/g, 'ae').normalize('NFD').replace(/[̀-ͯ]/g, '');
}

/**
 * Construit le glossaire dans `conteneur` à partir de l'arbre de l'API.
 * Renvoie quelques commandes pour la page : marquerActif, definirCoches, coches, structures.
 */
export function creerGlossaire(conteneur, arbre) {
  const parId = new Map(); // id de la structure en base → { li, structure }
  const arbreDom = document.createElement('ul');
  arbreDom.className = 'glossaire';
  arbreDom.setAttribute('role', 'tree');
  arbreDom.setAttribute('aria-label', 'Glossaire des structures');

  // ---------- Construction ----------
  function ligne(li, libelle, { compte = null, calque = null, case: avecCase = true } = {}) {
    const div = document.createElement('div');
    div.className = 'glossaire__ligne';
    if (li.hasAttribute('aria-expanded')) div.insertAdjacentHTML('beforeend', '<span class="glossaire__fleche" aria-hidden="true"></span>');
    if (avecCase) div.insertAdjacentHTML('beforeend', '<span class="glossaire__case" aria-hidden="true"></span>');
    if (calque) div.insertAdjacentHTML('beforeend', `<span class="pastille pastille--petite calque-${calque}" aria-hidden="true"></span>`);
    const nom = document.createElement('span');
    nom.className = 'glossaire__nom';
    nom.textContent = libelle;
    div.append(nom);
    if (compte !== null) div.insertAdjacentHTML('beforeend', `<span class="glossaire__compte" aria-hidden="true">${compte}</span>`);
    li.append(div);
  }

  function noeudCategorie(categorie, calque, niveau) {
    const li = document.createElement('li');
    li.setAttribute('role', 'treeitem');
    li.setAttribute('aria-expanded', 'false');
    li.setAttribute('aria-checked', 'false');
    li.setAttribute('aria-level', String(niveau));
    li.dataset.categorie = categorie.id ?? calque;
    const groupe = document.createElement('ul');
    groupe.setAttribute('role', 'group');
    for (const enfant of categorie.enfants) groupe.append(noeudCategorie(enfant, calque, niveau + 1));
    for (const s of categorie.structures) groupe.append(noeudStructure(s, calque, niveau + 1));
    const total = groupe.querySelectorAll('[data-structure]').length;
    ligne(li, categorie.nom, { compte: total, calque: niveau === 1 ? calque : null });
    li.append(groupe);
    return li;
  }

  function noeudStructure(structure, calque, niveau) {
    const li = document.createElement('li');
    li.setAttribute('role', 'treeitem');
    li.setAttribute('aria-checked', 'false');
    li.setAttribute('aria-selected', 'false');
    li.setAttribute('aria-level', String(niveau));
    li.dataset.structure = structure.id;
    li.dataset.recherche = normaliser(structure.nom);
    ligne(li, structure.nom);
    parId.set(structure.id, { li, structure: { ...structure, calque } });
    return li;
  }

  // Premier niveau : les 4 calques de la charte, chacun avec ses catégories (maquette écran 02).
  for (const calque of Object.keys(NOMS_CALQUES)) {
    const racines = arbre.filter((c) => c.calque === calque);
    if (!racines.length) continue;
    arbreDom.append(noeudCategorie({ id: null, nom: NOMS_CALQUES[calque], enfants: racines, structures: [] }, calque, 1));
  }
  conteneur.append(arbreDom);

  // ---------- Navigation au clavier (tabindex mobile) ----------
  const visibles = () => [...arbreDom.querySelectorAll('[role="treeitem"]')].filter((li) => li.offsetParent !== null && !li.hidden);
  function focaliser(li, prendreFocus = true) {
    for (const autre of arbreDom.querySelectorAll('[tabindex="0"]')) autre.tabIndex = -1;
    li.tabIndex = 0;
    if (prendreFocus) li.focus();
  }
  const parent = (li) => li.parentElement.closest('[role="treeitem"]');
  const ouvrir = (li, ouvert) => { if (li.hasAttribute('aria-expanded')) li.setAttribute('aria-expanded', String(ouvert)); };

  arbreDom.addEventListener('keydown', (e) => {
    const li = e.target.closest('[role="treeitem"]');
    if (!li) return;
    const liste = visibles();
    const i = liste.indexOf(li);
    const actions = {
      ArrowDown: () => liste[i + 1] && focaliser(liste[i + 1]),
      ArrowUp: () => liste[i - 1] && focaliser(liste[i - 1]),
      Home: () => focaliser(liste[0]),
      End: () => focaliser(liste[liste.length - 1]),
      ArrowRight: () => {
        if (li.getAttribute('aria-expanded') === 'false') ouvrir(li, true);
        else if (li.getAttribute('aria-expanded') === 'true') focaliser(li.querySelector('[role="treeitem"]'));
      },
      ArrowLeft: () => {
        if (li.getAttribute('aria-expanded') === 'true') ouvrir(li, false);
        else if (parent(li)) focaliser(parent(li));
      },
      ' ': () => cocher(li, li.getAttribute('aria-checked') !== 'true'),
      Enter: () => activer(li),
    };
    if (actions[e.key]) {
      e.preventDefault();
      e.stopPropagation();
      actions[e.key]();
    }
  });

  arbreDom.addEventListener('click', (e) => {
    const li = e.target.closest('[role="treeitem"]');
    if (!li) return;
    e.stopPropagation();
    focaliser(li);
    if (e.target.closest('.glossaire__case')) cocher(li, li.getAttribute('aria-checked') !== 'true');
    else activer(li);
  });

  /** Entrée ou clic : une catégorie s'ouvre ou se ferme, une structure est choisie. */
  function activer(li) {
    if (li.hasAttribute('aria-expanded')) {
      ouvrir(li, li.getAttribute('aria-expanded') === 'false');
      return;
    }
    const { structure } = parId.get(Number(li.dataset.structure));
    marquerActif(structure.id);
    conteneur.dispatchEvent(new CustomEvent('activation', { detail: structure }));
  }

  // ---------- Cases à cocher (règle 2) ----------
  // Cocher une catégorie coche tous ses éléments ; l'état d'une catégorie se déduit de ses
  // structures : toutes cochées (true), aucune (false) ou une partie (« mixed », état partiel).
  function cocher(li, coche, prevenir = true) {
    const cibles = li.hasAttribute('aria-expanded') ? li.querySelectorAll('[data-structure]') : [li];
    for (const s of cibles) s.setAttribute('aria-checked', String(coche));
    recalculer();
    if (prevenir) {
      conteneur.dispatchEvent(new CustomEvent('coche', { detail: coches() }));
      window.annoncer?.(`${li.querySelector('.glossaire__nom').textContent} : ${coche ? 'coché' : 'décoché'}`);
    }
  }

  function recalculer() {
    // Des catégories les plus profondes vers les calques, pour que chaque état parte de ses enfants.
    const categories = [...arbreDom.querySelectorAll('[aria-expanded]')].reverse();
    for (const cat of categories) {
      const etats = [...cat.querySelectorAll('[data-structure]')].map((s) => s.getAttribute('aria-checked'));
      const tous = etats.length && etats.every((x) => x === 'true');
      const aucun = etats.every((x) => x === 'false');
      cat.setAttribute('aria-checked', tous ? 'true' : aucun ? 'false' : 'mixed');
    }
  }

  function coches() {
    return [...arbreDom.querySelectorAll('[data-structure][aria-checked="true"]')].map((li) => parId.get(Number(li.dataset.structure)).structure);
  }

  function definirCoches(ids) {
    for (const [id, { li }] of parId) li.setAttribute('aria-checked', String(ids.includes(id)));
    recalculer();
  }

  /** Met en avant la structure choisie (aria-selected) et ouvre ses catégories, sans voler le focus. */
  function marquerActif(id) {
    for (const li of arbreDom.querySelectorAll('[aria-selected="true"]')) li.setAttribute('aria-selected', 'false');
    const entree = parId.get(id);
    if (!entree) return;
    entree.li.setAttribute('aria-selected', 'true');
    for (let p = parent(entree.li); p; p = parent(p)) ouvrir(p, true);
    focaliser(entree.li, false);
    entree.li.scrollIntoView({ block: 'nearest' });
  }

  // ---------- Recherche sans accents ----------
  const recherche = conteneur.querySelector('[data-recherche-glossaire]');
  function filtrer(texte) {
    const cherche = normaliser(texte.trim());
    const trouves = [];
    for (const { li, structure } of parId.values()) {
      const ok = !cherche || li.dataset.recherche.includes(cherche);
      li.hidden = !ok;
      if (ok && cherche) trouves.push(structure);
    }
    // Une catégorie reste visible si elle contient au moins un résultat ; on l'ouvre pour le montrer.
    for (const cat of [...arbreDom.querySelectorAll('[aria-expanded]')].reverse()) {
      const contient = [...cat.querySelectorAll('[data-structure]')].some((s) => !s.hidden);
      cat.hidden = !contient;
      if (cherche) ouvrir(cat, contient);
    }
    if (cherche) window.annoncer?.(trouves.length ? `${trouves.length} résultat${trouves.length > 1 ? 's' : ''}` : 'Aucune structure trouvée');
    return trouves;
  }
  if (recherche) {
    recherche.addEventListener('input', () => filtrer(recherche.value));
    // Entrée : localise le premier résultat sur le corps (« Entrée pour localiser sur le corps »).
    recherche.addEventListener('keydown', (e) => {
      if (e.key !== 'Enter') return;
      e.preventDefault();
      const [premier] = filtrer(recherche.value);
      if (premier) activer(parId.get(premier.id).li);
    });
  }

  focaliser(arbreDom.querySelector('[role="treeitem"]'), false);
  return {
    marquerActif,
    definirCoches,
    coches,
    filtrer,
    structures: () => [...parId.values()].map((v) => v.structure),
  };
}
// COMMIT-FIN J2-SE3
