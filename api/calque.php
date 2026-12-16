<?php
// api/calque.php : structures d'un calque, pour allumer le calque sur le corps 3D.
// Propriétaire : Serena · V2 (calques) · public · rendu §5.6
// GET ?nom=squelette → [{id, nom, id_svg}], identique pour les deux corps ; 400 si le calque est inconnu.
// Le « switch » final est hors blocs : chaque commit ajoute ou enrichit une route au-dessus.

// COMMIT-DEBUT J2-SE2 · API calque : structures d'un calque
require dirname(__DIR__) . '/includes/init.php';

/** Construit la réponse d'un calque ; un commit suivant peut l'enrichir en l'enveloppant. */
$lireCalque = function (string $nom): array {
    return array_map(
        fn (Structure $s) => ['id' => $s->getId(), 'nom' => $s->getNom(), 'id_svg' => $s->getIdSvg()],
        Structure::lireTout($nom)
    );
};
// COMMIT-FIN J2-SE2

// COMMIT-DEBUT J3-SE5 · Calque : activation enregistrée pour les statistiques (règle 14)
// Le calque activé est compté avec le profil du visiteur, sans donnée personnelle.
// La réponse est revalidée à chaque appel (ETag) : l'appel atteint donc toujours le serveur,
// qui répond 304 sans corps si rien n'a changé.
$lireCalque = function (string $nom) use ($lireCalque): array {
    Consultation::enregistrer('calque', $nom, preference('profil'));
    return $lireCalque($nom);
};
// COMMIT-FIN J3-SE5

switch (methode_api()) {
    case 'GET':
        $nom = $_GET['nom'] ?? '';
        if (!in_array($nom, Categorie::CALQUES, true)) {
            erreur_json('Calque inconnu. Valeurs possibles : ' . implode(', ', Categorie::CALQUES) . '.', 400);
        }
        // Revalidé à chaque appel (304 sans corps si rien n'a changé) : chaque activation passe par ici.
        repondre_json_cache($lireCalque($nom), 0);
        // no break : repondre_json_cache() termine le script.
    default:
        erreur_json('Méthode non autorisée.', 405);
}
