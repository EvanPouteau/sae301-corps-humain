<?php
// COMMIT-DEBUT J1-EV1 · Modèle de configuration (copier en config.php, jamais envoyé sur GitHub)
// Propriétaire : Evan.
// 1. Copie ce fichier et renomme la copie en config.php (à la racine du projet).
// 2. Remplace les valeurs par celles de ta base locale (XAMPP : utilisateur root, mot de passe vide)
//    ou, pour le site en ligne, par celles données par InfinityFree.
// config.php est exclu du dépôt par .gitignore : chacun garde ses propres identifiants.

return [
    'host'     => 'localhost',
    'port'     => 3306,
    'dbname'   => 'corps_humain',
    'user'     => 'root',
    'pass'     => '',
    'charset'  => 'utf8mb4',
    // Dossier du site dans l'URL : '/sae301-corps-humain' en local (XAMPP), '' en ligne (racine de htdocs/).
    'base_url' => '/sae301-corps-humain',
    // 'dev' affiche les erreurs PHP ; 'prod' les cache (obligatoire en ligne).
    'env'      => 'dev',
];
// COMMIT-FIN J1-EV1
?>
