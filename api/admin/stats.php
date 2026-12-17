<?php
// api/admin/stats.php : statistiques d'usage pour le tableau de bord.
// Propriétaire : Manon · A6 (statistiques) · règle 14 · rendu §5.6 (tableau 19)
// GET ?periode=7|30|365            → indicateurs, visites par profil, structures et parcours les plus vus ;
// GET ?periode=…&format=csv        → les consultations de la période, en CSV (séparateur « ; » pour Excel).

// COMMIT-DEBUT J5 · API admin statistiques : période et export CSV
require dirname(__DIR__, 2) . '/includes/init.php';

$methode = methode_api();
exiger_admin();
if ($methode !== 'GET') {
    erreur_json('Méthode non autorisée.', 405);
}

$jours = (int) ($_GET['periode'] ?? 30);
if (!in_array($jours, Consultation::PERIODES, true)) {
    erreur_json('Période inconnue : 7, 30 ou 365 jours.', 400);
}

if (($_GET['format'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="insideout-consultations-' . $jours . 'j-' . date('Y-m-d') . '.csv"');
    $sortie = fopen('php://output', 'w');
    fwrite($sortie, "\u{FEFF}"); // BOM : Excel lit alors les accents correctement
    fputcsv($sortie, ['date', 'type', 'cible', 'profil'], ';');
    foreach (Consultation::exporter($jours) as $ligne) {
        fputcsv($sortie, array_values($ligne), ';');
    }
    exit;
}

repondre_json(Consultation::statistiques($jours));
// COMMIT-FIN J5