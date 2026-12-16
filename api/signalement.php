<?php
// api/signalement.php : signaler une erreur sur une fiche ; suivre ses signalements.
// Propriétaire : Dorian · V9 (signaler une erreur) · règle 7 (seul l'admin modifie une fiche) · rendu §5.6
// POST {structure_id, champ, correction, source?} → 201, statut « en attente » ; 401 si non connecté ;
// GET ?mes=1                                     → signalements de l'utilisateur connecté (Mon carnet).

// COMMIT-DEBUT J3-DO4 · API signalement : création (201) et liste de l'auteur
require dirname(__DIR__) . '/includes/init.php';

$methode = methode_api();
$utilisateurId = exiger_connecte();

switch ($methode) {
    case 'GET':
        repondre_json(array_map(fn (Signalement $s) => $s->toArray(), Signalement::lireDe($utilisateurId)));
        // no break
    case 'POST':
        $donnees = lire_json();
        $structure = Structure::lire((int) ($donnees['structure_id'] ?? 0));
        if ($structure === null) {
            erreur_json('Cette structure n’existe pas.', 404);
        }
        $erreurs = Signalement::valider($donnees);
        if ($erreurs) {
            erreur_json(reset($erreurs), 400, $erreurs);
        }
        $profil = in_array($donnees['profil'] ?? null, NoteProfil::PROFILS, true) ? $donnees['profil'] : preference('profil');
        $signalement = Signalement::creer($utilisateurId, $structure, $donnees, $profil);
        repondre_json($signalement->toArray(), 201);
        // no break
    default:
        erreur_json('Méthode non autorisée.', 405);
}
// COMMIT-FIN J3-DO4