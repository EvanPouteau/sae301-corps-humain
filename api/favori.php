<?php
// api/favori.php : favoris du carnet de l'utilisateur connecté.
// Propriétaire : Julian · V7 (carnet) · règles 8 et 9 · rendu §5.6
// GET                         → liste des favoris ;
// POST   {structure_id}       → 201 ; 409 si la structure est déjà dans le carnet ; 404 si elle n'existe pas ;
// DELETE {structure_id}       → retiré ; 404 s'il n'était pas dans le carnet.

// COMMIT-DEBUT J3-JU5 · API favori : liste, ajout (201, 409) et retrait
require dirname(__DIR__) . '/includes/init.php';

$methode = methode_api();
$utilisateurId = exiger_connecte();

/** Identifiant de structure lu dans le corps JSON ou dans l'adresse (?structure_id=). */
function structure_demandee(): int
{
    $donnees = lire_json();
    $id = filter_var($donnees['structure_id'] ?? ($_GET['structure_id'] ?? null), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) {
        erreur_json('Structure manquante ou invalide.', 400, ['structure_id' => 'Structure manquante ou invalide.']);
    }
    return $id;
}

switch ($methode) {
    case 'GET':
        repondre_json(Favori::lireDe($utilisateurId));
        // no break
    case 'POST':
        $structureId = structure_demandee();
        if (Structure::lire($structureId) === null) {
            erreur_json('Cette structure n’existe pas.', 404);
        }
        if (!Favori::ajouter($utilisateurId, $structureId)) {
            erreur_json('Cette structure est déjà dans votre carnet.', 409);
        }
        repondre_json(['structure_id' => $structureId], 201);
        // no break
    case 'DELETE':
        $structureId = structure_demandee();
        if (!Favori::retirer($utilisateurId, $structureId)) {
            erreur_json('Cette structure n’est pas dans votre carnet.', 404);
        }
        repondre_json(['structure_id' => $structureId]);
        // no break
    default:
        erreur_json('Méthode non autorisée.', 405);
}
// COMMIT-FIN J3-JU5