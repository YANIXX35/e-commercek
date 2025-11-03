<?php
/**
 * Bootstrap PHPUnit pour YANIXX STORE
 */

// Charger l'autoloader de Composer
require_once __DIR__ . '/vendor/autoload.php';

// Charger la configuration de la base de données
require_once __DIR__ . '/config.php';

// Configuration des tests
define('TESTING', true);

// Fonction helper pour les tests
function testDatabaseConnection() {
    try {
        global $pdo;
        if (!$pdo) {
            $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        }
        return $pdo;
    } catch (PDOException $e) {
        echo "Erreur de connexion à la base de test: " . $e->getMessage() . "\n";
        return false;
    }
}

// Configuration des logs de test
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/tests/logs/phpunit.log');

// Afficher les informations de démarrage
echo "\n🧪 Démarrage des tests PHPUnit pour YANIXX STORE\n";
echo "📁 Répertoire de test: " . __DIR__ . "/tests\n";
echo "⚙️ Configuration: phpunit.xml\n";
echo "📊 Couverture: activée\n\n";
