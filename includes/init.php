<?php
// init.php : à inclure en tout premier dans chaque page et chaque script d'API.
// Propriétaire : Julian · socle commun (session, classes, liens, sécurité) · rendu §5.7

// COMMIT-DEBUT J1-JU1 · Socle : configuration, session sécurisée, autoload, url(), e(), CSRF, JSON
// ---------- Configuration ----------
define('RACINE', dirname(__DIR__));
if (!is_file(RACINE . '/config.php')) {
    http_response_code(500);
    exit('Configuration manquante : copiez config.exemple.php en config.php (voir README.md).');
}
$GLOBALS['config'] = require RACINE . '/config.php';

function config(string $cle, $defaut = null)
{
    return $GLOBALS['config'][$cle] ?? $defaut;
}

// En ligne, les erreurs PHP ne doivent jamais s'afficher (elles révèlent des chemins et du code).
$enDev = config('env', 'prod') === 'dev';
error_reporting(E_ALL);
ini_set('display_errors', $enDev ? '1' : '0');

// ---------- Chargement automatique des classes ----------
// « new Structure() » charge src/Structure.php au premier usage. Une classe pas encore écrite
// ne casse que la page qui s'en sert, pas tout le site.
spl_autoload_register(function (string $classe): void {
    $fichier = RACINE . '/src/' . basename($classe) . '.php';
    if (is_file($fichier)) {
        require $fichier;
    }
});

// ---------- Session sécurisée ----------
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') == 443;
ini_set('session.use_strict_mode', '1');     // refuse un identifiant de session inventé
ini_set('session.use_only_cookies', '1');    // jamais d'identifiant dans l'URL
session_set_cookie_params([
    'lifetime' => 0,
    'path' => (config('base_url') ?: '') . '/',
    'httponly' => true,                      // le JavaScript ne lit pas le cookie de session
    'samesite' => 'Lax',                     // le cookie n'est pas envoyé par un formulaire d'un autre site
    'secure' => $https,
]);
session_name('insideout');
session_start();
// Expiration après 2 heures sans activité.
if (isset($_SESSION['derniere_activite']) && time() - $_SESSION['derniere_activite'] > 7200) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['derniere_activite'] = time();

// ---------- Liens et affichage ----------
/** Adresse d'une page ou d'un fichier du site, qu'il soit dans un sous-dossier (local) ou à la racine (en ligne). */
function url(string $chemin = ''): string
{
    return rtrim((string) config('base_url', ''), '/') . '/' . ltrim($chemin, '/');
}

/** Échappe un texte avant de l'afficher dans le HTML (protection contre le XSS). */
function e(?string $texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ---------- Préférences du visiteur ----------
// Valeurs permises et valeurs par défaut (règle 1 : sans réponse, curieux et découverte).
const PREFERENCES = [
    'profil' => [['sportif', 'etudiant', 'curieux'], 'curieux'],
    'niveau' => [['decouverte', 'detaille'], 'decouverte'],
    'duree'  => [['courte', 'moyenne', 'longue'], null],
    'theme'  => [['clair', 'sombre'], null],
    'corps'  => [['homme', 'femme'], 'homme'],
];

/**
 * Une préférence du visiteur : d'abord celle demandée dans l'adresse (?profil=sportif),
 * puis celle gardée en session, sinon la valeur par défaut. Une valeur inconnue est ignorée.
 */
function preference(string $cle): ?string
{
    [$permises, $defaut] = PREFERENCES[$cle];
    foreach ([$_GET[$cle] ?? null, $_SESSION['prefs'][$cle] ?? null] as $valeur) {
        if (in_array($valeur, $permises, true)) {
            return $valeur;
        }
    }
    return $defaut;
}

// ---------- Jeton CSRF ----------
/** Jeton aléatoire gardé en session ; il est placé dans une balise <meta> et renvoyé par fetch. */
function jeton_csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Vrai si la requête porte le bon jeton (en-tête X-CSRF-Token ou champ « csrf »). */
function csrf_valide(): bool
{
    $recu = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? '');
    // hash_equals compare en temps constant : on ne peut pas deviner le jeton caractère par caractère.
    return is_string($recu) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $recu);
}

// ---------- Réponses JSON de l'API ----------
// Succès : {"ok": true, "data": …} ; erreur : {"ok": false, "erreur": "message lisible"} (rendu §5.6).
function repondre_json($donnees, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => true, 'data' => $donnees], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Comme repondre_json(), avec en-têtes de cache (éco-conception) : l'empreinte ETag du contenu
 * permet de répondre 304 sans corps si le navigateur a déjà la même version.
 * $portee « public » : réponse identique pour tous ; « private » : elle dépend de la session.
 */
function repondre_json_cache($donnees, int $dureeSecondes, string $portee = 'public'): void
{
    $corps = json_encode(['ok' => true, 'data' => $donnees], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $etag = '"' . md5($corps) . '"';
    // La session ajoute d'office des en-têtes « pas de cache » : on les retire ici.
    header_remove('Expires');
    header_remove('Pragma');
    header('Cache-Control: ' . $portee . ', max-age=' . $dureeSecondes . ', must-revalidate');
    header('ETag: ' . $etag);
    if (trim($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
        http_response_code(304);
        exit;
    }
    header('Content-Type: application/json; charset=utf-8');
    echo $corps;
    exit;
}

/** Erreur JSON ; $champs donne les erreurs par champ d'un formulaire. */
function erreur_json(string $message, int $code = 400, array $champs = []): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    $corps = ['ok' => false, 'erreur' => $message];
    if ($champs) {
        $corps['champs'] = $champs;
    }
    echo json_encode($corps, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Données envoyées par fetch en JSON (POST, PUT, DELETE) ; à défaut, celles d'un formulaire classique. */
function lire_json(): array
{
    $donnees = json_decode((string) file_get_contents('php://input'), true);
    return is_array($donnees) ? $donnees : $_POST;
}

/**
 * À appeler en tête de chaque script d'API : renvoie la méthode HTTP et refuse
 * toute requête qui modifie des données sans le jeton CSRF (403).
 */
function methode_api(): string
{
    $methode = $_SERVER['REQUEST_METHOD'];
    if (in_array($methode, ['POST', 'PUT', 'DELETE'], true) && !csrf_valide()) {
        erreur_json('Jeton de sécurité absent ou expiré. Rechargez la page.', 403);
    }
    return $methode;
}

// Une erreur imprévue ne doit jamais afficher de détail technique en ligne.
set_exception_handler(function (Throwable $erreur) use ($enDev): void {
    error_log((string) $erreur);
    $message = $enDev ? $erreur->getMessage() : 'Erreur interne. Réessayez plus tard.';
    if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/')) {
        erreur_json($message, 500);
    }
    http_response_code(500);
    echo '<p role="alert">' . e($message) . '</p>';
});
// COMMIT-FIN J1-JU1
// COMMIT-DEBUT J1-JU2 · Icônes SVG (sprite auto-hébergé)
/** Icône du sprite assets/svg/icones.svg (dessins d'après Material Symbols, trait 2 px, grille 24 px). Décorative : le texte voisin donne le sens. */
function icone(string $nom, string $classe = ''): string
{
    return '<svg class="icone ' . e($classe) . '" aria-hidden="true" focusable="false"><use href="'
        . e(url('assets/svg/icones.svg')) . '#' . e($nom) . '"></use></svg>';
}

/** Libellés de l'interface (onglet « Textes interface ») utilisés à plusieurs endroits. */
const LIBELLES = [
    'calque' => ['squelette' => 'Squelette', 'muscles' => 'Muscles', 'organes' => 'Organes', 'systeme_nerveux' => 'Système nerveux'],
    'profil' => ['sportif' => 'Sportif', 'etudiant' => 'Étudiant', 'curieux' => 'Curieux'],
    'niveau' => ['decouverte' => 'Découverte', 'detaille' => 'Détaillé'],
    'duree'  => ['courte' => '15 min', 'moyenne' => '30 min', 'longue' => '60 min'],
];

/** Pictogramme de chaque calque (jamais la couleur seule : couleur + libellé + pictogramme). */
const PICTOS_CALQUE = ['squelette' => 'os', 'muscles' => 'muscle', 'organes' => 'organe', 'systeme_nerveux' => 'nerf'];

/**
 * Badge de statut de la charte : couleur, pictogramme et libellé (règle 13).
 * Statuts de la base : publie, officiel, en_attente, refuse, accepte, signale, prive.
 */
function badge_statut(string $statut): string
{
    $statuts = [
        'publie' => ['valide', 'coche', 'Validé'],
        'accepte' => ['valide', 'coche', 'Validé'],
        'officiel' => ['valide', 'coche', 'Officiel'],
        'en_attente' => ['examiner', 'horloge', 'À examiner'],
        'signale' => ['signale', 'alerte', 'Signalé'],
        'refuse' => ['refuse', 'croix', 'Refusé'],
        'prive' => ['prive', 'cadenas', 'Privé'],
    ];
    [$classe, $picto, $libelle] = $statuts[$statut] ?? ['prive', 'info', $statut];
    return '<span class="badge badge--' . $classe . '">' . icone($picto) . e($libelle) . '</span>';
}
// COMMIT-FIN J1-JU2
// COMMIT-DEBUT J2-JU3 · Session : utilisateur connecté et contrôle des rôles
/** Identifiant de l'utilisateur connecté, ou null. */
function utilisateur_id(): ?int
{
    return isset($_SESSION['utilisateur']['id']) ? (int) $_SESSION['utilisateur']['id'] : null;
}

/**
 * Rôle relu en base à chaque appel sensible (rendu §5.7) : si un admin perd son rôle
 * ou si son compte est supprimé, l'accès est coupé tout de suite, sans attendre la déconnexion.
 */
function role_en_base(): ?string
{
    $id = utilisateur_id();
    if ($id === null) {
        return null;
    }
    $role = Database::getInstance()->executer('SELECT role FROM utilisateur WHERE id = ?', [$id])->fetchColumn();
    return $role === false ? null : $role;
}

/** API : 401 si personne n'est connecté. Renvoie l'identifiant. */
function exiger_connecte(): int
{
    if (role_en_base() === null) {
        erreur_json('Connectez-vous pour continuer.', 401);
    }
    return utilisateur_id();
}

/** API : 401 si personne n'est connecté, 403 si le compte n'est pas administrateur (règle 10). */
function exiger_admin(): int
{
    $role = role_en_base();
    if ($role === null) {
        erreur_json('Connectez-vous pour continuer.', 401);
    }
    if ($role !== 'admin') {
        erreur_json('Accès réservé à l’administration.', 403);
    }
    return utilisateur_id();
}

/** Pages : redirige vers la connexion (avec retour prévu), ou affiche 403 si le rôle ne suffit pas. */
function exiger_page(bool $admin = false): void
{
    $role = role_en_base();
    if ($role === null) {
        header('Location: ' . url('public/connexion.php?retour=' . urlencode($_SERVER['REQUEST_URI'] ?? '')));
        exit;
    }
    if ($admin && $role !== 'admin') {
        http_response_code(403);
        exit('Accès réservé à l’administration.');
    }
}

// COMMIT-FIN J2-JU3
// COMMIT-DEBUT J2-JU4 · Ouverture et fermeture de session, retour après connexion
/**
 * Connecte l'utilisateur : nouvel identifiant de session (contre la fixation de session),
 * identité et préférences du compte en session. Sans corps enregistré dans le compte, on garde
 * celui du navigateur.
 */
function ouvrir_session(Utilisateur $utilisateur): void
{
    session_regenerate_id(true);
    $_SESSION['utilisateur'] = [
        'id' => $utilisateur->getId(),
        'email' => $utilisateur->getEmail(),
        'role' => $utilisateur->getRole(),
    ];
    $_SESSION['prefs'] = $utilisateur->preferences() + ['corps' => $_SESSION['prefs']['corps'] ?? null];
}

/** Déconnecte : on oublie l'identité et on change d'identifiant de session ; les préférences restent. */
function fermer_session(): void
{
    unset($_SESSION['utilisateur']);
    session_regenerate_id(true);
}

/**
 * Page où revenir après la connexion (?retour=). Seule une adresse du site est acceptée :
 * sinon un lien piégé pourrait renvoyer vers un autre site après la connexion.
 */
function adresse_retour(string $defaut): string
{
    $retour = (string) ($_GET['retour'] ?? '');
    $base = url();
    if ($retour !== '' && str_starts_with($retour, $base) && !str_contains($retour, '//') && !str_contains($retour, '\\')) {
        return $retour;
    }
    return url($defaut);
}
// COMMIT-FIN J2-JU4