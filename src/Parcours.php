<?php
// src/Parcours.php : parcours guidé (officiel ou proposé par un visiteur) et ses étapes.
// Propriétaire : Dorian · V5 (parcours guidé), V8 (création), A3 et A4 (admin) · règles 5, 6 et 9

class Parcours
{
    // COMMIT-DEBUT J2-DO2 · Parcours : lecture, tri selon le profil et la durée, visibilité
    public const STATUTS = ['officiel', 'prive', 'en_attente', 'publie', 'refuse'];
    /** Statuts visibles par tous ; les autres ne se montrent qu'à leur auteur. */
    public const STATUTS_PUBLICS = ['officiel', 'publie'];
    /** Durées du questionnaire, en minutes (maquettes : 15, 30 et 60 min). */
    public const MINUTES = ['courte' => 15, 'moyenne' => 30, 'longue' => 60];

    private int $id;
    private string $titre;
    private string $profilCible;
    private string $duree;
    private ?int $auteurId;
    private string $statut;
    private string $dateCreation;
    private string $dateMaj;
    private ?array $etapes = null;

    public function __construct(array $ligne)
    {
        $this->id = (int) $ligne['id'];
        $this->titre = $ligne['titre'];
        $this->profilCible = $ligne['profil_cible'];
        $this->duree = $ligne['duree'];
        $this->auteurId = $ligne['auteur_id'] !== null ? (int) $ligne['auteur_id'] : null;
        $this->statut = $ligne['statut'];
        $this->dateCreation = $ligne['date_creation'];
        $this->dateMaj = $ligne['date_maj'];
    }

    public function getId(): int { return $this->id; }
    public function getTitre(): string { return $this->titre; }
    public function getStatut(): string { return $this->statut; }
    public function getAuteurId(): ?int { return $this->auteurId; }

    /** Étapes lues une seule fois, à la demande. */
    public function etapes(): array
    {
        return $this->etapes ??= Etape::lireDuParcours($this->id);
    }

    public static function lire(int $id): ?Parcours
    {
        $ligne = Database::getInstance()->executer('SELECT * FROM parcours WHERE id = ?', [$id])->fetch();
        return $ligne ? new Parcours($ligne) : null;
    }

    /**
     * Parcours officiels et publiés, ceux du profil du visiteur en premier, puis ceux de sa durée
     * (V5 : « parcours du profil »). Les autres restent proposés après, pour laisser le choix.
     */
    public static function lireVisibles(string $profil, ?string $duree = null): array
    {
        $lignes = Database::getInstance()->executer(
            'SELECT * FROM parcours WHERE statut IN ("officiel", "publie")
             ORDER BY profil_cible = ? DESC, duree = ? DESC, statut = "officiel" DESC, titre',
            [$profil, $duree ?? '']
        )->fetchAll();
        return array_map(fn ($l) => new Parcours($l), $lignes);
    }

    /** Tous les parcours d'un auteur, quel que soit leur statut (Mon carnet). */
    public static function lireDe(int $auteurId): array
    {
        $lignes = Database::getInstance()->executer(
            'SELECT * FROM parcours WHERE auteur_id = ? ORDER BY date_maj DESC',
            [$auteurId]
        )->fetchAll();
        return array_map(fn ($l) => new Parcours($l), $lignes);
    }

    /** Règle 9 : un parcours non public n'est visible que par son auteur. */
    public function estVisiblePar(?int $utilisateurId): bool
    {
        return in_array($this->statut, self::STATUTS_PUBLICS, true)
            || ($utilisateurId !== null && $this->auteurId === $utilisateurId);
    }

    public function minutes(): int
    {
        return self::MINUTES[$this->duree];
    }

    public function toArray(): array
    {
        $etapes = array_map(fn (Etape $e) => $e->toArray(), $this->etapes());
        return [
            'id' => $this->id,
            'titre' => $this->titre,
            'profil_cible' => $this->profilCible,
            'duree' => $this->duree,
            'minutes' => $this->minutes(),
            'statut' => $this->statut,
            'officiel' => $this->statut === 'officiel',
            'date_maj' => $this->dateMaj,
            'nombre_etapes' => count($etapes),
            'etapes' => $etapes,
        ];
    }
    // COMMIT-FIN J2-DO2

    // COMMIT-DEBUT J3-DO3 · Parcours : les plus lancés (accueil « Parcours populaires »)
    /**
     * Parcours publics les plus lancés ces 30 derniers jours (table consultation, type « parcours »).
     * À égalité (ou sans aucune consultation, au début), les officiels passent en premier.
     */
    public static function lirePopulaires(int $limite = 3): array
    {
        $lignes = Database::getInstance()->executer(
            'SELECT p.*, COUNT(co.id) AS lancements
             FROM parcours p
             LEFT JOIN consultation co ON co.type = "parcours" AND co.cible = p.id
                  AND co.date_consultation >= NOW() - INTERVAL 30 DAY
             WHERE p.statut IN ("officiel", "publie")
             GROUP BY p.id
             ORDER BY lancements DESC, p.statut = "officiel" DESC, p.titre
             LIMIT ' . max(1, $limite)
        )->fetchAll();
        return array_map(fn ($l) => new Parcours($l), $lignes);
    }
    // COMMIT-FIN J3-DO3
}