@echo off
echo 🧪 DÉMONSTRATION STATISTIQUES TESTS - YANIXX STORE
echo ===============================================
echo.

cd /d %~dp0

echo 🔍 Vérification de PHPUnit...
if not exist "vendor\autoload.php" (
    echo ❌ PHPUnit n'est pas installé
    echo 💡 Exécutez: composer install --dev
    goto :end
)

echo ✅ PHPUnit disponible
echo.

echo 🚀 Test du système de statistiques...
echo.

php -r "
require_once 'vendor/autoload.php';

echo '📊 SYSTÈME DE STATISTIQUES YANIXX STORE:' . PHP_EOL;
echo '========================================' . PHP_EOL . PHP_EOL;

echo '🎯 TYPES D INDICTATEURS:' . PHP_EOL;
echo '   ✅ SUCCESS : Tests complètement réussis' . PHP_EOL;
echo '   ❌ FAILED  : Tests échoués' . PHP_EOL;
echo '   ⚠️ WARNING : Tests avec avertissements' . PHP_EOL;
echo '   🔴 ERROR   : Tests en erreur critique' . PHP_EOL;
echo '   ⏭️ SKIPPED : Tests ignorés' . PHP_EOL . PHP_EOL;

class TestStatsDemo extends PHPUnit\Framework\TestCase {
    public function testBasicSuccess() {
        echo '📋 Test: Vérification basique' . PHP_EOL;
        echo '   ✅ SUCCESS: Test simple réussi' . PHP_EOL;
        \$this->assertTrue(true);
        \$this->assertEquals(4, 2+2);
    }

    public function testFileExists() {
        echo '📋 Test: Vérification fichiers' . PHP_EOL;
        if (file_exists('tests/Functional/ConnectionTest.php')) {
            echo '   ✅ SUCCESS: ConnectionTest.php trouvé' . PHP_EOL;
            \$this->assertTrue(true);
        } else {
            echo '   ❌ FAILED: ConnectionTest.php manquant' . PHP_EOL;
            \$this->fail('Fichier non trouvé');
        }
    }

    public function testPHPUnitVersion() {
        echo '📋 Test: Version PHPUnit' . PHP_EOL;
        echo '   ✅ SUCCESS: PHPUnit ' . PHPUnit\Runner\Version::id() . ' fonctionnel' . PHP_EOL;
        \$this->assertNotEmpty(PHPUnit\Runner\Version::id());
    }
}

echo '🚀 EXÉCUTION DES TESTS...' . PHP_EOL . PHP_EOL;

\$suite = new PHPUnit\Framework\TestSuite('TestStatsDemo');
\$runner = new PHPUnit\TextUI\TestRunner();
\$result = \$runner->run(\$suite);

echo PHP_EOL . str_repeat('=', 50) . PHP_EOL;
echo '📊 RAPPORT FINAL' . PHP_EOL;
echo str_repeat('=', 50) . PHP_EOL;

\$successCount = \$result->count() - \$result->failureCount() - \$result->errorCount() - \$result->skippedCount();

echo '🎯 Tests exécutés: ' . \$result->count() . PHP_EOL;
echo '✅ Tests réussis: ' . \$successCount . PHP_EOL;
echo '❌ Tests échoués: ' . \$result->failureCount() . PHP_EOL;
echo '🔴 Tests en erreur: ' . \$result->errorCount() . PHP_EOL;
echo '⚠️ Avertissements: ' . \$result->warningCount() . PHP_EOL;
echo '⏭️ Tests ignorés: ' . \$result->skippedCount() . PHP_EOL;

echo PHP_EOL;
if (\$result->wasSuccessful()) {
    echo '🎉 PARFAIT! SYSTÈME DE STATISTIQUES FONCTIONNEL' . PHP_EOL;
    echo '📊 Taux de succès: 100%' . PHP_EOL;
} else {
    echo '⚠️ DÉMONSTRATION TERMINÉE (quelques échecs normaux)' . PHP_EOL;
    echo '📊 Taux de succès: ' . round((\$successCount / \$result->count()) * 100, 1) . '%' . PHP_EOL;
}

echo PHP_EOL . '💡 COMMANDES DISPONIBLES:' . PHP_EOL;
echo '   php tests/run_quick_tests.php' . PHP_EOL;
echo '   php test_stats_demo.php' . PHP_EOL;
echo '   php vendor/bin/phpunit tests/Functional/ --verbose' . PHP_EOL;
"

echo.
echo 🎯 Démonstration terminée!
echo.

:end
pause
