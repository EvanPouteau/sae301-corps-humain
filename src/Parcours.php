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
        // COMMIT-DEBUT J4-DO5 · Parcours : création, modification, proposition au public, suppression
    public const LONGUEUR_COMMENTAIRE = 300;

    /**
     * Vérifie un parcours envoyé par le formulaire : titre, profil, durée et au moins deux étapes
     * (règle 5) sur des structures qui existent. Renvoie les erreurs par champ.
     */
    public static function valider(array $d): array
    {
        $erreurs = [];
        $titre = trim((string) ($d['titre'] ?? ''));
        if ($titre === '' || mb_strlen($titre) > 120) {
            $erreurs['titre'] = 'Le titre est obligatoire (120 caractères au plus).';
        }
        if (!in_array($d['profil_cible'] ?? '', NoteProfil::PROFILS, true)) {
            $erreurs['profil_cible'] = 'Choisissez le profil cible.';
        }
        if (!array_key_exists($d['duree'] ?? '', self::MINUTES)) {
            $erreurs['duree'] = 'Choisissez une durée.';
        }
        $etapes = is_array($d['etapes'] ?? null) ? $d['etapes'] : [];
        if (count($etapes) < 2) {
            $erreurs['etapes'] = 'Un parcours doit compter au moins deux étapes.';
        }
        foreach ($etapes as $etape) {
            if (Structure::lire((int) ($etape['structure_id'] ?? 0)) === null) {
                $erreurs['etapes'] = 'Une étape porte sur une structure qui n’existe pas.';
            } elseif (mb_strlen(trim((string) ($etape['commentaire'] ?? ''))) > self::LONGUEUR_COMMENTAIRE) {
                $erreurs['etapes'] = 'Un commentaire d’étape fait ' . self::LONGUEUR_COMMENTAIRE . ' caractères au plus.';
            }
        }
        return $erreurs;
    }

    /**
     * Crée un parcours et ses étapes. Un visiteur crée un parcours privé (règle 6), ou « en attente »
     * s'il le propose tout de suite ; l'admin crée des parcours officiels, sans auteur (règle 5).
     */
    public static function creer(?int $auteurId, array $d, string $statut): Parcours
    {
        $db = Database::getInstance();
        $db->getPdo()->beginTransaction();
        try {
            $db->executer(
                'INSERT INTO parcours (titre, profil_cible, duree, auteur_id, statut, date_creation, date_maj)
                 VALUES (?, ?, ?, ?, ?, NOW(), NOW())',
                [trim($d['titre']), $d['profil_cible'], $d['duree'], $auteurId, $statut]
            );
            $parcours = self::lire((int) $db->getPdo()->lastInsertId());
            $parcours->remplacerEtapes($d['etapes']);
            $db->getPdo()->commit();
        } catch (Throwable $erreur) {
            $db->getPdo()->rollBack();
            throw $erreur;
        }
        return $parcours;
    }

    /**
     * Modifie titre, profil, durée et étapes. Si l'auteur modifie un parcours déjà publié,
     * il repasse « en attente » : l'admin doit le relire avant qu'il redevienne public (règle 6).
     */
    public function modifier(array $d, bool $parAdmin = false): void
    {
        $statut = $this->statut;
        if (!$parAdmin && $statut === 'publie') {
            $statut = 'en_attente';
        }
        $db = Database::getInstance();
        $db->getPdo()->beginTransaction();
        try {
            $db->executer(
                'UPDATE parcours SET titre = ?, profil_cible = ?, duree = ?, statut = ?, date_maj = NOW() WHERE id = ?',
                [trim($d['titre']), $d['profil_cible'], $d['duree'], $statut, $this->id]
            );
            $this->remplacerEtapes($d['etapes']);
            $db->getPdo()->commit();
        } catch (Throwable $erreur) {
            $db->getPdo()->rollBack();
            throw $erreur;
        }
        $this->statut = $statut;
        $this->etapes = null;
    }

    /** « Proposer au public » : un parcours privé ou refusé passe en attente de validation (règle 6). */
    public function proposer(): bool
    {
        if (!in_array($this->statut, ['prive', 'refuse'], true)) {
            return false;
        }
        $this->changerStatut('en_attente');
        return true;
    }

    /** Change le statut (proposition par l'auteur, décision de la modération). */
    public function changerStatut(string $statut): void
    {
        Database::getInstance()->executer(
            'UPDATE parcours SET statut = ?, date_maj = NOW() WHERE id = ?',
            [$statut, $this->id]
        );
        $this->statut = $statut;
    }

    /** Supprime le parcours ; ses étapes partent avec lui (composition, clé étrangère en cascade). */
    public function supprimer(): void
    {
        Database::getInstance()->executer('DELETE FROM parcours WHERE id = ?', [$this->id]);
    }

    /** Parcours de certains statuts (officiels pour l'admin, en attente pour la modération). */
    public static function lireParStatut(array $statuts): array
    {
        $marques = implode(', ', array_fill(0, count($statuts), '?'));
        $lignes = Database::getInstance()->executer(
            'SELECT * FROM parcours WHERE statut IN (' . $marques . ') ORDER BY date_maj',
            array_values($statuts)
        )->fetchAll();
        return array_map(fn ($l) => new Parcours($l), $lignes);
    }

    /** Les étapes sont réécrites dans l'ordre reçu : l'ordre 1, 2, 3… reste unique (règle 5). */
    private function remplacerEtapes(array $etapes): void
    {
        $db = Database::getInstance();
        $db->executer('DELETE FROM etape WHERE parcours_id = ?', [$this->id]);
        foreach (array_values($etapes) as $i => $etape) {
            $commentaire = trim((string) ($etape['commentaire'] ?? ''));
            $db->executer(
                'INSERT INTO etape (parcours_id, structure_id, ordre, commentaire) VALUES (?, ?, ?, ?)',
                [$this->id, (int) $etape['structure_id'], $i + 1, $commentaire !== '' ? $commentaire : null]
            );
        }
    }
    // COMMIT-FIN J4-DO5
}