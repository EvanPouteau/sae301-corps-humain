<?php
// src/Consultation.php : consultations anonymes (fiche ouverte, parcours lancé, calque activé).
// Propriétaire : Manon · A6 (statistiques) · règle 14 (profil et date, aucune donnée personnelle)

class Consultation
{
    // COMMIT-DEBUT J2-MA2 · Consultation : enregistrement anonyme et agrégats pour le tableau de bord
    public const TYPES = ['structure', 'parcours', 'calque'];

    /**
     * Enregistre une consultation. cible : id_svg de la structure, id du parcours ou nom du calque.
     * Seuls le type, la cible, le profil et la date sont gardés : ni compte, ni adresse IP.
     */
    public static function enregistrer(string $type, string $cible, string $profil): void
    {
        if (!in_array($type, self::TYPES, true) || $cible === '' || mb_strlen($cible) > 60) {
            return;
        }
        Database::getInstance()->executer(
            'INSERT INTO consultation (type, cible, profil, date_consultation) VALUES (?, ?, ?, NOW())',
            [$type, $cible, $profil]
        );
    }

    /** Nombre de consultations des $jours derniers jours, pour un type ou pour tous. */
    public static function compter(int $jours, ?string $type = null): int
    {
        $sql = 'SELECT COUNT(*) FROM consultation WHERE date_consultation >= NOW() - INTERVAL ? DAY';
        $parametres = [$jours];
        if ($type !== null) {
            $sql .= ' AND type = ?';
            $parametres[] = $type;
        }
        return (int) Database::getInstance()->executer($sql, $parametres)->fetchColumn();
    }

    /** Consultations par profil : ['sportif' => n, 'etudiant' => n, 'curieux' => n], profils absents à 0. */
    public static function parProfil(int $jours): array
    {
        $lignes = Database::getInstance()->executer(
            'SELECT profil, COUNT(*) AS n FROM consultation
             WHERE date_consultation >= NOW() - INTERVAL ? DAY GROUP BY profil',
            [$jours]
        )->fetchAll(PDO::FETCH_KEY_PAIR);
        return array_map('intval', $lignes + ['sportif' => 0, 'etudiant' => 0, 'curieux' => 0]);
    }

    /** Structures les plus consultées : [{nom, id_svg, calque, n}], des plus vues aux moins vues. */
    public static function structuresLesPlusVues(int $jours, int $limite = 5): array
    {
        return Database::getInstance()->executer(
            'SELECT s.nom, s.id_svg, c.calque, COUNT(*) AS n
             FROM consultation co
             JOIN structure s ON s.id_svg = co.cible
             JOIN categorie c ON c.id = s.categorie_id
             WHERE co.type = "structure" AND co.date_consultation >= NOW() - INTERVAL ? DAY
             GROUP BY s.id ORDER BY n DESC, s.nom LIMIT ' . max(1, $limite),
            [$jours]
        )->fetchAll();
    }
    // COMMIT-FIN J2-MA2

    // COMMIT-DEBUT J4-MA7 · Consultation : parcours les plus suivis, statistiques d'une période, export
    public const PERIODES = [7, 30, 365];

    /** Parcours les plus lancés : [{id, titre, profil_cible, n}] (cible = id du parcours). */
    public static function parcoursLesPlusSuivis(int $jours, int $limite = 5): array
    {
        return Database::getInstance()->executer(
            'SELECT p.id, p.titre, p.profil_cible, COUNT(*) AS n
             FROM consultation co
             JOIN parcours p ON p.id = co.cible
             WHERE co.type = "parcours" AND co.date_consultation >= NOW() - INTERVAL ? DAY
             GROUP BY p.id ORDER BY n DESC, p.titre LIMIT ' . max(1, $limite),
            [$jours]
        )->fetchAll();
    }

    /** Tout le tableau de bord d'une période, en une fois (pour l'API et la page). */
    public static function statistiques(int $jours): array
    {
        return [
            'jours' => $jours,
            'indicateurs' => [
                'visites' => self::compter($jours),
                'structures' => self::compter($jours, 'structure'),
                'parcours' => self::compter($jours, 'parcours'),
                'calques' => self::compter($jours, 'calque'),
            ],
            'profils' => self::parProfil($jours),
            'structures' => self::structuresLesPlusVues($jours),
            'parcours' => self::parcoursLesPlusSuivis($jours),
        ];
    }

    /** Lignes brutes de la période pour l'export CSV : aucune donnée personnelle n'est enregistrée (règle 14). */
    public static function exporter(int $jours): array
    {
        return Database::getInstance()->executer(
            'SELECT date_consultation, type, cible, profil FROM consultation
             WHERE date_consultation >= NOW() - INTERVAL ? DAY ORDER BY date_consultation',
            [$jours]
        )->fetchAll();
    }
    // COMMIT-FIN J4-MA7
}
