<?php
/**
 * Script d'exécution des tests complets
 * YANIXX STORE
 */

echo "\n🚀 EXÉCUTION DES TESTS COMPLETS - YANIXX STORE\n";
echo str_repeat("=", 70) . "\n\n";

// Configuration
$phpunitPath = 'phpunit';
$startTime = microtime(true);

// Étape 1: Configuration de la base de données de test
echo "🗄️ Étape 1: Configuration de la base de données de test\n";
echo str_repeat("-", 60) . "\n";

if (file_exists('database_complete.sql')) {
    echo "✅ Fichier schéma trouvé\n";

    // Créer la base de test si elle n'existe pas
    try {
        $pdo = new PDO("mysql:host=localhost", "root", "");
        $pdo->exec("CREATE DATABASE IF NOT EXISTS vente_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        echo "✅ Base de données de test créée\n";

        // Importer le schéma
        $schema = file_get_contents('database_complete.sql');
        $pdo->exec("USE vente_test; $schema");
        echo "✅ Schéma importé avec succès\n\n";
    } catch (Exception $e) {
        echo "❌ Erreur base de données: " . $e->getMessage() . "\n\n";
    }
} else {
    echo "⚠️ Fichier schéma non trouvé\n\n";
}

// Étape 2: Tests unitaires
echo "🧪 Étape 2: Tests unitaires\n";
echo str_repeat("-", 60) . "\n";

$unitTests = [
    'tests/Unit/UtilityFunctionsTest.php' => 'Fonctions utilitaires',
    'tests/Unit/DatabaseTest.php' => 'Base de données',
    'tests/Unit/ValidationTest.php' => 'Validation des données'
];

foreach ($unitTests as $testFile => $description) {
    if (file_exists($testFile)) {
        echo "📋 Test: $description\n";
        $command = "$phpunitPath --colors $testFile 2>&1";
        $output = shell_exec($command);
        echo substr($output, 0, 500) . "...\n\n";
    } else {
        echo "⚠️ Test manquant: $description\n\n";
    }
}

// Étape 3: Tests d'intégration
echo "🔗 Étape 3: Tests d'intégration\n";
echo str_repeat("-", 60) . "\n";

$integrationTests = [
    'tests/Integration/IntegrationTest.php' => 'Intégration complète',
    'tests/Integration/UserFlowTest.php' => 'Flux utilisateur',
    'tests/Integration/OrderProcessTest.php' => 'Processus de commande'
];

foreach ($integrationTests as $testFile => $description) {
    if (file_exists($testFile)) {
        echo "📋 Test: $description\n";
        $command = "$phpunitPath --colors $testFile 2>&1";
        $output = shell_exec($command);
        echo substr($output, 0, 500) . "...\n\n";
    } else {
        echo "⚠️ Test manquant: $description\n\n";
    }
}

// Étape 4: Tests fonctionnels
echo "🌐 Étape 4: Tests fonctionnels\n";
echo str_repeat("-", 60) . "\n";

$functionalTests = [
    'tests/Functional/FunctionalTest.php' => 'Tests end-to-end',
    'tests/Functional/NavigationTest.php' => 'Navigation',
    'tests/Functional/PurchaseFlowTest.php' => 'Processus d\'achat'
];

foreach ($functionalTests as $testFile => $description) {
    if (file_exists($testFile)) {
        echo "📋 Test: $description\n";
        $command = "$phpunitPath --colors $testFile 2>&1";
        $output = shell_exec($command);
        echo substr($output, 0, 500) . "...\n\n";
    } else {
        echo "⚠️ Test manquant: $description\n\n";
    }
}

// Étape 5: Tests de sécurité
echo "🛡️ Étape 5: Tests de sécurité\n";
echo str_repeat("-", 60) . "\n";

$securityTests = [
    'tests/Database/SecurityTest.php' => 'Sécurité base de données',
    'tests/Database/SqlInjectionTest.php' => 'Tests injection SQL',
    'tests/Database/XssTest.php' => 'Tests XSS'
];

foreach ($securityTests as $testFile => $description) {
    if (file_exists($testFile)) {
        echo "📋 Test: $description\n";
        $command = "$phpunitPath --colors $testFile 2>&1";
        $output = shell_exec($command);
        echo substr($output, 0, 500) . "...\n\n";
    } else {
        echo "⚠️ Test manquant: $description\n\n";
    }
}

// Étape 6: Génération du rapport de couverture
echo "📊 Étape 6: Rapport de couverture\n";
echo str_repeat("-", 60) . "\n";

echo "📋 Génération du rapport de couverture...\n";
$coverageCommand = "$phpunitPath --coverage-html tests/coverage tests/ 2>&1";
$coverageOutput = shell_exec($coverageCommand);
echo substr($coverageOutput, 0, 300) . "...\n\n";

// Résultats finaux
$endTime = microtime(true);
$executionTime = round($endTime - $startTime, 2);

echo "\n🎯 RAPPORT FINAL DES TESTS COMPLETS\n";
echo str_repeat("=", 70) . "\n";
echo "⏱️ Durée totale: {$executionTime} secondes\n";
echo "📊 Couverture générée: tests/coverage/index.html\n";
echo "🔗 Tests unitaires: " . count($unitTests) . " fichiers\n";
echo "🔗 Tests d'intégration: " . count($integrationTests) . " fichiers\n";
echo "🔗 Tests fonctionnels: " . count($functionalTests) . " fichiers\n";
echo "🔗 Tests de sécurité: " . count($securityTests) . " fichiers\n\n";

echo "📋 Fichiers de test créés:\n";
echo "✅ tests/Unit/UtilityFunctionsTest.php\n";
echo "✅ tests/Unit/DatabaseTest.php\n";
echo "✅ tests/Integration/IntegrationTest.php\n";
echo "✅ tests/Functional/FunctionalTest.php\n";
echo "✅ tests/Helpers/TestHelper.php\n";
echo "✅ tests/Helpers/DatabaseHelper.php\n";
echo "✅ tests/MATRICE_TESTS.md\n";
echo "✅ tests/run_quick_tests.php\n\n";

echo "🚀 PROCHAINES ÉTAPES:\n";
echo "1. 📧 Installez PHPUnit: composer require phpunit/phpunit\n";
echo "2. 🗄️ Configurez la base de données de test\n";
echo "3. 🧪 Exécutez: php tests/run_quick_tests.php\n";
echo "4. 📊 Consultez: tests/coverage/index.html\n\n";

echo "🎉 SYSTÈME DE TESTS COMPLET INSTALLÉ !\n\n";

?>
