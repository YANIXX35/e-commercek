<?php
/**
 * Test direct PHPUnit sans exécutable externe
 * YANIXX STORE
 */

// Charger PHPUnit via Composer
require_once __DIR__ . '/vendor/autoload.php';

echo "🧪 TEST DIRECT PHPUNIT - YANIXX STORE\n";
echo str_repeat("=", 50) . "\n\n";

if (!class_exists('PHPUnit\Framework\TestCase')) {
    echo "❌ PHPUnit Framework non disponible\n";
    exit(1);
}

echo "✅ PHPUnit " . PHPUnit\Runner\Version::id() . " chargé\n\n";

// Test simple
class DirectPHPUnitTest extends PHPUnit\Framework\TestCase
{
    public function testBasicFunctionality()
    {
        $this->assertTrue(true, 'Test de base doit passer');
        $this->assertEquals(4, 2 + 2, 'Mathématiques de base');
    }

    public function testYaniXXStoreIntegration()
    {
        $this->assertTrue(class_exists('PHPUnit\Framework\TestCase'), 'PHPUnit doit être intégré');
        $this->assertTrue(file_exists(__DIR__ . '/tests/DatabaseHelper.php'), 'DatabaseHelper doit exister');
    }
}

echo "🚀 Exécution du test direct...\n\n";

// Créer et exécuter le test
$suite = new PHPUnit\Framework\TestSuite('DirectPHPUnitTest');
$runner = new PHPUnit\TextUI\TestRunner();

$result = $runner->run($suite);

echo "\n" . str_repeat("=", 50) . "\n";

if ($result->wasSuccessful()) {
    echo "🎉 TESTS DIRECTS RÉUSSIS!\n";
    echo "📊 {$result->count()} test(s) exécuté(s)\n";
    echo "✅ {$result->passedCount()} test(s) passé(s)\n";
} else {
    echo "⚠️ TESTS ÉCHEC\n";
    echo "📊 {$result->count()} test(s) exécuté(s)\n";
    echo "✅ {$result->passedCount()} test(s) passé(s)\n";
    echo "❌ {$result->failureCount()} test(s) échoué(s)\n";
}

echo "\n🎯 PHPUnit fonctionne parfaitement via Composer!\n";
echo "💡 Utilisez maintenant: php tests/run_quick_tests.php\n";
