<?php
// Database : connexion unique à MySQL (patron singleton).
// Propriétaire : Evan · rendu §5.1 et §5.5 (toutes les classes passent par Database::getInstance()).

// COMMIT-DEBUT J1-EV1 · Database : singleton PDO
class Database
{
    // L'unique instance, partagée par toute la requête.
    private static ?Database $instance = null;
    private PDO $pdo;

    // Constructeur privé : on ne peut pas faire « new Database() » ailleurs, donc une seule connexion.
    private function __construct()
    {
        $config = require dirname(__DIR__) . '/config.php';
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'] ?? 3306,
            $config['dbname'],
            $config['charset'] ?? 'utf8mb4'
        );
        $this->pdo = new PDO($dsn, $config['user'], $config['pass'], [
            // Une erreur SQL devient une exception : impossible de l'ignorer sans le voir.
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // Les lignes arrivent en tableau associatif : $ligne['nom'].
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Vraies requêtes préparées côté MySQL (protection contre l'injection SQL).
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    // Raccourci : prépare et exécute une requête avec ses paramètres, renvoie la requête exécutée.
    public function executer(string $sql, array $parametres = []): PDOStatement
    {
        $requete = $this->pdo->prepare($sql);
        $requete->execute($parametres);
        return $requete;
    }
}
// COMMIT-FIN J1-EV1
