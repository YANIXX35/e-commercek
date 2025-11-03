<?php
/**
 * Script de test simple pour vérifier PHPUnit
 * YANIXX STORE
 */

// Charger l'autoloader
require_once __DIR__ . '/vendor/autoload.php';

echo "🧪 Test PHPUnit - YANIXX STORE\n";
echo str_repeat("=", 50) . "\n";

// Vérifier que PHPUnit est chargé
if (class_exists('PHPUnit\Framework\TestCase')) {
    echo "✅ PHPUnit Framework chargé avec succès\n";
    echo "📦 Version: " . PHPUnit\Runner\Version::id() . "\n";
} else {
    echo "❌ PHPUnit Framework non trouvé\n";
    exit(1);
}

// Vérifier les classes de test
$testClasses = [
    'PHPUnit\Framework\TestCase',
    'PHPUnit\Framework\TestSuite',
    'PHPUnit\TextUI\TestRunner'
];

foreach ($testClasses as $class) {
    if (class_exists($class)) {
        echo "✅ $class disponible\n";
    } else {
        echo "❌ $class non disponible\n";
    }
}

// Test simple
class SimpleTest extends PHPUnit\Framework\TestCase
{
    public function testBasicTest()
    {
        $this->assertTrue(true, 'Test de base doit passer');
        $this->assertEquals(2 + 2, 4, 'Mathématiques de base');
    }

    public function testPHPUnitIntegration()
    {
        $this->assertTrue(class_exists('PHPUnit\Framework\TestCase'), 'PHPUnit doit être intégré');
    }
}

echo "\n🚀 Exécution du test simple...\n";

// Exécuter le test
$suite = new PHPUnit\Framework\TestSuite('SimpleTest');
$runner = new PHPUnit\TextUI\TestRunner();

try {
    $result = $runner->run($suite);

    if ($result->wasSuccessful()) {
        echo "✅ Tests exécutés avec succès!\n";
        echo "📊 Résultats: {$result->count()} test(s) passé(s)\n";
    } else {
        echo "❌ Tests échoués\n";
        foreach ($result->failures() as $failure) {
            echo "   - " . $failure->getTestName() . "\n";
        }
    }
} catch (Exception $e) {
    echo "❌ Erreur lors de l'exécution: " . $e->getMessage() . "\n";
}

echo "\n🎯 PHPUnit est prêt pour YANIXX STORE!\n";
echo "💡 Utilisation: php vendor/bin/phpunit\n";
echo "📋 Tests disponibles dans: tests/\n";
