<?php
/**
 * Configuration de la base de données
 * Agence de Voyage - Projet Tuteuré B1
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'agence_voyage');
define('DB_USER', 'root');
define('DB_PASS', 'Rocks D. Xebec');
define('DB_CHARSET', 'utf8mb4');

// Configuration de l'application
define('APP_NAME', 'Agence Voyage Express');
define('APP_VERSION', '1.0');
define('DEVISE', 'FCFA');

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}
