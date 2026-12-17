<?php
// api/admin/parcours.php : parcours officiels, pour l'administration.
// Propriétaire : Manon · A3 (parcours officiels) · règles 5 et 6 · rendu §5.6 (tableau 19)
// GET          → parcours officiels et de la communauté (jamais les privés) ;
// POST         → nouveau parcours officiel (201) ;
// PUT ?id=     → modifier un parcours officiel ; DELETE ?id= → supprimer un parcours (officiel ou non).

// COMMIT-DEBUT J5 · API admin parcours : officiels (création, modification, suppression)
require dirname(__DIR__, 2) . '/includes/init.php';

$methode = methode_api();
exiger_admin();

/** Le parcours visé par ?id= (404 s'il n'existe pas ou s'il est privé : l'admin ne voit pas les privés). */
function parcours_vise(): Parcours
{
    $parcours = Parcours::lire((int) ($_GET['id'] ?? 0));
    if ($parcours === null || $parcours->getStatut() === 'prive') {
        erreur_json('Ce parcours n’existe pas.', 404);
    }
    return $parcours;
}

switch ($methode) {
    case 'GET':
        repondre_json(array_map(
            fn (Parcours $p) => $p->toArray(),
            Parcours::lireParStatut(['officiel', 'publie', 'en_attente', 'refuse'])
        ));
        // no break
    case 'POST':
        $donnees = lire_json();
        $erreurs = Parcours::valider($donnees);
        if ($erreurs) {
            erreur_json(reset($erreurs), 400, $erreurs);
        }
        // Parcours officiel : pas d'auteur, statut « officiel » (règle 5).
        repondre_json(Parcours::creer(null, $donnees, 'officiel')->toArray(), 201);
        // no break
    case 'PUT':
        $parcours = parcours_vise();
        if ($parcours->getStatut() !== 'officiel') {
            erreur_json('Les parcours de la communauté se décident depuis la page Modération.', 409);
        }
        $donnees = lire_json();
        $erreurs = Parcours::valider($donnees);
        if ($erreurs) {
            erreur_json(reset($erreurs), 400, $erreurs);
        }
        $parcours->modifier($donnees, true);
        repondre_json($parcours->toArray());
        // no break
    case 'DELETE':
        $parcours = parcours_vise();
        $parcours->supprimer();
        repondre_json(['id' => $parcours->getId()]);
        // no break
    default:
        erreur_json('Méthode non autorisée.', 405);
}
// COMMIT-FIN J5