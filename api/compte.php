<?php
// api/compte.php : préférences du visiteur et compte de l'utilisateur.
// Propriétaire : Julian · V1 (préférences), V6 (affichage), V7 (compte) · rendu §5.6 et §5.7
// GET                                         → {connecte, utilisateur|null, preferences} ;
// PUT {profil, niveau, duree, theme, corps}   → préférences en session, et en base si connecté ;
// DELETE                                      → suppression du compte connecté (401 sinon).

// COMMIT-DEBUT J3-JU5 · API compte : préférences en session et en base, suppression du compte
require dirname(__DIR__) . '/includes/init.php';

switch (methode_api()) {
    case 'GET':
        $id = utilisateur_id();
        $utilisateur = $id !== null ? Utilisateur::lire($id) : null;
        $preferences = [];
        foreach (array_keys(PREFERENCES) as $cle) {
            $preferences[$cle] = preference($cle);
        }
        repondre_json([
            'connecte' => $utilisateur !== null,
            'utilisateur' => $utilisateur?->toArray(),
            'preferences' => $preferences,
        ]);
        // no break
    case 'PUT':
        // Seules les valeurs permises sont gardées ; « null » efface la durée ou le thème (thème du système).
        $recues = lire_json();
        foreach (PREFERENCES as $cle => [$permises, $defaut]) {
            if (!array_key_exists($cle, $recues)) {
                continue;
            }
            $valeur = $recues[$cle];
            if (in_array($valeur, $permises, true) || ($valeur === null && $defaut === null)) {
                $_SESSION['prefs'][$cle] = $valeur;
            }
        }
        $id = utilisateur_id();
        if ($id !== null) {
            Utilisateur::lire($id)?->enregistrerPreferences($_SESSION['prefs'] ?? []);
        }
        repondre_json($_SESSION['prefs'] ?? []);
        // no break
    case 'DELETE':
        $utilisateur = Utilisateur::lire(exiger_connecte());
        $utilisateur->supprimer();
        fermer_session();
        repondre_json(null);
        // no break
    default:
        erreur_json('Méthode non autorisée.', 405);
}
// COMMIT-FIN J3-JU5