<?php
// api/admin/categorie.php : catégories du glossaire, pour l'administration.
// Propriétaire : Manon · A2 (gestion du glossaire) · règle 3 · rendu §5.6 (tableau 19)
// GET          → arbre complet ;
// POST         → nouvelle catégorie {nom, parent_id?, calque} (201) ;
// PUT ?id=     → renommer {nom} et rattacher à un calque {calque} (recopié sur les sous-catégories).

// COMMIT-DEBUT J5 · API admin catégorie : arbre, création, renommage et calque
require dirname(__DIR__, 2) . '/includes/init.php';

$methode = methode_api();
exiger_admin();

switch ($methode) {
    case 'GET':
        repondre_json(Categorie::lireArbre());
        // no break
    case 'POST':
        $donnees = lire_json();
        $erreurs = Categorie::valider($donnees);
        if ($erreurs) {
            erreur_json('Vérifiez les champs signalés.', 400, $erreurs);
        }
        repondre_json(Categorie::creer($donnees)->toArray(), 201);
        // no break
    case 'PUT':
        $categorie = Categorie::lire((int) ($_GET['id'] ?? 0));
        if ($categorie === null) {
            erreur_json('Cette catégorie n’existe pas.', 404);
        }
        $donnees = lire_json() + ['calque' => $categorie->getCalque()];
        // Pour une sous-catégorie, le calque reste celui du parent : on valide comme telle.
        $erreurs = Categorie::valider($donnees + ['parent_id' => $categorie->getParentId()]);
        if ($erreurs) {
            erreur_json(reset($erreurs), 400, $erreurs);
        }
        $categorie->modifier($donnees['nom'], $donnees['calque']);
        repondre_json($categorie->toArray());
        // no break
    default:
        erreur_json('Méthode non autorisée.', 405);
}
// COMMIT-FIN J5