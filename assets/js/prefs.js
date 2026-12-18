// prefs.js : préférences du visiteur (profil, niveau, durée, thème, corps, calques) et appels à l'API.
// Propriétaire : Julian · V1 et V6 (sans compte : gardées dans le navigateur ; avec compte : dans la base).
// Script classique (pas un module) chargé dans <head> : le thème est appliqué avant l'affichage.
// Les autres scripts utilisent window.Prefs et window.appelApi ; ils ne réécrivent pas cette logique.

// COMMIT-DEBUT J1-JU2 · Préférences dans le navigateur, thème clair/sombre, appel à l'API
(function () {
  const CLE = 'insideout-prefs';
  // Règle 1 : sans réponse au questionnaire, curieux, découverte et thème du système.
  const DEFAUTS = { profil: 'curieux', niveau: 'decouverte', duree: null, theme: null, corps: 'homme', calques: ['squelette'] };

  function lire() {
    try {
      return { ...DEFAUTS, ...JSON.parse(localStorage.getItem(CLE) || '{}') };
    } catch {
      return { ...DEFAUTS }; // navigation privée ou stockage bloqué : on garde les valeurs par défaut
    }
  }

  /** Enregistre une partie des préférences et prévient la page (événement « prefs »). */
  function ecrire(partiel) {
    const prefs = { ...lire(), ...partiel };
    try {
      localStorage.setItem(CLE, JSON.stringify(prefs));
    } catch {
      // stockage indisponible : les choix valent pour la page en cours seulement
    }
    appliquerTheme(prefs.theme);
    document.dispatchEvent(new CustomEvent('prefs', { detail: prefs }));
    return prefs;
  }

  /** null = thème du système (data-theme retiré) ; sinon 'clair' ou 'sombre'. */
  function appliquerTheme(theme) {
    if (theme === 'clair' || theme === 'sombre') document.documentElement.dataset.theme = theme;
    else delete document.documentElement.dataset.theme;
  }

  /** Thème réellement affiché, y compris quand il suit le système. */
  function themeAffiche() {
    const choisi = document.documentElement.dataset.theme;
    if (choisi) return choisi;
    return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'sombre' : 'clair';
  }

  /**
   * Appel à l'API en JSON. Ajoute le jeton CSRF aux requêtes qui modifient des données.
   * Renvoie toujours { ok, data, erreur, champs, statut } : pas d'exception à attraper partout.
   */
  async function appelApi(chemin, { methode = 'GET', donnees = null } = {}) {
    const base = document.querySelector('meta[name="base-url"]').content;
    const options = { method: methode, headers: { Accept: 'application/json' }, credentials: 'same-origin' };
    if (methode !== 'GET') {
      options.headers['X-CSRF-Token'] = document.querySelector('meta[name="csrf"]').content;
    }
    if (donnees !== null) {
      options.headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(donnees);
    }
    try {
      const reponse = await fetch(base + chemin.replace(/^\//, ''), options);
      const json = await reponse.json();
      return { ...json, statut: reponse.status };
    } catch {
      return { ok: false, erreur: 'Le serveur ne répond pas. Vérifiez votre connexion.', statut: 0 };
    }
  }

  /** Message court annoncé aux lecteurs d'écran et affiché quelques secondes. */
  function annoncer(message) {
    const zone = document.getElementById('annonce');
    if (!zone) return;
    zone.textContent = message;
    clearTimeout(annoncer.minuteur);
    annoncer.minuteur = setTimeout(() => { zone.textContent = ''; }, 5000);
  }

  appliquerTheme(lire().theme);
  window.Prefs = { lire, ecrire, appliquerTheme, themeAffiche };
  window.appelApi = appelApi;
  window.annoncer = annoncer;

  // Bouton de thème de l'en-tête : bascule clair ↔ sombre et retient le choix.
  document.addEventListener('DOMContentLoaded', () => {
    for (const bouton of document.querySelectorAll('[data-bascule-theme]')) {
      const maj = () => {
        const sombre = themeAffiche() === 'sombre';
        bouton.setAttribute('aria-pressed', String(sombre));
        bouton.querySelector('.visuellement-cache').textContent = sombre ? 'Thème clair' : 'Thème sombre';
      };
      maj();
      bouton.addEventListener('click', () => {
        ecrire({ theme: themeAffiche() === 'sombre' ? 'clair' : 'sombre' });
        maj();
      });
    }
  });
})();
// COMMIT-FIN J1-JU2

// COMMIT-DEBUT J2-JU4 · Formulaires de connexion et d'inscription, erreurs champ par champ
(function () {
  /**
   * Affiche les erreurs d'une réponse de l'API dans un formulaire : message général en haut,
   * message sous chaque champ fautif (aria-invalid), focus sur le premier champ en erreur.
   * Partagée sur window : les autres formulaires du site l'utilisent aussi.
   */
  function afficherErreurs(formulaire, reponse) {
    const general = formulaire.querySelector('[data-erreur-formulaire]');
    for (const champ of formulaire.querySelectorAll('.champ--erreur')) champ.classList.remove('champ--erreur');
    for (const saisie of formulaire.querySelectorAll('[aria-invalid]')) saisie.removeAttribute('aria-invalid');
    for (const zone of formulaire.querySelectorAll('.champ__erreur')) zone.textContent = '';
    if (general) {
      general.hidden = reponse.ok;
      general.textContent = reponse.ok ? '' : reponse.erreur;
    }
    let premier = null;
    for (const [nom, message] of Object.entries(reponse.champs || {})) {
      const zone = formulaire.querySelector('#erreur-' + nom);
      if (zone) zone.textContent = message;
      // Un champ simple est marqué invalide ; sinon (liste d'étapes, groupe de choix) on vise le message.
      const saisie = formulaire.elements[nom];
      if (saisie instanceof HTMLElement) {
        saisie.setAttribute('aria-invalid', 'true');
        saisie.closest('.champ')?.classList.add('champ--erreur');
        premier = premier || saisie;
      } else {
        premier = premier || zone;
      }
    }
    (premier || general)?.focus?.();
  }
  window.afficherErreurs = afficherErreurs;

  document.addEventListener('DOMContentLoaded', () => {
    const formulaire = document.querySelector('[data-formulaire-compte]');
    if (!formulaire) return;
    const general = formulaire.querySelector('[data-erreur-formulaire]');
    if (general) general.tabIndex = -1;

    formulaire.addEventListener('submit', async (evenement) => {
      evenement.preventDefault();
      const bouton = formulaire.querySelector('[type="submit"]');
      bouton.disabled = true;
      const inscription = formulaire.dataset.formulaireCompte === 'inscription';
      // À l'inscription, les choix du questionnaire deviennent ceux du compte.
      const donnees = {
        email: formulaire.elements.email.value,
        mot_de_passe: formulaire.elements.mot_de_passe.value,
        ...(inscription ? { preferences: window.Prefs.lire() } : {}),
      };
      const reponse = await window.appelApi(inscription ? 'api/inscription.php' : 'api/connexion.php', { methode: 'POST', donnees });
      bouton.disabled = false;
      if (!reponse.ok) {
        afficherErreurs(formulaire, reponse);
        return;
      }
      // Le compte garde ses préférences : elles remplacent celles du navigateur (le corps et les calques restent).
      window.Prefs.ecrire(reponse.data.preferences);
      window.location.href = formulaire.dataset.retour;
    });
  });
})();
// COMMIT-FIN J2-JU4
// COMMIT-DEBUT J3-JU5 · Préférences enregistrées dans la session et dans le compte
// À chaque changement, les préférences partent à l'API : en session pour tous,
// et dans la base si le visiteur est connecté (rendu V6). On retient la dernière version
// bien reçue par le serveur : si un envoi a été coupé (changement de page), la page
// suivante le refait.
(function () {
  const CLE_ENVOI = 'insideout-prefs-envoyees';
  const aEnvoyer = (prefs) => ({ profil: prefs.profil, niveau: prefs.niveau, duree: prefs.duree, theme: prefs.theme, corps: prefs.corps });
  const dejaEnvoye = () => { try { return sessionStorage.getItem(CLE_ENVOI); } catch { return null; } };

  async function envoyer(prefs) {
    const donnees = aEnvoyer(prefs);
    if (dejaEnvoye() === JSON.stringify(donnees)) return; // rien de neuf pour le serveur (ex. calques)
    const reponse = await window.appelApi('api/compte.php', { methode: 'PUT', donnees });
    if (reponse.ok) {
      try { sessionStorage.setItem(CLE_ENVOI, JSON.stringify(donnees)); } catch { /* stockage bloqué */ }
    }
  }

  document.addEventListener('prefs', (e) => envoyer(e.detail));
  document.addEventListener('DOMContentLoaded', () => {
    envoyer(window.Prefs.lire());
  });
})();
// COMMIT-FIN J3-JU5
// COMMIT-DEBUT J3-JU6 · Mon carnet : retirer un favori, se déconnecter
(function () {
  const base = () => document.querySelector('meta[name="base-url"]').content;

  document.addEventListener('click', async (e) => {
    const retirer = e.target.closest('[data-retirer-favori]');
    if (retirer) {
      const carte = retirer.closest('[data-favori]');
      const nom = carte.querySelector('h3').textContent;
      const reponse = await window.appelApi('api/favori.php', { methode: 'DELETE', donnees: { structure_id: Number(retirer.dataset.retirerFavori) } });
      if (!reponse.ok) { window.annoncer(reponse.erreur); return; }
      // Le focus passe à la carte suivante (ou au titre) pour ne pas se perdre au clavier.
      const suivante = carte.nextElementSibling || carte.previousElementSibling;
      carte.remove();
      const compteur = document.querySelector('[data-nombre-favoris]');
      if (compteur) compteur.textContent = String(Number(compteur.textContent) - 1);
      (suivante?.querySelector('button, a') || document.getElementById('titre-favoris'))?.focus?.();
      window.annoncer(`${nom} a été retiré de votre carnet.`);
      return;
    }
    if (e.target.closest('[data-deconnexion-site]')) {
      const reponse = await window.appelApi('api/connexion.php', { methode: 'DELETE' });
      if (reponse.ok) window.location.href = `${base()}public/index.php`;
      else window.annoncer(reponse.erreur);
    }
  });
})();
// COMMIT-FIN J3-JU6
// COMMIT-DEBUT J4-JU7 · Mon compte : préférences modifiables, suppression du compte après confirmation
document.addEventListener('DOMContentLoaded', () => {
  const formulaire = document.querySelector('[data-preferences-compte]');
  if (!formulaire) return;
  // Le thème n'est connu que du navigateur tant qu'on ne l'a pas choisi : on le relit ici.
  formulaire.elements.theme.value = window.Prefs.lire().theme ?? '';
  formulaire.addEventListener('submit', (e) => {
    e.preventDefault();
    const champs = formulaire.elements;
    // Prefs.ecrire applique le thème et envoie les préférences au compte (synchronisation J3-JU5).
    window.Prefs.ecrire({
      profil: champs.profil.value,
      niveau: champs.niveau.value,
      duree: champs.duree.value || null,
      theme: champs.theme.value || null,
    });
    window.annoncer('Préférences enregistrées.');
  });

  document.querySelector('[data-supprimer-compte]').addEventListener('click', async () => {
    if (!window.confirm('Supprimer définitivement votre compte ? Cette action ne peut pas être annulée.')) return;
    const reponse = await window.appelApi('api/compte.php', { methode: 'DELETE' });
    if (!reponse.ok) { window.annoncer(reponse.erreur); return; }
    try { sessionStorage.removeItem('insideout-prefs-envoyees'); } catch { /* rien à effacer */ }
    window.location.href = `${document.querySelector('meta[name="base-url"]').content}public/index.php`;
  });
});
// COMMIT-FIN J4-JU7