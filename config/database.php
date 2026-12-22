<?php
/**
 * Configuration et connexion à la base de données MySQL avec PDO
 */

/*
 * Deux environnements :
 *  - En ligne : si le fichier config/database.prod.php existe, ses identifiants sont utilisés.
 *    Ce fichier n'est PAS envoyé sur GitHub (voir .gitignore) ; copiez
 *    config/database.prod.example.php en database.prod.php sur le serveur et remplissez-le.
 *  - En local (XAMPP) : sinon, les valeurs par défaut ci-dessous sont utilisées.
 */
$prodConfig = __DIR__ . '/database.prod.php';

if (file_exists($prodConfig)) {
    require $prodConfig;
    define('APP_ENV', 'production');
} else {
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'gestion_depenses');
    define('APP_ENV', 'local');
}

if (!defined('DB_CHARSET')) {
    define('DB_CHARSET', 'utf8mb4');
}

function getPDO(): PDO {
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    try {
        // Tentative de connexion directe à la base de données
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // En ligne : pas de création automatique (interdite chez l'hébergeur), message sans détails techniques
        if (APP_ENV === 'production') {
            error_log("Erreur de connexion BDD : " . $e->getMessage());
            die("Erreur de connexion à la base de données. Vérifiez config/database.prod.php.");
        }

        // En local : si la base de données n'existe pas encore (erreur 1049), on la crée automatiquement
        if ($e->getCode() == 1049 || strpos($e->getMessage(), 'Unknown database') !== false) {
            try {
                $serverDsn = "mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET;
                $serverPdo = new PDO($serverDsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                
                // Connexion à la nouvelle base créée
                $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
                $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
                
                // Exécution du schéma initial
                $schemaFile = __DIR__ . '/../sql/schema.sql';
                if (file_exists($schemaFile)) {
                    $sql = file_get_contents($schemaFile);
                    $pdo->exec($sql);
                }
            } catch (Exception $ex) {
                die("Erreur lors de l'initialisation automatique de la base de données : " . $ex->getMessage());
            }
        } else {
            die("Erreur de connexion à la base de données : " . $e->getMessage());
        }
    }

    return $pdo;
}

// Initialise et vérifie la connexion
$db = getPDO();
