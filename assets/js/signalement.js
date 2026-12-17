// signalement.js : fenêtre « Signaler une erreur » sur une fiche.
// Propriétaire : Dorian · V9 (signaler une erreur) · écran 08 · règle 7
// Expose ouvrirSignalement(idStructure) : la fiche de la visite et le parcours guidé l'appellent.
// La fenêtre n'utilise que les composants de base.css (modale, puces, champs, alertes, boutons).

// COMMIT-DEBUT J3-DO4 · Fenêtre de signalement : partie concernée, compteur de 500 caractères, source
const PARTIES = [
  ['description', 'Description'],
  ['role', 'Rôle'],
  ['position', 'Position'],
  ['note', 'Note du profil'],
];
const MAX = 500;
const PROFILS = { sportif: 'sportif', etudiant: 'étudiant', curieux: 'curieux' };
let fenetre = null;

function icone(nom) {
  const base = document.querySelector('meta[name="base-url"]').content;
  return `<svg class="icone" aria-hidden="true" focusable="false"><use href="${base}assets/svg/icones.svg#${nom}"></use></svg>`;
}

/** Construit la fenêtre une seule fois ; les textes variables sont posés avec textContent. */
function creerFenetre() {
  const dialog = document.createElement('dialog');
  dialog.className = 'modale';
  dialog.setAttribute('aria-labelledby', 'titre-signalement');
  dialog.innerHTML = `
    <form method="dialog" novalidate>
      <p class="surtitre">Signaler une erreur</p>
      <h2 id="titre-signalement"></h2>
      <button type="button" class="bouton bouton--icone modale__fermer" data-annuler>${icone('croix')}<span class="visuellement-cache">Fermer</span></button>
      <p class="alerte alerte--erreur" data-erreur-formulaire role="alert" hidden tabindex="-1"></p>
      <fieldset class="champ">
        <legend>Partie concernée</legend>
        <div class="puces">
          ${PARTIES.map(([valeur, libelle], i) => `<label class="puce"><input type="radio" name="partie" value="${valeur}"${i === 0 ? ' checked' : ''}>${icone('coche')}${libelle}</label>`).join('')}
        </div>
      </fieldset>
      <div class="champ">
        <p class="champ__libelle">Texte actuel</p>
        <p class="alerte" data-texte-actuel></p>
      </div>
      <div class="champ">
        <label for="correction">Correction proposée <span class="obligatoire" aria-hidden="true">*</span></label>
        <textarea id="correction" name="correction" required maxlength="${MAX}" aria-describedby="compteur-correction erreur-correction"></textarea>
        <p class="champ__aide" id="compteur-correction" aria-live="polite">0 / ${MAX} caractères</p>
        <p class="champ__erreur" id="erreur-correction"></p>
      </div>
      <div class="champ">
        <label for="source">Source (facultatif)</label>
        <input id="source" name="source" type="text" maxlength="255" placeholder="https://…" aria-describedby="aide-source erreur-source">
        <p class="champ__aide" id="aide-source">Manuel, article, site institutionnel.</p>
        <p class="champ__erreur" id="erreur-source"></p>
      </div>
      <div class="alerte">${icone('info')}<p><strong>Comment c'est traité ?</strong> L'équipe relit votre signalement. Vous suivez son statut dans Mon carnet.</p></div>
      <div class="ligne" style="justify-content: flex-end; margin-top: 24px">
        <button type="button" class="bouton bouton--secondaire" data-annuler>Annuler</button>
        <button type="submit" class="bouton" data-envoyer>${icone('drapeau')}Envoyer le signalement</button>
      </div>
    </form>`;
  document.body.append(dialog);

  const formulaire = dialog.querySelector('form');
  const correction = formulaire.elements.correction;
  const compteur = dialog.querySelector('#compteur-correction');
  correction.addEventListener('input', () => { compteur.textContent = `${correction.value.length} / ${MAX} caractères`; });
  for (const bouton of dialog.querySelectorAll('[data-annuler]')) bouton.addEventListener('click', () => dialog.close());
  for (const choix of formulaire.elements.partie) choix.addEventListener('change', () => majTexteActuel(dialog));
  formulaire.addEventListener('submit', (e) => { e.preventDefault(); envoyer(dialog); });
  return dialog;
}

/** Affiche le texte actuel de la partie choisie (lu dans la fiche, selon le niveau et le profil). */
function majTexteActuel(dialog) {
  const { fiche } = dialog.dataset.fiche ? { fiche: JSON.parse(dialog.dataset.fiche) } : { fiche: null };
  const partie = dialog.querySelector('input[name="partie"]:checked').value;
  const textes = {
    description: fiche?.description,
    role: fiche?.role,
    position: fiche?.position,
    note: fiche?.note?.texte,
  };
  dialog.querySelector('[data-texte-actuel]').textContent = textes[partie] || 'Pas encore de texte pour cette partie.';
}

async function envoyer(dialog) {
  const formulaire = dialog.querySelector('form');
  const fiche = JSON.parse(dialog.dataset.fiche);
  const partie = formulaire.elements.partie.value;
  // La description affichée est la courte en « découverte » et la détaillée en « détaillé ».
  const champ = partie === 'description'
    ? (fiche.niveau === 'detaille' && fiche.description_detaillee ? 'description_detaillee' : 'description_courte')
    : partie;
  const bouton = formulaire.querySelector('[data-envoyer]');
  bouton.disabled = true;
  const reponse = await window.appelApi('api/signalement.php', {
    methode: 'POST',
    donnees: { structure_id: fiche.id, champ, profil: fiche.profil, correction: formulaire.elements.correction.value, source: formulaire.elements.source.value },
  });
  bouton.disabled = false;
  if (reponse.statut === 401) {
    const base = document.querySelector('meta[name="base-url"]').content;
    const retour = encodeURIComponent(window.location.pathname + window.location.search);
    const zone = formulaire.querySelector('[data-erreur-formulaire]');
    zone.hidden = false;
    zone.innerHTML = `Connectez-vous pour signaler une erreur. <a href="${base}public/connexion.php?retour=${retour}">Se connecter</a>`;
    zone.focus();
    return;
  }
  window.afficherErreurs(formulaire, reponse);
  if (!reponse.ok) return;
  dialog.close();
  window.annoncer('Merci ! Votre signalement a bien été envoyé.');
  document.dispatchEvent(new CustomEvent('signalement', { detail: reponse.data }));
}

/** Ouvre la fenêtre pour une structure (id en base). La fiche est relue pour le texte actuel. */
export async function ouvrirSignalement(idStructure) {
  fenetre ??= creerFenetre();
  const prefs = window.Prefs.lire();
  const reponse = await window.appelApi(`api/structure.php?id=${idStructure}&profil=${prefs.profil}&niveau=${prefs.niveau}`);
  if (!reponse.ok) {
    window.annoncer(reponse.erreur);
    return;
  }
  const fiche = reponse.data;
  fenetre.dataset.fiche = JSON.stringify(fiche);
  fenetre.querySelector('#titre-signalement').textContent = fiche.nom;
  const formulaire = fenetre.querySelector('form');
  formulaire.reset();
  window.afficherErreurs(formulaire, { ok: true });
  fenetre.querySelector('#compteur-correction').textContent = `0 / ${MAX} caractères`;
  // La note n'est proposée que si la fiche en a une pour le profil du visiteur.
  const choixNote = formulaire.querySelector('input[value="note"]').closest('.puce');
  choixNote.hidden = !fiche.note;
  choixNote.lastChild.textContent = `Note du profil ${PROFILS[fiche.profil] ?? ''}`.trim();
  majTexteActuel(fenetre);
  fenetre.showModal();
  formulaire.elements.correction.focus();
}
// COMMIT-FIN J3-DO4