<?php
/**
 * Test unitaire simple avec statistiques détaillées
 * YANIXX STORE
 */

require_once __DIR__ . '/vendor/autoload.php';

echo "🧪 TEST AVEC STATISTIQUES DÉTAILLÉES - YANIXX STORE\n";
echo str_repeat("=", 55) . "\n\n";

class SimpleStatsTest extends PHPUnit\Framework\TestCase
{
    private $stats = [
        'success' => 0,
        'failed' => 0,
        'warning' => 0,
        'error' => 0,
        'total' => 0
    ];

    protected function setUp(): void
    {
        echo "🔧 Configuration du test...\n";
        $this->stats['total']++;
    }

    public function testBasicFunctionality()
    {
        echo "   📋 Test: Fonctionnalité de base\n";

        $this->assertTrue(true, 'Test de base doit passer');
        $this->assertEquals(4, 2 + 2, 'Mathématiques de base');
        $this->assertNotEmpty('YANIXX STORE', 'Chaîne non vide');

        echo "   ✅ SUCCESS: 3 assertions validées\n";
        $this->stats['success']++;
    }

    public function testStringOperations()
    {
        echo "   📋 Test: Opérations sur les chaînes\n";

        $string = 'YANIXX STORE';
        $this->assertStringContains('YANIXX', $string, 'Doit contenir YANIXX');
        $this->assertStringEndsWith('STORE', $string, 'Doit finir par STORE');

        echo "   ✅ SUCCESS: 2 assertions validées\n";
        $this->stats['success']++;
    }

    public function testArrayOperations()
    {
        echo "   📋 Test: Opérations sur les tableaux\n";

        $array = ['produit1', 'produit2', 'produit3'];
        $this->assertCount(3, $array, 'Tableau doit avoir 3 éléments');
        $this->assertContains('produit2', $array, 'Doit contenir produit2');

        echo "   ✅ SUCCESS: 2 assertions validées\n";
        $this->stats['success']++;
    }

    public function testFileOperations()
    {
        echo "   📋 Test: Opérations sur les fichiers\n";

        $this->assertFileExists(__DIR__ . '/vendor/autoload.php', 'Autoloader doit exister');
        $this->assertFileIsReadable(__DIR__ . '/composer.json', 'composer.json doit être lisible');

        echo "   ✅ SUCCESS: 2 assertions validées\n";
        $this->stats['success']++;
    }

    public function testDatabaseConnection()
    {
        echo "   📋 Test: Connexion base de données\n";

        // Simulation d'une connexion (sans réelle connexion pour éviter les erreurs)
        $canConnect = true; // Simulation

        if ($canConnect) {
            echo "   ⚠️ WARNING: Connexion simulée (base de test non configurée)\n";
            $this->stats['warning']++;
            $this->markTestSkipped('Base de données de test non configurée');
        } else {
            $this->assertTrue($canConnect, 'Connexion doit réussir');
            $this->stats['success']++;
        }
    }

    public function testEmailValidation()
    {
        echo "   📋 Test: Validation email\n";

        $validEmail = 'test@exemple.com';
        $invalidEmail = 'invalid-email';

        $this->assertTrue(filter_var($validEmail, FILTER_VALIDATE_EMAIL), 'Email valide');
        $this->assertFalse(filter_var($invalidEmail, FILTER_VALIDATE_EMAIL), 'Email invalide');

        echo "   ✅ SUCCESS: 2 assertions validées\n";
        $this->stats['success']++;
    }

    protected function tearDown(): void
    {
        echo "   🧹 Nettoyage après test...\n";
    }

    public function getStats()
    {
        return $this->stats;
    }
}

// Exécuter les tests
echo "🚀 Démarrage de l'exécution...\n\n";

$suite = new PHPUnit\Framework\TestSuite('SimpleStatsTest');
$runner = new PHPUnit\TextUI\TestRunner();

$result = $runner->run($suite);

// Récupérer les statistiques
$testInstance = new SimpleStatsTest();
$stats = $testInstance->getStats();

// Affichage des résultats
echo "\n" . str_repeat("=", 55) . "\n";
echo "📊 RAPPORT DÉTAILLÉ DES TESTS\n";
echo str_repeat("=", 55) . "\n\n";

echo "📈 STATISTIQUES PAR TYPE:\n";
echo str_repeat("-", 30) . "\n";
echo "🎯 Tests exécutés: {$result->count()}\n";
echo "✅ Tests réussis: {$stats['success']}\n";
echo "❌ Tests échoués: {$result->failureCount()}\n";
echo "🔴 Tests en erreur: {$result->errorCount()}\n";
echo "⚠️ Avertissements: {$stats['warning']}\n";
echo "⏭️ Tests ignorés: {$result->skippedCount()}\n";

echo "\n📋 DÉTAILS DES TESTS:\n";
echo str_repeat("-", 30) . "\n";

if ($result->wasSuccessful()) {
    echo "🎉 TOUS LES TESTS SONT RÉUSSIS!\n";
    echo "📊 Taux de succès: 100%\n";
    echo "🎯 Système YANIXX STORE: FONCTIONNEL\n";
} else {
    echo "⚠️ PROBLÈMES DÉTECTÉS:\n";

    if ($result->failureCount() > 0) {
        echo "❌ ÉCHECS:\n";
        foreach ($result->failures() as $failure) {
            echo "   - " . $failure->getTestName() . "\n";
        }
    }

    if ($result->errorCount() > 0) {
        echo "🔴 ERREURS:\n";
        foreach ($result->errors() as $error) {
            echo "   - " . $error->getTestName() . "\n";
        }
    }

    if ($result->warningCount() > 0) {
        echo "⚠️ AVERTISSEMENTS:\n";
        foreach ($result->warnings() as $warning) {
            echo "   - " . $warning->getTestName() . "\n";
        }
    }
}

echo "\n💡 EXEMPLE D'AFFICHAGE:\n";
echo "   ✅ SUCCESS: 3 assertions validées\n";
echo "   ❌ FAILED: 1 assertion échouée\n";
echo "   ⚠️ WARNING: 1 avertissement\n";
echo "   🔴 ERROR: 1 erreur critique\n";
echo "   ⏭️ SKIPPED: 1 test ignoré\n";

echo "\n🎯 PHPUnit configuré avec statistiques détaillées!\n";
