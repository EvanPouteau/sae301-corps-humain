// questionnaire.js : questionnaire de l'accueil (4 questions + affichage + corps).
// Propriétaire : Dorian · V1 · règle 1 (sans réponse : curieux et découverte)
// Les réponses passent par Prefs (assets/js/prefs.js, Julian) : navigateur, puis compte si connecté.

// COMMIT-DEBUT J1-DO1 · Questionnaire : pré-remplir, estimer la durée, enregistrer les choix
const formulaire = document.querySelector('#questionnaire');
const dureeEstimee = document.querySelector('#duree-estimee');
const MINUTES = { courte: 15, moyenne: 30, longue: 60 };

if (formulaire) {
  // Pré-coche les réponses déjà données (ou les valeurs par défaut).
  const prefs = window.Prefs.lire();
  const coche = (nom, valeur) => {
    const champ = formulaire.querySelector(`input[name="${nom}"][value="${valeur}"]`);
    if (champ) champ.checked = true;
  };
  for (const nom of ['profil', 'duree', 'niveau', 'corps']) coche(nom, prefs[nom]);
  coche('theme', prefs.theme ?? window.Prefs.themeAffiche());
  for (const calque of prefs.calques) coche('calques', calque);

  const lireReponses = () => {
    const valeur = (nom) => formulaire.querySelector(`input[name="${nom}"]:checked`)?.value ?? null;
    return {
      profil: valeur('profil') ?? 'curieux',
      niveau: valeur('niveau') ?? 'decouverte',
      duree: valeur('duree'),
      theme: valeur('theme'),
      corps: valeur('corps') ?? 'homme',
      calques: [...formulaire.querySelectorAll('input[name="calques"]:checked')].map((c) => c.value),
    };
  };

  const majDuree = () => {
    const { duree } = lireReponses();
    dureeEstimee.textContent = duree
      ? `Durée estimée de la visite : ${MINUTES[duree]} min`
      : 'Durée estimée de la visite : à votre rythme';
  };
  majDuree();

  formulaire.addEventListener('change', (e) => {
    majDuree();
    // Le thème s'applique tout de suite : le visiteur voit l'effet de son choix.
    if (e.target.name === 'theme') window.Prefs.appliquerTheme(e.target.value);
  });

  formulaire.addEventListener('submit', (e) => {
    e.preventDefault();
    const reponses = lireReponses();
    // Au moins un calque : sans choix, on montre les muscles (comme le corps de la maquette).
    if (!reponses.calques.length) reponses.calques = ['squelette'];
    window.Prefs.ecrire(reponses);
    window.location.href = formulaire.action;
  });
}
// COMMIT-FIN J1-DO1