<?php
// Structure : une fiche du site (biceps brachial, fémur, cœur…).
// Propriétaire : Evan · V2 à V4 (corps, glossaire, fiche), A1 (gestion des fiches) · règles 3, 4, 7, 12

class Structure
{
    // COMMIT-DEBUT J1-EV2 · Structure : lecture d'une fiche selon le profil et le niveau
    // Requête commune : la structure avec le nom et le calque de sa catégorie (le calque se lit dans la catégorie).
    private const SELECT = 'SELECT s.*, c.nom AS categorie_nom, c.calque
                            FROM structure s JOIN categorie c ON c.id = s.categorie_id';

    private int $id;
    private string $nom;
    private string $idSvg;
    private ?string $idSource;
    private int $categorieId;
    private string $categorieNom;
    private string $calque;
    private string $descriptionCourte;
    private ?string $descriptionDetaillee;
    private ?string $role;
    private ?string $position;

    public function __construct(array $ligne)
    {
        $this->id = (int) $ligne['id'];
        $this->nom = $ligne['nom'];
        $this->idSvg = $ligne['id_svg'];
        $this->idSource = $ligne['id_source'];
        $this->categorieId = (int) $ligne['categorie_id'];
        $this->categorieNom = $ligne['categorie_nom'] ?? '';
        $this->calque = $ligne['calque'] ?? '';
        $this->descriptionCourte = $ligne['description_courte'];
        $this->descriptionDetaillee = $ligne['description_detaillee'];
        $this->role = $ligne['role'];
        $this->position = $ligne['position'];
    }

    public function getId(): int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function getIdSvg(): string { return $this->idSvg; }
    public function getCalque(): string { return $this->calque; }

    public static function lire(int $id): ?Structure
    {
        $ligne = Database::getInstance()->executer(self::SELECT . ' WHERE s.id = ?', [$id])->fetch();
        return $ligne ? new Structure($ligne) : null;
    }

    public static function lireParIdSvg(string $idSvg): ?Structure
    {
        $ligne = Database::getInstance()->executer(self::SELECT . ' WHERE s.id_svg = ?', [$idSvg])->fetch();
        return $ligne ? new Structure($ligne) : null;
    }

    /** Toutes les structures, ou celles d'un calque, triées par nom. */
    public static function lireTout(?string $calque = null): array
    {
        $sql = self::SELECT . ($calque !== null ? ' WHERE c.calque = ?' : '') . ' ORDER BY s.nom';
        $lignes = Database::getInstance()->executer($sql, $calque !== null ? [$calque] : [])->fetchAll();
        return array_map(fn ($l) => new Structure($l), $lignes);
    }

    public static function compter(): int
    {
        return (int) Database::getInstance()->executer('SELECT COUNT(*) FROM structure')->fetchColumn();
    }

    /**
     * La fiche telle que le visiteur la lit : description courte en « découverte »,
     * détaillée en « détaillé » (la courte sert de secours si la détaillée est vide),
     * et la note de son profil ; sans note, la description générale suffit (règle 4).
     */
    public function lireFiche(string $profil, string $niveau): array
    {
        $note = NoteProfil::lirePour($this->id, $profil);
        $detaillee = $niveau === 'detaille' && $this->descriptionDetaillee;
        return $this->toArray() + [
            'niveau' => $niveau,
            'profil' => $profil,
            'description' => $detaillee ? $this->descriptionDetaillee : $this->descriptionCourte,
            'note' => $note ? ['profil' => $profil, 'texte' => $note->getTexte()] : null,
        ];
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'id_svg' => $this->idSvg,
            'id_source' => $this->idSource,
            'categorie_id' => $this->categorieId,
            'categorie' => $this->categorieNom,
            'calque' => $this->calque,
            'description_courte' => $this->descriptionCourte,
            'description_detaillee' => $this->descriptionDetaillee,
            'role' => $this->role,
            'position' => $this->position,
        ];
    }
    // COMMIT-FIN J1-EV2

    // COMMIT-DEBUT J2-EV3 · Structure : signalement en attente (mention « Signalé » sur la fiche)
    /** Vrai si un signalement attend la relecture de l'admin : la fiche affiche « Ce contenu a été signalé ». */
    public function aUnSignalementEnAttente(): bool
    {
        return (bool) Database::getInstance()
            ->executer('SELECT 1 FROM signalement WHERE structure_id = ? AND statut = "en_attente" LIMIT 1', [$this->id])
            ->fetchColumn();
    }
    // COMMIT-FIN J2-EV3
}