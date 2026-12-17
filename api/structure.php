<?php
// api/structure.php : fiche d'une structure, selon le profil et le niveau du visiteur.
// Propriétaire : Serena · V4 (fiche), V5 (niveau), V1 (profil), règles 4 et 13 · public · rendu §5.6
// GET ?id=12 → fiche : description selon le niveau, note selon le profil, signale ; 404 si inconnue.
// Le profil et le niveau sont lus dans la session ; ?profil= et ?niveau= les remplacent pour un essai.
// Le « switch » final est hors blocs : chaque commit ajoute ou enrichit une route au-dessus.

// COMMIT-DEBUT J2-SE2 · API structure : fiche selon profil et niveau, mention « Signalé »
require dirname(__DIR__) . '/includes/init.php';

/** Construit la fiche envoyée au navigateur ; un commit suivant peut l'enrichir en l'enveloppant. */
$construireFiche = function (Structure $structure): array {
    $fiche = $structure->lireFiche(preference('profil'), preference('niveau'));
    $fiche['signale'] = $structure->aUnSignalementEnAttente();
    return $fiche;
};
// COMMIT-FIN J2-SE2

// COMMIT-DEBUT J3-SE5 · Fiche : favori de l'utilisateur et consultation enregistrée (règle 14)
// On enveloppe la construction de la fiche : chaque fiche ouverte est comptée avec le profil
// (sans donnée personnelle), et un utilisateur connecté sait si elle est déjà dans son carnet.
$construireFiche = function (Structure $structure) use ($construireFiche): array {
    $fiche = $construireFiche($structure);
    $utilisateurId = utilisateur_id();
    $fiche['favori'] = $utilisateurId !== null && Favori::existe($utilisateurId, $structure->getId());
    Consultation::enregistrer('structure', $structure->getIdSvg(), $fiche['profil']);
    return $fiche;
};
// COMMIT-FIN J3-SE5

switch (methode_api()) {
    case 'GET':
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || $id === null) {
            erreur_json('Identifiant de structure manquant ou invalide.', 400);
        }
        $structure = Structure::lire($id);
        if ($structure === null) {
            erreur_json('Cette structure n’existe pas.', 404);
        }
        // La fiche dépend de la session (profil, niveau, compte) : cache privé, revalidé à chaque fois.
        repondre_json_cache($construireFiche($structure), 0, 'private');
        // no break : repondre_json_cache() termine le script.
    default:
        erreur_json('Méthode non autorisée.', 405);
}
