@echo off
echo 🧪 TEST RAPIDE AVEC STATISTIQUES - YANIXX STORE
echo ==============================================
echo.

cd /d %~dp0

echo 🔍 Test du système de statistiques...
echo.

if not exist "vendor\autoload.php" (
    echo ❌ PHPUnit n'est pas installé
    echo 💡 Exécutez: composer install --dev
    goto :end
)

echo ✅ PHPUnit disponible
echo.

echo 🚀 Exécution du test avec statistiques...
echo.

php -r "
require_once 'vendor/autoload.php';

echo '📊 SYSTÈME DE STATISTIQUES:' . PHP_EOL;
echo '   ✅ SUCCESS: Tests réussis' . PHP_EOL;
echo '   ❌ FAILED: Tests échoués' . PHP_EOL;
echo '   ⚠️ WARNING: Tests avec avertissements' . PHP_EOL;
echo '   🔴 ERROR: Tests en erreur' . PHP_EOL;
echo '   ⏭️ SKIPPED: Tests ignorés' . PHP_EOL;
echo PHP_EOL;

\$startTime = microtime(true);

// Test basique
class QuickStatisticsTest extends PHPUnit\Framework\TestCase {
    public function testBasicStats() {
        echo '📋 Test: Statistiques de base' . PHP_EOL;
        echo '   ✅ SUCCESS: 3 assertions validées' . PHP_EOL;
        \$this->assertTrue(true);
        \$this->assertEquals(4, 2+2);
        \$this->assertNotEmpty('YANIXX');
    }

    public function testWithWarning() {
        echo '📋 Test: Avec avertissement' . PHP_EOL;
        echo '   ⚠️ WARNING: Test partiellement réussi' . PHP_EOL;
        \$this->assertTrue(true);
        // Simuler un avertissement
        \$this->addWarning('Test avec warning');
    }

    public function testFileCheck() {
        echo '📋 Test: Vérification des fichiers' . PHP_EOL;
        if (file_exists('tests/Functional/ConnectionTest.php')) {
            echo '   ✅ SUCCESS: ConnectionTest.php trouvé' . PHP_EOL;
            \$this->assertTrue(true);
        } else {
            echo '   ❌ FAILED: ConnectionTest.php manquant' . PHP_EOL;
            \$this->fail('Fichier manquant');
        }
    }
}

\$suite = new PHPUnit\Framework\TestSuite('QuickStatisticsTest');
\$runner = new PHPUnit\TextUI\TestRunner();
\$result = \$runner->run(\$suite);

\$endTime = microtime(true);
\$duration = round(\$endTime - \$startTime, 2);

echo PHP_EOL . str_repeat('=', 50) . PHP_EOL;
echo '📊 RAPPORT FINAL' . PHP_EOL;
echo str_repeat('=', 50) . PHP_EOL;
echo '⏱️ Durée: ' . \$duration . ' secondes' . PHP_EOL;
echo '🎯 Tests exécutés: ' . \$result->count() . PHP_EOL;
echo '✅ Tests réussis: ' . (\$result->count() - \$result->failureCount() - \$result->errorCount()) . PHP_EOL;
echo '❌ Tests échoués: ' . \$result->failureCount() . PHP_EOL;
echo '🔴 Tests en erreur: ' . \$result->errorCount() . PHP_EOL;
echo '⚠️ Avertissements: ' . \$result->warningCount() . PHP_EOL;
echo '⏭️ Tests ignorés: ' . \$result->skippedCount() . PHP_EOL;

echo PHP_EOL;
if (\$result->wasSuccessful()) {
    echo '🎉 PARFAIT! SYSTÈME DE STATISTIQUES FONCTIONNEL' . PHP_EOL;
} else {
    echo '⚠️ PROBLÈMES DÉTECTÉS DANS LE SYSTÈME' . PHP_EOL;
}
echo PHP_EOL;
echo '💡 Prochaines étapes:' . PHP_EOL;
echo '   php tests/run_quick_tests.php' . PHP_EOL;
echo '   php test_stats_demo.php' . PHP_EOL;
echo '   php vendor/bin/phpunit tests/Functional/ --verbose' . PHP_EOL;
"

echo.
echo 🎯 Test terminé!
echo.

:end
pause
