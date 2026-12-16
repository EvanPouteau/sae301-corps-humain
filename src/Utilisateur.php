<?php
// src/Utilisateur.php : compte d'un visiteur ou d'un administrateur.
// Propriétaire : Julian · V7 (compte et carnet), V1 (préférences), A1 à A6 (rôle admin) · règles 10 et 11 · rendu §5.7

class Utilisateur
{
    // COMMIT-DEBUT J2-JU3 · Utilisateur : inscription, connexion, rôles et préférences
    public const ROLES = ['visiteur', 'admin'];
    /** Préférences gardées dans la table utilisateur. */
    public const CHAMPS_PREFERENCES = ['profil', 'niveau', 'duree', 'theme', 'corps'];
    /** Le site dit « homme / femme » (session, prefs.js) ; la base dit « masculin / feminin » (colonne corps). */
    private const CORPS_EN_BASE = ['homme' => 'masculin', 'femme' => 'feminin'];

    private int $id;
    private string $email;
    private string $motDePasse;
    private string $role;
    private string $profil;
    private string $niveau;
    private ?string $duree;
    private ?string $theme;
    private ?string $corps;
    private string $dateInscription;

    public function __construct(array $ligne)
    {
        $this->id = (int) $ligne['id'];
        $this->email = $ligne['email'];
        $this->motDePasse = $ligne['mot_de_passe'];
        $this->role = $ligne['role'];
        $this->profil = $ligne['profil'];
        $this->niveau = $ligne['niveau'];
        $this->duree = $ligne['duree'];
        $this->theme = $ligne['theme'];
        $this->corps = array_search($ligne['corps'] ?? null, self::CORPS_EN_BASE, true) ?: null;
        $this->dateInscription = $ligne['date_inscription'];
    }

    public function getId(): int { return $this->id; }
    public function getEmail(): string { return $this->email; }
    public function getRole(): string { return $this->role; }
    public function estAdmin(): bool { return $this->role === 'admin'; }

    public static function lire(int $id): ?Utilisateur
    {
        $ligne = Database::getInstance()->executer('SELECT * FROM utilisateur WHERE id = ?', [$id])->fetch();
        return $ligne ? new Utilisateur($ligne) : null;
    }

    /** Les e-mails sont rangés en minuscules (règle 11) : la recherche aussi. */
    public static function lireParEmail(string $email): ?Utilisateur
    {
        $ligne = Database::getInstance()
            ->executer('SELECT * FROM utilisateur WHERE email = ?', [self::normaliserEmail($email)])
            ->fetch();
        return $ligne ? new Utilisateur($ligne) : null;
    }

    public static function normaliserEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /**
     * Erreurs d'inscription, champ par champ (rendu §5.7) : e-mail valide et libre,
     * mot de passe de 8 à 72 caractères (72 : au-delà, bcrypt ignore la fin).
     */
    public static function validerInscription(string $email, string $motDePasse): array
    {
        $erreurs = [];
        $email = self::normaliserEmail($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            $erreurs['email'] = 'Saisissez une adresse e-mail valide, par exemple nom@exemple.fr.';
        } elseif (self::lireParEmail($email) !== null) {
            $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
        if (strlen($motDePasse) < 8) {
            $erreurs['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif (strlen($motDePasse) > 72) {
            $erreurs['mot_de_passe'] = 'Le mot de passe doit contenir au plus 72 caractères.';
        }
        return $erreurs;
    }

    /**
     * Crée un compte visiteur (jamais admin depuis le site) avec les préférences déjà choisies.
     * Le mot de passe n'est stocké que haché (règle 11).
     */
    public static function inscrire(string $email, string $motDePasse, array $preferences = []): Utilisateur
    {
        $prefs = self::filtrerPreferences($preferences);
        $db = Database::getInstance();
        $db->executer(
            'INSERT INTO utilisateur (email, mot_de_passe, role, profil, niveau, duree, theme, corps, date_inscription)
             VALUES (?, ?, "visiteur", ?, ?, ?, ?, ?, NOW())',
            [
                self::normaliserEmail($email),
                password_hash($motDePasse, PASSWORD_DEFAULT),
                $prefs['profil'] ?? 'curieux',
                $prefs['niveau'] ?? 'decouverte',
                $prefs['duree'] ?? null,
                $prefs['theme'] ?? null,
                self::CORPS_EN_BASE[$prefs['corps'] ?? ''] ?? null,
            ]
        );
        return self::lire((int) $db->getPdo()->lastInsertId());
    }

    /**
     * Vérifie l'e-mail et le mot de passe. Renvoie null dans les deux cas d'échec :
     * l'appelant affiche un message unique, sans dire lequel des deux est faux.
     */
    public static function connecter(string $email, string $motDePasse): ?Utilisateur
    {
        $utilisateur = self::lireParEmail($email);
        if ($utilisateur === null || !password_verify($motDePasse, $utilisateur->motDePasse)) {
            return null;
        }
        // Si PHP adopte un algorithme plus sûr, le hachage est mis à jour à la connexion.
        if (password_needs_rehash($utilisateur->motDePasse, PASSWORD_DEFAULT)) {
            Database::getInstance()->executer(
                'UPDATE utilisateur SET mot_de_passe = ? WHERE id = ?',
                [password_hash($motDePasse, PASSWORD_DEFAULT), $utilisateur->id]
            );
        }
        return $utilisateur;
    }

    /** Préférences du compte, au format de la session et de prefs.js. Sans corps choisi, le corps du navigateur reste. */
    public function preferences(): array
    {
        $prefs = ['profil' => $this->profil, 'niveau' => $this->niveau, 'duree' => $this->duree, 'theme' => $this->theme];
        return $this->corps !== null ? $prefs + ['corps' => $this->corps] : $prefs;
    }

    /** Enregistre les préférences valides ; les valeurs inconnues sont ignorées (les ENUM les refuseraient). */
    public function enregistrerPreferences(array $preferences): void
    {
        $prefs = self::filtrerPreferences($preferences);
        if (!$prefs) {
            return;
        }
        $colonnes = implode(', ', array_map(fn ($c) => $c . ' = ?', array_keys($prefs)));
        $valeurs = array_map(fn ($c, $v) => $c === 'corps' ? self::CORPS_EN_BASE[$v] : $v, array_keys($prefs), array_values($prefs));
        Database::getInstance()->executer(
            'UPDATE utilisateur SET ' . $colonnes . ' WHERE id = ?',
            [...$valeurs, $this->id]
        );
        foreach ($prefs as $cle => $valeur) {
            $this->$cle = $valeur;
        }
    }

    /** Ne garde que les préférences connues et permises (liste de init.php) ; « null » efface durée et thème. */
    private static function filtrerPreferences(array $preferences): array
    {
        $propres = [];
        foreach (self::CHAMPS_PREFERENCES as $cle) {
            if (!array_key_exists($cle, $preferences)) {
                continue;
            }
            [$permises, $defaut] = PREFERENCES[$cle];
            $valeur = $preferences[$cle];
            if (in_array($valeur, $permises, true) || ($valeur === null && $defaut === null)) {
                $propres[$cle] = $valeur;
            }
        }
        return $propres;
    }

    /** Ce que l'API renvoie : jamais le mot de passe haché. */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'role' => $this->role,
            'date_inscription' => $this->dateInscription,
        ] + $this->preferences();
    }
    // COMMIT-FIN J2-JU3
    // COMMIT-DEBUT J3-JU5 · Utilisateur : suppression du compte
    /**
     * Supprime le compte. Les favoris partent avec lui (clé étrangère en cascade) ; les signalements
     * restent, sans auteur. Ses parcours non publiés sont supprimés ; ses parcours publiés restent
     * en ligne sans auteur (rendu §5.5 : « un parcours publié reste quand le compte est supprimé »).
     */
    public function supprimer(): void
    {
        $pdo = Database::getInstance()->getPdo();
        $pdo->beginTransaction();
        try {
            Database::getInstance()->executer('DELETE FROM parcours WHERE auteur_id = ? AND statut <> "publie"', [$this->id]);
            Database::getInstance()->executer('DELETE FROM utilisateur WHERE id = ?', [$this->id]);
            $pdo->commit();
        } catch (Throwable $erreur) {
            $pdo->rollBack();
            throw $erreur;
        }
    }
    // COMMIT-FIN J3-JU5
}

