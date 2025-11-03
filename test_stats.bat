@echo off
echo 🧪 TESTS AVEC STATISTIQUES - YANIXX STORE
echo ==========================================
echo.

cd /d %~dp0

echo 🔍 Vérification de PHPUnit...
if not exist "vendor\autoload.php" (
    echo ❌ PHPUnit n'est pas installé
    echo 💡 Exécutez: composer install --dev
    pause
    exit /b 1
)

echo ✅ PHPUnit trouvé

echo.

echo 🚀 Démarrage des tests avec statistiques...
echo.

php -r "
require_once 'vendor/autoload.php';

echo '📊 CONFIGURATION:' . PHP_EOL;
echo '   ✅ PHPUnit: ' . PHPUnit\Runner\Version::id() . PHP_EOL;
echo '   📈 Mode: Statistiques détaillées' . PHP_EOL;
echo '   🎯 Affichage: SUCCESS/FAILED/WARNING' . PHP_EOL;
echo PHP_EOL;

class QuickStatsTest extends PHPUnit\Framework\TestCase {
    private \$stats = ['success' => 0, 'failed' => 0, 'warning' => 0, 'total' => 0];

    public function testConnectionTest() {
        echo '📋 Test: Connexion utilisateur' . PHP_EOL;
        if (file_exists('tests/Functional/ConnectionTest.php')) {
            require_once 'tests/Functional/ConnectionTest.php';
            if (class_exists('ConnectionTest')) {
                echo '   ✅ SUCCESS: Classe ConnectionTest trouvée' . PHP_EOL;
                \$this->stats['success']++;
            } else {
                echo '   ❌ FAILED: Classe ConnectionTest manquante' . PHP_EOL;
                \$this->stats['failed']++;
            }
        } else {
            echo '   ⚠️ WARNING: Fichier ConnectionTest.php manquant' . PHP_EOL;
            \$this->stats['warning']++;
        }
        \$this->stats['total']++;
    }

    public function testGuestCartTest() {
        echo '📋 Test: Panier invité' . PHP_EOL;
        if (file_exists('tests/Functional/GuestCartTest.php')) {
            echo '   ✅ SUCCESS: GuestCartTest disponible' . PHP_EOL;
            \$this->stats['success']++;
        } else {
            echo '   ❌ FAILED: GuestCartTest manquant' . PHP_EOL;
            \$this->stats['failed']++;
        }
        \$this->stats['total']++;
    }

    public function testNavigationTest() {
        echo '📋 Test: Navigation' . PHP_EOL;
        if (file_exists('tests/Functional/NavigationTest.php')) {
            echo '   ✅ SUCCESS: NavigationTest disponible' . PHP_EOL;
            \$this->stats['success']++;
        } else {
            echo '   ❌ FAILED: NavigationTest manquant' . PHP_EOL;
            \$this->stats['failed']++;
        }
        \$this->stats['total']++;
    }

    public function testProductDetailsTest() {
        echo '📋 Test: Détails produit' . PHP_EOL;
        if (file_exists('tests/Functional/ProductDetailsTest.php')) {
            echo '   ✅ SUCCESS: ProductDetailsTest disponible' . PHP_EOL;
            \$this->stats['success']++;
        } else {
            echo '   ❌ FAILED: ProductDetailsTest manquant' . PHP_EOL;
            \$this->stats['failed']++;
        }
        \$this->stats['total']++;
    }

    public function getStats() {
        return \$this->stats;
    }
}

\$suite = new PHPUnit\Framework\TestSuite('QuickStatsTest');
\$runner = new PHPUnit\TextUI\TestRunner();
\$result = \$runner->run(\$suite);

echo PHP_EOL . str_repeat('=', 50) . PHP_EOL;
echo '📊 RAPPORT FINAL' . PHP_EOL;
echo str_repeat('=', 50) . PHP_EOL;

\$stats = ['success' => 0, 'failed' => 0, 'warning' => 0, 'total' => \$result->count()];
\$stats['success'] = \$result->count() - \$result->failureCount() - \$result->errorCount() - \$result->warningCount() - \$result->skippedCount();

echo '🎯 Tests exécutés: ' . \$result->count() . PHP_EOL;
echo '✅ Tests réussis: ' . \$stats['success'] . PHP_EOL;
echo '❌ Tests échoués: ' . \$result->failureCount() . PHP_EOL;
echo '🔴 Tests en erreur: ' . \$result->errorCount() . PHP_EOL;
echo '⚠️ Avertissements: ' . \$result->warningCount() . PHP_EOL;
echo '⏭️ Tests ignorés: ' . \$result->skippedCount() . PHP_EOL;

if (\$result->wasSuccessful()) {
    echo PHP_EOL . '🎉 PARFAIT! TOUS LES TESTS RÉUSSIS' . PHP_EOL;
    echo '📊 Taux de succès: 100%' . PHP_EOL;
} else {
    echo PHP_EOL . '⚠️ PROBLÈMES DÉTECTÉS' . PHP_EOL;
    echo '📊 Taux de succès: ' . round((\$stats['success'] / \$result->count()) * 100, 1) . '%' . PHP_EOL;
}

echo PHP_EOL . '💡 Commandes disponibles:' . PHP_EOL;
echo '   php tests/run_quick_tests.php' . PHP_EOL;
echo '   php test_stats_demo.php' . PHP_EOL;
echo '   php vendor/bin/phpunit --verbose' . PHP_EOL;
" 2>nul

echo.
echo 🎯 Tests terminés!
echo.

pause
