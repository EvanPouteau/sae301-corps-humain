<?php
// api/admin/moderation.php : décisions de modération.
// Propriétaire : Manon · A4 (parcours proposés), A5 (signalements) · règles 6 et 7 · rendu §5.6 (tableau 19)
// GET                                   → nombre d'éléments en attente {parcours, signalements, total} ;
// PUT {type, id, decision}              → type « parcours » | « signalement », decision « valider » | « refuser ».

// COMMIT-DEBUT J5 · API admin modération : compteur et décision (valider ou refuser)
require dirname(__DIR__, 2) . '/includes/init.php';

$methode = methode_api();
exiger_admin();

switch ($methode) {
    case 'GET':
        $parcours = count(array_filter(
            Parcours::lireParStatut(['en_attente']),
            fn (Parcours $p) => $p->getAuteurId() !== null
        ));
        $signalements = count(Signalement::lireTous('en_attente'));
        repondre_json(['parcours' => $parcours, 'signalements' => $signalements, 'total' => $parcours + $signalements]);
        // no break
    case 'PUT':
        $donnees = lire_json();
        $decision = $donnees['decision'] ?? '';
        if (!in_array($decision, ['valider', 'refuser'], true)) {
            erreur_json('Décision inconnue : « valider » ou « refuser ».', 400);
        }
        $id = (int) ($donnees['id'] ?? 0);
        if (($donnees['type'] ?? '') === 'parcours') {
            // Règle 6 : seul un parcours « en attente » se décide ; validé, il devient public.
            $parcours = Parcours::lire($id);
            if ($parcours === null || $parcours->getStatut() !== 'en_attente') {
                erreur_json('Ce parcours n’est pas en attente de validation.', 409);
            }
            $parcours->changerStatut($decision === 'valider' ? 'publie' : 'refuse');
            repondre_json($parcours->toArray());
        }
        if (($donnees['type'] ?? '') === 'signalement') {
            // Règle 7 : valider applique la correction à la fiche ; refuser la laisse intacte.
            $signalement = Signalement::lire($id);
            if ($signalement === null || $signalement->getStatut() !== 'en_attente') {
                erreur_json('Ce signalement a déjà été traité.', 409);
            }
            if ($decision === 'refuser') {
                $signalement->refuser();
            } elseif ($erreurs = $signalement->accepter()) {
                erreur_json('La correction ne tient pas dans la fiche : ' . reset($erreurs) . ' Utilisez « Éditer la fiche ».', 400, $erreurs);
            }
            repondre_json($signalement->toArray());
        }
        erreur_json('Type inconnu : « parcours » ou « signalement ».', 400);
        // no break
    default:
        erreur_json('Méthode non autorisée.', 405);
}
// COMMIT-FIN J5