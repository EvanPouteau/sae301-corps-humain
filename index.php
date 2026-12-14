<?php
// COMMIT-DEBUT J1-EV1 · Racine du site : redirige vers l'accueil
// Propriétaire : Evan. Le site public vit dans public/ ; une adresse relative
// fonctionne en local (sous-dossier) comme en ligne (racine).
header('Location: public/index.php', true, 302);
exit;
// COMMIT-FIN J1-EV1
