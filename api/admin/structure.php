<?php
// api/admin/structure.php : gestion des fiches par l'administration.
// Propriétaire : Manon · A1 (gestion des fiches) · règles 3, 4 et 12 · rendu §5.6 (tableau 19)
// GET            → toutes les structures (avec « signale ») ; GET ?id= → une fiche et ses notes ;
// POST           → création (201) ; PUT ?id= → modification ;
// DELETE ?id=    → suppression ; 409 si la structure est utilisée dans un parcours officiel ou publié.

// COMMIT-DEBUT J5 · API admin structure : lecture, création, modification, suppression (409)
require dirname(__DIR__, 2) . '/includes/init.php';

$methode = methode_api();
exiger_admin(); // rôle admin relu en base (règle 10)

/** La structure visée par ?id=, ou 404. */
function structure_visee(): Structure
{
    $structure = Structure::lire((int) ($_GET['id'] ?? 0));
    if ($structure === null) {
        erreur_json('Cette structure n’existe pas.', 404);
    }
    return $structure;
}

switch ($methode) {
    case 'GET':
        if (isset($_GET['id'])) {
            $structure = structure_visee();
            repondre_json($structure->toArray() + ['notes' => NoteProfil::lireParStructure($structure->getId())]);
        }
        repondre_json(array_map(
            fn (Structure $s) => $s->toArray() + ['signale' => $s->aUnSignalementEnAttente()],
            Structure::lireTout()
        ));
        // no break
    case 'POST':
        $donnees = lire_json();
        $erreurs = Structure::valider($donnees);
        if ($erreurs) {
            erreur_json('Vérifiez les champs signalés.', 400, $erreurs);
        }
        repondre_json(Structure::creer($donnees)->toArray(), 201);
        // no break
    case 'PUT':
        $structure = structure_visee();
        $donnees = lire_json();
        $erreurs = Structure::valider($donnees, $structure->getId());
        if ($erreurs) {
            erreur_json('Vérifiez les champs signalés.', 400, $erreurs);
        }
        $structure->modifier($donnees);
        repondre_json(Structure::lire($structure->getId())->toArray());
        // no break
    case 'DELETE':
        $structure = structure_visee();
        if (!$structure->supprimer()) {
            erreur_json('Cette structure est utilisée dans un parcours officiel ou publié : elle ne peut pas être supprimée.', 409);
        }
        repondre_json(['id' => $structure->getId()]);
        // no break
    default:
        erreur_json('Méthode non autorisée.', 405);
}
// COMMIT-FIN J5