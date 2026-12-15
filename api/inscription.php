<?php
// api/inscription.php : création d'un compte visiteur, suivie de la connexion.
// Propriétaire : Julian · V7 (compte) · règle 11 (e-mail unique, mot de passe haché) · rendu §5.7
// POST {email, mot_de_passe, preferences?} → 201 {email, role, preferences} ;
//      400 avec les erreurs champ par champ ; 409 si l'adresse est déjà utilisée.

// COMMIT-DEBUT J2-JU4 · API inscription : validation champ par champ, 409 si l'e-mail existe
require dirname(__DIR__) . '/includes/init.php';

switch (methode_api()) {
    case 'POST':
        $donnees = lire_json();
        $email = trim((string) ($donnees['email'] ?? ''));
        $motDePasse = (string) ($donnees['mot_de_passe'] ?? '');
        $erreurs = Utilisateur::validerInscription($email, $motDePasse);
        if ($erreurs) {
            $dejaPris = Utilisateur::lireParEmail($email) !== null;
            erreur_json(reset($erreurs), $dejaPris ? 409 : 400, $erreurs);
        }
        // Les choix faits avant l'inscription (questionnaire) deviennent ceux du compte.
        $preferences = is_array($donnees['preferences'] ?? null) ? $donnees['preferences'] : ($_SESSION['prefs'] ?? []);
        $utilisateur = Utilisateur::inscrire($email, $motDePasse, $preferences);
        ouvrir_session($utilisateur);
        repondre_json([
            'email' => $utilisateur->getEmail(),
            'role' => $utilisateur->getRole(),
            'preferences' => $utilisateur->preferences(),
        ], 201);
        // no break
    default:
        erreur_json('Méthode non autorisée.', 405);
}
// COMMIT-FIN J2-JU4