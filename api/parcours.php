<?php
// api/parcours.php : parcours guidés (liste, détail, parcours de l'utilisateur).
// Propriétaire : Dorian · V5 (parcours guidé), V8 (création) · règles 5, 6 et 9 · rendu §5.6
// GET            → parcours officiels et publiés, ceux du profil et de la durée du visiteur d'abord ;
// GET ?id=3      → un parcours et ses étapes ; 404 s'il n'existe pas ou n'est pas visible ;
// GET ?mes=1     → les parcours de l'utilisateur connecté (401 sinon) ;
// POST           → création (privé, ou en attente si « proposer ») ; 400 si moins de deux étapes ;
// PUT ?id=       → modification (&action=proposer : proposer au public) ; DELETE ?id= → suppression ;
//                  404 si ce n'est pas le sien.
// Chaque commit ajoute ses méthodes HTTP (case) avant le « default » final, hors blocs.

// COMMIT-DEBUT J2-DO2 · API parcours : liste triée, détail avec étapes, mes parcours
require dirname(__DIR__) . '/includes/init.php';

switch (methode_api()) {
    case 'GET':
        if (isset($_GET['id'])) {
            $parcours = Parcours::lire((int) $_GET['id']);
            if ($parcours === null || !$parcours->estVisiblePar(utilisateur_id())) {
                erreur_json('Ce parcours n’existe pas ou n’est pas public.', 404);
            }
            repondre_json($parcours->toArray());
        }
        if (isset($_GET['mes'])) {
            $liste = Parcours::lireDe(exiger_connecte());
        } else {
            $liste = Parcours::lireVisibles(preference('profil'), preference('duree'));
        }
        repondre_json(array_map(fn (Parcours $p) => $p->toArray(), $liste));
        // no break : repondre_json() termine le script.
// COMMIT-FIN J2-DO2
    default:
        erreur_json('Méthode non autorisée.', 405);
}