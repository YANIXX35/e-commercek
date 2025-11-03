<?php
/**
 * Script d'exécution des tests rapides avec statistiques détaillées
 * YANIXX STORE - Version améliorée avec affichage SUCCESS/FAILED/WARNING
 */

echo "\n🚀 TESTS RAPIDES - YANIXX STORE\n";
echo str_repeat("=", 70) . "\n\n";

// Vérifier que PHPUnit est installé via Composer
$vendorPath = __DIR__ . '/../vendor';
if (!file_exists($vendorPath . '/autoload.php')) {
    echo "❌ PHPUnit n'est pas installé via Composer\n";
    echo "💡 Exécutez: composer install --dev\n";
    exit(1);
}

// Charger l'autoloader de Composer
require_once $vendorPath . '/autoload.php';

if (!class_exists('PHPUnit\Framework\TestCase')) {
    echo "❌ PHPUnit Framework non disponible via Composer\n";
    echo "💡 Vérifiez l'installation: composer install --dev\n";
    exit(1);
}

echo "✅ PHPUnit " . PHPUnit\Runner\Version::id() . " chargé via Composer\n";
echo "📊 Mode: Affichage détaillé SUCCESS/FAILED/WARNING\n\n";

// Configuration
$startTime = microtime(true);

// Statistiques globales
$globalStats = [
    'total' => 0,
    'success' => 0,
    'failed' => 0,
    'warning' => 0,
    'error' => 0,
    'skipped' => 0
];

// Tests à exécuter (nos 4 tests créés + tests existants)
$quickTests = [
    // Tests Unitaires
    __DIR__ . '/Unit/UtilityFunctionsTest.php' => '🧮 Fonctions utilitaires',
    __DIR__ . '/Unit/DatabaseTest.php' => '🗄️ Base de données',
    __DIR__ . '/Unit/ValidationTest.php' => '✅ Validation des données',

    // Tests Fonctionnels
    __DIR__ . '/Functional/ConnectionTest.php' => '🔐 Connexion utilisateur',
    __DIR__ . '/Functional/GuestCartTest.php' => '🛒 Panier invité',
    __DIR__ . '/Functional/NavigationTest.php' => '🧭 Navigation',
    __DIR__ . '/Functional/ProductDetailsTest.php' => '📋 Détails produit',

    // Tests d'intégration
    __DIR__ . '/Integration/IntegrationTest.php' => '🔗 Intégration complète',
    __DIR__ . '/Integration/UserFlowTest.php' => '👤 Flux utilisateur',
    __DIR__ . '/Integration/OrderProcessTest.php' => '📦 Processus de commande',

    // Tests de base de données
    __DIR__ . '/Database/SecurityTest.php' => '🛡️ Sécurité BD',
    __DIR__ . '/Database/SqlInjectionTest.php' => '💉 Injection SQL',
    __DIR__ . '/Database/SchemaTest.php' => '📐 Schéma BD'
];

echo "🧪 Exécution des tests rapides...\n";
echo str_repeat("-", 60) . "\n";

// Couleurs pour l'affichage
$colors = [
    'success' => '✅',
    'failed' => '❌',
    'warning' => '⚠️',
    'error' => '🔴',
    'info' => 'ℹ️',
    'skipped' => '⏭️'
];

foreach ($quickTests as $testFile => $description) {
    if (file_exists($testFile)) {
        echo "📋 {$description}\n";
        echo str_repeat(" ", 4) . str_repeat("-", 50) . "\n";

        try {
            // Inclure le fichier de test
            require_once $testFile;

            // Extraire le nom de la classe du fichier
            $className = basename($testFile, '.php');

            if (class_exists($className)) {
                // Créer une instance du test
                $testInstance = new $className();

                // Obtenir les méthodes de test (commençant par 'test')
                $methods = get_class_methods($className);
                $testMethods = array_filter($methods, function($method) {
                    return strpos($method, 'test') === 0;
                });

                if (!empty($testMethods)) {
                    $testSuite = new PHPUnit\Framework\TestSuite($className);
                    $runner = new PHPUnit\TextUI\TestRunner();

                    // Capturer la sortie
                    ob_start();
                    $result = $runner->run($testSuite, [], ['verbose' => false]);
                    $output = ob_get_clean();

                    // Analyser les résultats
                    $globalStats['total'] += $result->count();

                    if ($result->wasSuccessful()) {
                        $globalStats['success']++;
                        echo str_repeat(" ", 4) . "🎉 TOUS LES TESTS RÉUSSIS!\n";
                    } else {
                        if ($result->failureCount() > 0) {
                            $globalStats['failed']++;
                            echo str_repeat(" ", 4) . "❌ {$result->failureCount()} ÉCHECS\n";
                        }
                        if ($result->errorCount() > 0) {
                            $globalStats['error']++;
                            echo str_repeat(" ", 4) . "🔴 {$result->errorCount()} ERREURS\n";
                        }
                        if ($result->warningCount() > 0) {
                            $globalStats['warning']++;
                            echo str_repeat(" ", 4) . "⚠️ {$result->warningCount()} AVERTISSEMENTS\n";
                        }
                        if ($result->skippedCount() > 0) {
                            $globalStats['skipped']++;
                            echo str_repeat(" ", 4) . "⏭️ {$result->skippedCount()} IGNORÉS\n";
                        }
                    }

                    echo str_repeat(" ", 4) . "📊 Détails: {$result->count()} tests exécutés\n";

                    // Afficher les détails des échecs si nécessaire
                    if (!$result->wasSuccessful() && ($result->failureCount() > 0 || $result->errorCount() > 0)) {
                        echo str_repeat(" ", 4) . "📄 Raisons:\n";
                        foreach ($result->failures() as $failure) {
                            echo str_repeat(" ", 8) . "❌ " . $failure->getTestName() . "\n";
                        }
                        foreach ($result->errors() as $error) {
                            echo str_repeat(" ", 8) . "🔴 " . $error->getTestName() . "\n";
                        }
                    }
                } else {
                    $globalStats['warning']++;
                    echo str_repeat(" ", 4) . "⚠️ Aucune méthode de test trouvée\n";
                }
            } else {
                $globalStats['error']++;
                echo str_repeat(" ", 4) . "🔴 Classe {$className} non trouvée\n";
            }

        } catch (Exception $e) {
            $globalStats['error']++;
            echo str_repeat(" ", 4) . "🔴 EXCEPTION: " . $e->getMessage() . "\n";
        }

        echo "\n";
    } else {
        $globalStats['warning']++;
        echo "⚠️ Test manquant: {$description}\n";
        echo str_repeat(" ", 4) . "📁 Fichier attendu: {$testFile}\n\n";
    }
}

$endTime = microtime(true);
$duration = round($endTime - $startTime, 2);

// Affichage des statistiques finales
echo str_repeat("=", 70) . "\n";
echo "📊 RAPPORT FINAL DES TESTS\n";
echo str_repeat("=", 70) . "\n";

echo "⏱️ Durée totale: {$duration} secondes\n\n";

echo "📈 STATISTIQUES GLOBALES:\n";
echo str_repeat("-", 40) . "\n";
echo "🎯 Tests exécutés: {$globalStats['total']}\n";
echo "✅ Tests réussis: {$globalStats['success']}\n";
echo "❌ Tests échoués: {$globalStats['failed']}\n";
echo "🔴 Tests en erreur: {$globalStats['error']}\n";
echo "⚠️ Tests avec avertissements: {$globalStats['warning']}\n";
echo "⏭️ Tests ignorés: {$globalStats['skipped']}\n";

echo "\n📋 RÉSUMÉ PAR CATÉGORIE:\n";
echo str_repeat("-", 40) . "\n";

$categories = [
    'Unitaires' => ['🧮', '🗄️', '✅'],
    'Fonctionnels' => ['🔐', '🛒', '🧭', '📋'],
    'Intégration' => ['🔗', '👤', '📦'],
    'Base de données' => ['🛡️', '💉', '📐']
];

foreach ($categories as $category => $icons) {
    $categoryTests = array_filter($quickTests, function($testFile, $description) use ($icons) {
        return in_array(substr($description, 0, 3), $icons);
    }, ARRAY_FILTER_USE_BOTH);

    $categoryCount = count($categoryTests);
    $categoryExecuted = array_intersect_key($quickTests, $categoryTests);
    $categoryExecuted = count(array_filter($categoryExecuted, function($testFile) {
        return file_exists($testFile);
    }));

    echo "📂 {$category}: {$categoryExecuted}/{$categoryCount} disponibles\n";
}

// Évaluation finale
echo "\n🏆 ÉVALUATION FINALE:\n";
echo str_repeat("-", 40) . "\n";

$successRate = $globalStats['total'] > 0 ? round(($globalStats['success'] / $globalStats['total']) * 100, 1) : 0;

if ($globalStats['total'] === 0) {
    echo "⭕ AUCUN TEST EXÉCUTÉ\n";
    echo "💡 Vérifiez que les fichiers de test existent et sont valides\n";
    $exitCode = 1;
} elseif ($globalStats['failed'] === 0 && $globalStats['error'] === 0) {
    echo "🎉 PARFAIT! TOUS LES TESTS SONT RÉUSSIS\n";
    echo "📊 Taux de succès: {$successRate}%\n";
    echo "🎯 Système YANIXX STORE: FONCTIONNEL\n";
    $exitCode = 0;
} elseif ($globalStats['error'] > 0) {
    echo "🔴 PROBLÈMES CRITIQUES DÉTECTÉS\n";
    echo "📊 Taux de succès: {$successRate}%\n";
    echo "🔧 Des erreurs bloquantes nécessitent une intervention\n";
    $exitCode = 1;
} else {
    echo "⚠️ TESTS PARTIELLEMENT RÉUSSIS\n";
    echo "📊 Taux de succès: {$successRate}%\n";
    echo "🔧 {$globalStats['failed']} échecs à corriger\n";
    $exitCode = 1;
}

echo "\n💡 COMMANDES UTILES:\n";
echo "   php tests/run_full_tests.php          # Tests complets\n";
echo "   php vendor/bin/phpunit --coverage-html tests/coverage  # Couverture\n";
echo "   php vendor/bin/phpunit tests/Functional/ConnectionTest.php --verbose  # Test spécifique\n";

exit($exitCode);
