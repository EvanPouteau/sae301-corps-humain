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