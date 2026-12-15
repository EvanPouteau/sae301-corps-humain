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

    // COMMIT-DEBUT J2-EV4 · Structure : création, modification et suppression (règle 12)
    /** Vérifie les données d'une fiche ; renvoie les erreurs par champ (vide si tout va bien). */
    public static function valider(array $d, ?int $idActuel = null): array
    {
        $erreurs = [];
        $longueur = fn ($cle) => mb_strlen(trim((string) ($d[$cle] ?? '')));
        if ($longueur('nom') === 0 || $longueur('nom') > 100) {
            $erreurs['nom'] = 'Le nom en français est obligatoire (100 caractères au plus).';
        }
        $idSvg = trim((string) ($d['id_svg'] ?? ''));
        if (!preg_match('/^[a-z0-9-]{2,60}$/', $idSvg)) {
            $erreurs['id_svg'] = 'Identifiant du corps : lettres minuscules, chiffres et tirets (60 au plus).';
        } else {
            $autre = self::lireParIdSvg($idSvg);
            if ($autre !== null && $autre->getId() !== $idActuel) {
                $erreurs['id_svg'] = 'Cet identifiant est déjà utilisé par « ' . $autre->getNom() . ' ».';
            }
        }
        if (Categorie::lire((int) ($d['categorie_id'] ?? 0)) === null) {
            $erreurs['categorie_id'] = 'Choisissez une catégorie du glossaire.';
        }
        if ($longueur('description_courte') === 0 || $longueur('description_courte') > 300) {
            $erreurs['description_courte'] = 'La description est obligatoire (300 caractères au plus).';
        }
        foreach (['role' => 'Le rôle', 'position' => 'La position'] as $cle => $libelle) {
            if ($longueur($cle) > 300) {
                $erreurs[$cle] = $libelle . ' fait 300 caractères au plus.';
            }
        }
        foreach (NoteProfil::PROFILS as $profil) {
            if (mb_strlen(trim((string) ($d['notes'][$profil] ?? ''))) > 500) {
                $erreurs['notes_' . $profil] = 'Une note fait 500 caractères au plus.';
            }
        }
        return $erreurs;
    }

    /** Crée une fiche et ses notes. Les données doivent avoir été validées avec valider(). */
    public static function creer(array $d): Structure
    {
        $db = Database::getInstance();
        $db->executer(
            'INSERT INTO structure (nom, id_svg, id_source, categorie_id, description_courte, description_detaillee, role, position)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            self::colonnes($d)
        );
        $structure = self::lire((int) $db->getPdo()->lastInsertId());
        $structure->enregistrerNotes($d['notes'] ?? []);
        return $structure;
    }

    /** Modifie la fiche et ses notes. */
    public function modifier(array $d): void
    {
        $parametres = self::colonnes($d);
        $parametres[] = $this->id;
        Database::getInstance()->executer(
            'UPDATE structure SET nom = ?, id_svg = ?, id_source = ?, categorie_id = ?, description_courte = ?,
             description_detaillee = ?, role = ?, position = ? WHERE id = ?',
            $parametres
        );
        $this->enregistrerNotes($d['notes'] ?? []);
    }

    /** Règle 12 : une structure utilisée dans un parcours officiel ou publié ne peut pas être supprimée. */
    public function estUtiliseeDansUnParcoursVisible(): bool
    {
        return (bool) Database::getInstance()->executer(
            'SELECT 1 FROM etape e JOIN parcours p ON p.id = e.parcours_id
             WHERE e.structure_id = ? AND p.statut IN ("officiel", "publie") LIMIT 1',
            [$this->id]
        )->fetchColumn();
    }

    /**
     * Supprime la fiche si la règle 12 le permet. Les clés étrangères « ON DELETE CASCADE »
     * retirent alors ses notes, ses favoris, ses étapes et ses signalements.
     * Renvoie faux si la suppression est refusée.
     */
    public function supprimer(): bool
    {
        if ($this->estUtiliseeDansUnParcoursVisible()) {
            return false;
        }
        Database::getInstance()->executer('DELETE FROM structure WHERE id = ?', [$this->id]);
        return true;
    }

    private function enregistrerNotes(array $notes): void
    {
        foreach (NoteProfil::PROFILS as $profil) {
            if (array_key_exists($profil, $notes)) {
                NoteProfil::enregistrer($this->id, $profil, (string) $notes[$profil]);
            }
        }
    }

    // Valeurs dans l'ordre des colonnes des requêtes INSERT et UPDATE ; un texte facultatif vide devient NULL.
    private static function colonnes(array $d): array
    {
        $texte = fn ($cle) => trim((string) ($d[$cle] ?? '')) !== '' ? trim((string) $d[$cle]) : null;
        return [
            trim($d['nom']), trim($d['id_svg']), $texte('id_source'), (int) $d['categorie_id'],
            trim($d['description_courte']), $texte('description_detaillee'), $texte('role'), $texte('position'),
        ];
    }
    // COMMIT-FIN J2-EV4
}
