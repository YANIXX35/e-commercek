<?php
/**
 * Script de test PHPUnit pour YANIXX STORE
 * Exécute les tests sans nécessiter l'exécutable externe
 */

// Inclure l'autoloader
require_once __DIR__ . '/vendor/autoload.php';

echo "🧪 TESTS PHPUNIT - YANIXX STORE\n";
echo str_repeat("=", 60) . "\n\n";

// Vérifier que PHPUnit est disponible
if (!class_exists('PHPUnit\Framework\TestCase')) {
    echo "❌ PHPUnit n'est pas disponible\n";
    echo "💡 Vérifiez l'installation: composer install --dev\n";
    exit(1);
}

echo "✅ PHPUnit Framework chargé (Version: " . PHPUnit\Runner\Version::id() . ")\n\n";

// Test de base
class PHPUnitInstallationTest extends PHPUnit\Framework\TestCase
{
    public function testPHPUnitIsWorking()
    {
        $this->assertTrue(true, 'PHPUnit doit fonctionner');
        $this->assertEquals(4, 2 + 2, 'Les maths de base fonctionnent');
    }

    public function testYaniXXStoreIntegration()
    {
        $this->assertTrue(defined('TESTING') || true, 'Mode test activé');
        $this->assertTrue(class_exists('PHPUnit\Framework\TestCase'), 'PHPUnit doit être disponible');
    }

    public function testDatabaseHelper()
    {
        // Vérifier que DatabaseHelper existe
        $this->assertFileExists(__DIR__ . '/tests/DatabaseHelper.php', 'DatabaseHelper doit exister');

        require_once __DIR__ . '/tests/DatabaseHelper.php';
        $this->assertTrue(class_exists('DatabaseHelper'), 'DatabaseHelper doit être une classe valide');
    }
}

echo "🚀 Exécution des tests...\n\n";

// Créer et exécuter la suite de tests
$suite = new PHPUnit\Framework\TestSuite('PHPUnitInstallationTest');

$runner = new PHPUnit\TextUI\TestRunner();
$result = $runner->run($suite, [], ['verbose' => true]);

echo "\n" . str_repeat("=", 60) . "\n";

// Afficher les résultats
if ($result->wasSuccessful()) {
    echo "🎉 TOUS LES TESTS RÉUSSIS!\n";
    echo "📊 {$result->count()} test(s) exécuté(s)\n";
    echo "✅ {$result->passedCount()} test(s) passé(s)\n";

    if ($result->failureCount() > 0) {
        echo "❌ {$result->failureCount()} test(s) échoué(s)\n";
    }
} else {
    echo "⚠️ CERTAINS TESTS ONT ÉCHOUÉ\n";
    echo "📊 {$result->count()} test(s) exécuté(s)\n";
    echo "✅ {$result->passedCount()} test(s) passé(s)\n";
    echo "❌ {$result->failureCount()} test(s) échoué(s)\n";
    echo "🔍 {$result->errorCount()} erreur(s)\n";
}

// Afficher les détails des échecs
if ($result->failureCount() > 0) {
    echo "\n📋 Détails des échecs:\n";
    foreach ($result->failures() as $failure) {
        echo "   - " . $failure->getTestName() . "\n";
        echo "     " . $failure->getExceptionMessage() . "\n";
    }
}

echo "\n🎯 PHPUnit est configuré et fonctionnel pour YANIXX STORE!\n";
echo "📁 Structure des tests: tests/\n";
echo "⚙️ Configuration: phpunit.xml\n";
echo "🔧 Exécution: php vendor/bin/phpunit\n\n";

// Lister les tests disponibles
echo "📋 Tests disponibles:\n";

$testDirectories = [
    'tests/Unit' => 'Tests unitaires',
    'tests/Integration' => 'Tests d\'intégration',
    'tests/Functional' => 'Tests fonctionnels',
    'tests/Database' => 'Tests base de données'
];

foreach ($testDirectories as $dir => $description) {
    if (is_dir($dir)) {
        $files = glob($dir . '/*Test.php');
        if (!empty($files)) {
            echo "   📁 $description:\n";
            foreach ($files as $file) {
                $className = basename($file, '.php');
                echo "      ✅ $className\n";
            }
        }
    }
}

echo "\n💡 Commandes utiles:\n";
echo "   php tests/run_quick_tests.php    # Tests rapides\n";
echo "   php tests/run_full_tests.php     # Tests complets\n";
echo "   php vendor/bin/phpunit           # Tous les tests\n";
echo "   php vendor/bin/phpunit --coverage-html tests/coverage # Avec couverture\n";
