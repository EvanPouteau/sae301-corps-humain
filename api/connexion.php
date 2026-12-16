<?php
// api/connexion.php : connexion et déconnexion.
// Propriétaire : Julian · V7 (compte) · rendu §5.7 (message unique, 5 échecs puis 5 minutes d'attente)
// POST {email, mot_de_passe} → {email, role, preferences} ; 401 avec un message unique.
// DELETE                     → déconnexion.

// COMMIT-DEBUT J2-JU4 · API connexion : message unique, blocage après 5 échecs, déconnexion
require dirname(__DIR__) . '/includes/init.php';

const ESSAIS_MAX = 5;
const ATTENTE_SECONDES = 300;

/**
 * Les échecs sont comptés par adresse e-mail dans un petit fichier temporaire, et non en session :
 * effacer son cookie ne doit pas suffire à retenter sa chance indéfiniment.
 */
function fichier_essais(string $email): string
{
    return sys_get_temp_dir() . '/insideout-essais-' . hash('sha256', Utilisateur::normaliserEmail($email)) . '.json';
}

function lire_essais(string $email): array
{
    $essais = json_decode((string) @file_get_contents(fichier_essais($email)), true);
    if (!is_array($essais) || time() - ($essais['dernier'] ?? 0) > ATTENTE_SECONDES) {
        return ['echecs' => 0, 'dernier' => 0];
    }
    return $essais;
}

switch (methode_api()) {
    case 'POST':
        $donnees = lire_json();
        $email = trim((string) ($donnees['email'] ?? ''));
        $motDePasse = (string) ($donnees['mot_de_passe'] ?? '');
        if ($email === '' || $motDePasse === '') {
            erreur_json('Saisissez votre adresse e-mail et votre mot de passe.', 400, array_filter([
                'email' => $email === '' ? 'Saisissez votre adresse e-mail.' : null,
                'mot_de_passe' => $motDePasse === '' ? 'Saisissez votre mot de passe.' : null,
            ]));
        }

        $essais = lire_essais($email);
        if ($essais['echecs'] >= ESSAIS_MAX) {
            $minutes = (int) ceil((ATTENTE_SECONDES - (time() - $essais['dernier'])) / 60);
            erreur_json('Trop d’essais. Réessayez dans ' . $minutes . ' min.', 401);
        }

        $utilisateur = Utilisateur::connecter($email, $motDePasse);
        if ($utilisateur === null) {
            $essais = ['echecs' => $essais['echecs'] + 1, 'dernier' => time()];
            file_put_contents(fichier_essais($email), json_encode($essais), LOCK_EX);
            $restants = ESSAIS_MAX - $essais['echecs'];
            // Message unique (on ne dit pas si c'est l'e-mail ou le mot de passe qui est faux),
            // suivi du nombre d'essais restants comme sur la maquette.
            $message = 'E-mail ou mot de passe incorrect. ' . ($restants > 0
                ? 'Il vous reste ' . $restants . ($restants > 1 ? ' essais.' : ' essai.')
                : 'Réessayez dans 5 minutes.');
            erreur_json($message, 401);
        }

        @unlink(fichier_essais($email));
        ouvrir_session($utilisateur);
        repondre_json([
            'email' => $utilisateur->getEmail(),
            'role' => $utilisateur->getRole(),
            'preferences' => $utilisateur->preferences(),
        ]);
        // no break : repondre_json() termine le script.
    case 'DELETE':
        fermer_session();
        repondre_json(null);
        // no break
    default:
        erreur_json('Méthode non autorisée.', 405);
}
// COMMIT-FIN J2-JU4