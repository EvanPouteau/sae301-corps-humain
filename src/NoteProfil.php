<?php
// NoteProfil : la note d'une fiche pour un profil (« Pour le profil sportif »).
// Propriétaire : Evan · V4 (fiche), A1 (gestion des fiches) · règle 4

class NoteProfil
{
    // COMMIT-DEBUT J1-EV2 · NoteProfil : note d'une structure selon le profil
    public const PROFILS = ['sportif', 'etudiant', 'curieux'];

    private int $id;
    private int $structureId;
    private string $profil;
    private string $texte;

    public function __construct(array $ligne)
    {
        $this->id = (int) $ligne['id'];
        $this->structureId = (int) $ligne['structure_id'];
        $this->profil = $ligne['profil'];
        $this->texte = $ligne['texte'];
    }

    public function getProfil(): string { return $this->profil; }
    public function getTexte(): string { return $this->texte; }

    /** La note d'une structure pour un profil, ou null : la fiche affiche alors la description générale (règle 4). */
    public static function lirePour(int $structureId, string $profil): ?NoteProfil
    {
        $ligne = Database::getInstance()
            ->executer('SELECT * FROM note_profil WHERE structure_id = ? AND profil = ?', [$structureId, $profil])
            ->fetch();
        return $ligne ? new NoteProfil($ligne) : null;
    }

    /** Les notes d'une structure, indexées par profil : ['sportif' => '…', …]. */
    public static function lireParStructure(int $structureId): array
    {
        $lignes = Database::getInstance()
            ->executer('SELECT * FROM note_profil WHERE structure_id = ?', [$structureId])
            ->fetchAll();
        $notes = [];
        foreach ($lignes as $l) {
            $notes[$l['profil']] = $l['texte'];
        }
        return $notes;
    }

    public function toArray(): array
    {
        return ['id' => $this->id, 'structure_id' => $this->structureId, 'profil' => $this->profil, 'texte' => $this->texte];
    }
    // COMMIT-FIN J1-EV2

    // COMMIT-DEBUT J2-EV4 · NoteProfil : enregistrer ou retirer une note
    /**
     * Enregistre la note d'un profil. Un texte vide retire la note.
     * « ON DUPLICATE KEY » s'appuie sur la clé unique (structure_id, profil) : au plus une note par profil.
     */
    public static function enregistrer(int $structureId, string $profil, string $texte): void
    {
        $db = Database::getInstance();
        $texte = trim($texte);
        if ($texte === '') {
            $db->executer('DELETE FROM note_profil WHERE structure_id = ? AND profil = ?', [$structureId, $profil]);
            return;
        }
        $db->executer(
            'INSERT INTO note_profil (structure_id, profil, texte) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE texte = VALUES(texte)',
            [$structureId, $profil, $texte]
        );
    }
    // COMMIT-FIN J2-EV4
}
