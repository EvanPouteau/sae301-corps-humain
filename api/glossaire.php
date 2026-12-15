<?php
// api/glossaire.php : arbre du glossaire (catégories, sous-catégories et structures).
// Propriétaire : Serena · V3 (glossaire), V2 (filtre par calque) · public · rendu §5.6
// GET                 → [{id, nom, parent_id, calque, enfants[], structures[{id, nom, id_svg}]}]
// GET ?calque=muscles → le même arbre, limité à un calque ; 400 si le calque est inconnu.

// COMMIT-DEBUT J2-SE2 · API glossaire : arbre filtrable par calque, mis en cache
require dirname(__DIR__) . '/includes/init.php';

switch (methode_api()) {
    case 'GET':
        $calque = $_GET['calque'] ?? null;
        if ($calque !== null && !in_array($calque, Categorie::CALQUES, true)) {
            erreur_json('Calque inconnu.', 400);
        }
        // L'arbre ne dépend ni du profil ni du compte : même réponse pour tous, 5 minutes en cache.
        repondre_json_cache(Categorie::lireArbre($calque), 300);
        // no break : repondre_json_cache() termine le script.
    default:
        erreur_json('Méthode non autorisée.', 405);
}
// COMMIT-FIN J2-SE2
