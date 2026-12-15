<?php
// Categorie : une branche de l'arbre du glossaire (Muscles > Épaule et bras).
// Propriétaire : Evan · V3 (glossaire), A2 (gestion du glossaire) · règles 2 et 3

class Categorie
{
    // COMMIT-DEBUT J1-EV2 · Categorie : lecture de l'arbre du glossaire
    public const CALQUES = ['squelette', 'muscles', 'organes', 'systeme_nerveux'];

    private int $id;
    private string $nom;
    private ?int $parentId;
    private string $calque;

    public function __construct(array $ligne)
    {
        $this->id = (int) $ligne['id'];
        $this->nom = $ligne['nom'];
        $this->parentId = $ligne['parent_id'] !== null ? (int) $ligne['parent_id'] : null;
        $this->calque = $ligne['calque'];
    }

    public function getId(): int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function getParentId(): ?int { return $this->parentId; }
    public function getCalque(): string { return $this->calque; }

    public static function lire(int $id): ?Categorie
    {
        $ligne = Database::getInstance()
            ->executer('SELECT * FROM categorie WHERE id = ?', [$id])
            ->fetch();
        return $ligne ? new Categorie($ligne) : null;
    }

    /** Toutes les catégories, rangées par calque puis par nom. */
    public static function lireTout(): array
    {
        $lignes = Database::getInstance()
            ->executer('SELECT * FROM categorie ORDER BY FIELD(calque, "squelette", "muscles", "organes", "systeme_nerveux"), nom')
            ->fetchAll();
        return array_map(fn ($l) => new Categorie($l), $lignes);
    }

    /**
     * Arbre du glossaire : [{id, nom, calque, enfants[], structures[{id, nom, id_svg}]}].
     * Deux requêtes seulement (catégories puis structures), puis on range en PHP :
     * c'est plus simple et plus rapide qu'une requête par catégorie.
     */
    public static function lireArbre(?string $calque = null): array
    {
        $db = Database::getInstance();
        $filtre = $calque !== null ? ' WHERE calque = ?' : '';
        $parametres = $calque !== null ? [$calque] : [];
        $categories = $db->executer('SELECT * FROM categorie' . $filtre . ' ORDER BY id', $parametres)->fetchAll();
        $structures = $db->executer(
            'SELECT s.id, s.nom, s.id_svg, s.categorie_id FROM structure s
             JOIN categorie c ON c.id = s.categorie_id' . ($calque !== null ? ' WHERE c.calque = ?' : '') . '
             ORDER BY s.id',
            $parametres
        )->fetchAll();

        // Chaque catégorie devient un nœud ; on y range ses structures.
        $noeuds = [];
        foreach ($categories as $c) {
            $noeuds[$c['id']] = (new Categorie($c))->toArray() + ['enfants' => [], 'structures' => []];
        }
        foreach ($structures as $s) {
            if (isset($noeuds[$s['categorie_id']])) {
                $noeuds[$s['categorie_id']]['structures'][] = [
                    'id' => (int) $s['id'], 'nom' => $s['nom'], 'id_svg' => $s['id_svg'],
                ];
            }
        }
        // Puis on accroche chaque catégorie à son parent ; les autres sont des racines.
        // On parcourt du plus profond au plus haut (ids décroissants) pour que les enfants
        // soient complets avant d'être copiés dans leur parent.
        $racines = [];
        foreach (array_reverse(array_keys($noeuds)) as $id) {
            $parent = $noeuds[$id]['parent_id'];
            if ($parent !== null && isset($noeuds[$parent])) {
                array_unshift($noeuds[$parent]['enfants'], $noeuds[$id]);
            } else {
                array_unshift($racines, $noeuds[$id]);
            }
        }
        return $racines;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'parent_id' => $this->parentId,
            'calque' => $this->calque,
        ];
    }
    // COMMIT-FIN J1-EV2

    // COMMIT-DEBUT J2-EV4 · Categorie : création et modification validées côté serveur
    /** Vérifie les données d'une catégorie ; renvoie les erreurs par champ (vide si tout va bien). */
    public static function valider(array $donnees): array
    {
        $erreurs = [];
        $nom = trim((string) ($donnees['nom'] ?? ''));
        if ($nom === '' || mb_strlen($nom) > 80) {
            $erreurs['nom'] = 'Le nom est obligatoire (80 caractères au plus).';
        }
        $parentId = $donnees['parent_id'] ?? null;
        if ($parentId !== null && $parentId !== '') {
            if (self::lire((int) $parentId) === null) {
                $erreurs['parent_id'] = 'La catégorie parente n’existe pas.';
            }
        } elseif (!in_array($donnees['calque'] ?? '', self::CALQUES, true)) {
            $erreurs['calque'] = 'Choisissez un calque parmi les quatre.';
        }
        return $erreurs;
    }

    /** Crée une catégorie. Une sous-catégorie prend le calque de son parent (règle 3). */
    public static function creer(array $donnees): Categorie
    {
        $parentId = !empty($donnees['parent_id']) ? (int) $donnees['parent_id'] : null;
        $calque = $parentId !== null ? self::lire($parentId)->getCalque() : $donnees['calque'];
        $db = Database::getInstance();
        $db->executer(
            'INSERT INTO categorie (nom, parent_id, calque) VALUES (?, ?, ?)',
            [trim($donnees['nom']), $parentId, $calque]
        );
        return self::lire((int) $db->getPdo()->lastInsertId());
    }

    /**
     * Renomme la catégorie et la rattache à un calque. Le calque est recopié sur les
     * sous-catégories, pour que toutes les structures de la branche changent de calque ensemble.
     */
    public function modifier(string $nom, string $calque): void
    {
        $this->nom = trim($nom);
        if ($this->parentId !== null) {
            $calque = self::lire($this->parentId)->getCalque();
        }
        $this->calque = $calque;
        $db = Database::getInstance();
        $db->executer('UPDATE categorie SET nom = ?, calque = ? WHERE id = ?', [$this->nom, $this->calque, $this->id]);
        $db->executer('UPDATE categorie SET calque = ? WHERE parent_id = ?', [$this->calque, $this->id]);
    }

    /** Nombre de structures rangées dans la catégorie (affiché dans l'administration). */
    public function compterStructures(): int
    {
        return (int) Database::getInstance()
            ->executer('SELECT COUNT(*) FROM structure WHERE categorie_id = ?', [$this->id])
            ->fetchColumn();
    }
    // COMMIT-FIN J2-EV4
}
