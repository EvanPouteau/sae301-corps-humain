<?php
// src/Signalement.php : erreur signalée par un visiteur sur une fiche, puis traitée par l'admin.
// Propriétaire : Dorian · V9 (signaler une erreur), A5 (modération des signalements) · règle 7

class Signalement
{
    // COMMIT-DEBUT J3-DO4 · Signalement : création, liste de l'auteur, acceptation et refus
    public const CHAMPS = ['description_courte', 'description_detaillee', 'role', 'position', 'note'];
    public const STATUTS = ['en_attente', 'accepte', 'refuse'];
    public const LONGUEUR_MAX = 500;
    /** Libellés de la maquette « Signaler une erreur » (partie concernée). */
    public const LIBELLES_CHAMPS = [
        'description_courte' => 'Description',
        'description_detaillee' => 'Description détaillée',
        'role' => 'Rôle',
        'position' => 'Position',
        'note' => 'Note du profil',
    ];

    private int $id;
    private ?int $utilisateurId;
    private int $structureId;
    private string $champ;
    private ?string $profil;
    private ?string $texteActuel;
    private string $correction;
    private ?string $source;
    private string $statut;
    private string $dateCreation;
    private string $structureNom;
    private ?string $auteurEmail;

    public function __construct(array $ligne)
    {
        $this->id = (int) $ligne['id'];
        $this->utilisateurId = $ligne['utilisateur_id'] !== null ? (int) $ligne['utilisateur_id'] : null;
        $this->structureId = (int) $ligne['structure_id'];
        $this->champ = $ligne['champ'];
        $this->profil = $ligne['profil'];
        $this->texteActuel = $ligne['texte_actuel'];
        $this->correction = $ligne['correction'];
        $this->source = $ligne['source'];
        $this->statut = $ligne['statut'];
        $this->dateCreation = $ligne['date_creation'];
        $this->structureNom = $ligne['structure_nom'] ?? '';
        $this->auteurEmail = $ligne['auteur_email'] ?? null;
    }

    public function getId(): int { return $this->id; }
    public function getStatut(): string { return $this->statut; }
    public function getStructureId(): int { return $this->structureId; }

    private const SELECT = 'SELECT sg.*, s.nom AS structure_nom, u.email AS auteur_email
                            FROM signalement sg
                            JOIN structure s ON s.id = sg.structure_id
                            LEFT JOIN utilisateur u ON u.id = sg.utilisateur_id';

    public static function lire(int $id): ?Signalement
    {
        $ligne = Database::getInstance()->executer(self::SELECT . ' WHERE sg.id = ?', [$id])->fetch();
        return $ligne ? new Signalement($ligne) : null;
    }

    /** Signalements d'un utilisateur (Mon carnet), les plus récents en premier. */
    public static function lireDe(int $utilisateurId): array
    {
        $lignes = Database::getInstance()
            ->executer(self::SELECT . ' WHERE sg.utilisateur_id = ? ORDER BY sg.date_creation DESC', [$utilisateurId])
            ->fetchAll();
        return array_map(fn ($l) => new Signalement($l), $lignes);
    }

    /** File de la modération (A5) : un statut donné, ou tous, les plus anciens en premier. */
    public static function lireTous(?string $statut = null): array
    {
        $sql = self::SELECT . ($statut !== null ? ' WHERE sg.statut = ?' : '') . ' ORDER BY sg.date_creation';
        $lignes = Database::getInstance()->executer($sql, $statut !== null ? [$statut] : [])->fetchAll();
        return array_map(fn ($l) => new Signalement($l), $lignes);
    }

    /** Erreurs de saisie par champ (vide si tout va bien). */
    public static function valider(array $d): array
    {
        $erreurs = [];
        if (!in_array($d['champ'] ?? '', self::CHAMPS, true)) {
            $erreurs['champ'] = 'Choisissez la partie concernée.';
        }
        $correction = trim((string) ($d['correction'] ?? ''));
        if ($correction === '') {
            $erreurs['correction'] = 'Décrivez la correction proposée.';
        } elseif (mb_strlen($correction) > self::LONGUEUR_MAX) {
            $erreurs['correction'] = 'La correction fait ' . self::LONGUEUR_MAX . ' caractères au plus.';
        }
        if (mb_strlen(trim((string) ($d['source'] ?? ''))) > 255) {
            $erreurs['source'] = 'La source fait 255 caractères au plus.';
        }
        return $erreurs;
    }

    /**
     * Enregistre un signalement « en attente ». Le texte actuel est relu dans la fiche par le serveur
     * (on ne fait pas confiance à celui envoyé par le navigateur). Pour une note, le profil est
     * celui du visiteur.
     */
    public static function creer(int $utilisateurId, Structure $structure, array $d, string $profil): Signalement
    {
        $champ = $d['champ'];
        if ($champ === 'note') {
            $note = NoteProfil::lirePour($structure->getId(), $profil);
            $texteActuel = $note?->getTexte();
        } else {
            $texteActuel = $structure->toArray()[$champ];
            $profil = null;
        }
        $source = trim((string) ($d['source'] ?? ''));
        $db = Database::getInstance();
        $db->executer(
            'INSERT INTO signalement (utilisateur_id, structure_id, champ, profil, texte_actuel, correction, source, statut, date_creation)
             VALUES (?, ?, ?, ?, ?, ?, ?, "en_attente", NOW())',
            [$utilisateurId, $structure->getId(), $champ, $profil, $texteActuel, trim((string) $d['correction']), $source !== '' ? $source : null]
        );
        return self::lire((int) $db->getPdo()->lastInsertId());
    }

    /**
     * Règle 7 : accepter applique la correction à la fiche, puis passe le signalement à « accepté ».
     * Renvoie les erreurs si la correction ne tient pas dans la fiche (ex. description de plus de
     * 300 caractères) : l'admin passe alors par « Éditer la fiche ».
     */
    public function accepter(): array
    {
        $structure = Structure::lire($this->structureId);
        if ($this->champ === 'note') {
            NoteProfil::enregistrer($this->structureId, $this->profil ?? 'curieux', $this->correction);
        } else {
            $donnees = [$this->champ => $this->correction] + $structure->toArray();
            $erreurs = Structure::valider($donnees, $structure->getId());
            if ($erreurs) {
                return $erreurs;
            }
            $structure->modifier($donnees);
        }
        $this->changerStatut('accepte');
        return [];
    }

    public function refuser(): void
    {
        $this->changerStatut('refuse');
    }

    private function changerStatut(string $statut): void
    {
        Database::getInstance()->executer('UPDATE signalement SET statut = ? WHERE id = ?', [$statut, $this->id]);
        $this->statut = $statut;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'structure_id' => $this->structureId,
            'structure' => $this->structureNom,
            'champ' => $this->champ,
            'champ_libelle' => self::LIBELLES_CHAMPS[$this->champ],
            'profil' => $this->profil,
            'texte_actuel' => $this->texteActuel,
            'correction' => $this->correction,
            'source' => $this->source,
            'statut' => $this->statut,
            'date_creation' => $this->dateCreation,
            'auteur' => $this->auteurEmail,
        ];
    }
    // COMMIT-FIN J3-DO4
}