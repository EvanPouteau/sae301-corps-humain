<?php
// src/Favori.php : structures gardées dans le carnet d'un utilisateur.
// Propriétaire : Julian · V7 (carnet) · règles 8 (favori unique) et 9 (on ne touche qu'aux siens)

class Favori
{
    // COMMIT-DEBUT J3-JU5 · Favori : ajout, retrait et liste du carnet
    /** Vrai si la structure est déjà dans le carnet de l'utilisateur. */
    public static function existe(int $utilisateurId, int $structureId): bool
    {
        return (bool) Database::getInstance()->executer(
            'SELECT 1 FROM favori WHERE utilisateur_id = ? AND structure_id = ?',
            [$utilisateurId, $structureId]
        )->fetchColumn();
    }

    /** Ajoute un favori ; faux s'il existait déjà (la clé primaire double l'interdit de toute façon). */
    public static function ajouter(int $utilisateurId, int $structureId): bool
    {
        if (self::existe($utilisateurId, $structureId)) {
            return false;
        }
        Database::getInstance()->executer(
            'INSERT INTO favori (utilisateur_id, structure_id, date_ajout) VALUES (?, ?, NOW())',
            [$utilisateurId, $structureId]
        );
        return true;
    }

    /** Retire un favori de l'utilisateur (et seulement de lui) ; faux s'il n'y était pas. */
    public static function retirer(int $utilisateurId, int $structureId): bool
    {
        return Database::getInstance()->executer(
            'DELETE FROM favori WHERE utilisateur_id = ? AND structure_id = ?',
            [$utilisateurId, $structureId]
        )->rowCount() > 0;
    }

    /** Le carnet : structures avec leur calque et leur catégorie, les plus récentes en premier. */
    public static function lireDe(int $utilisateurId): array
    {
        $lignes = Database::getInstance()->executer(
            'SELECT s.id, s.nom, s.id_svg, s.description_courte, c.nom AS categorie, c.calque, f.date_ajout
             FROM favori f
             JOIN structure s ON s.id = f.structure_id
             JOIN categorie c ON c.id = s.categorie_id
             WHERE f.utilisateur_id = ?
             ORDER BY f.date_ajout DESC, s.nom',
            [$utilisateurId]
        )->fetchAll();
        return array_map(fn ($l) => ['id' => (int) $l['id']] + $l, $lignes);
    }
    // COMMIT-FIN J3-JU5
}