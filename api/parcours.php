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
// COMMIT-DEBUT J4-DO5 · API parcours : création privée, modification, proposition, suppression
    case 'POST':
        // Création par un visiteur connecté : privé par défaut, « en attente » s'il le propose (règle 6).
        $auteurId = exiger_connecte();
        $donnees = lire_json();
        $erreurs = Parcours::valider($donnees);
        if ($erreurs) {
            erreur_json(reset($erreurs), 400, $erreurs);
        }
        $parcours = Parcours::creer($auteurId, $donnees, !empty($donnees['proposer']) ? 'en_attente' : 'prive');
        repondre_json($parcours->toArray(), 201);
        // no break
    case 'PUT':
    case 'DELETE':
        // Règle 9 : on ne touche qu'à ses propres parcours ; ceux des autres sont « introuvables » (404).
        $auteurId = exiger_connecte();
        $parcours = Parcours::lire((int) ($_GET['id'] ?? 0));
        if ($parcours === null || $parcours->getAuteurId() !== $auteurId) {
            erreur_json('Ce parcours n’existe pas.', 404);
        }
        if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
            $parcours->supprimer();
            repondre_json(['id' => $parcours->getId()]);
        }
        if (($_GET['action'] ?? '') === 'proposer') {
            if (!$parcours->proposer()) {
                erreur_json('Ce parcours est déjà proposé ou publié.', 409);
            }
            repondre_json($parcours->toArray());
        }
        $donnees = lire_json();
        $erreurs = Parcours::valider($donnees);
        if ($erreurs) {
            erreur_json(reset($erreurs), 400, $erreurs);
        }
        $parcours->modifier($donnees);
        if (!empty($donnees['proposer'])) {
            $parcours->proposer();
        }
        repondre_json($parcours->toArray());
        // no break
// COMMIT-FIN J4-DO5
    default:
        erreur_json('Méthode non autorisée.', 405);
}