<?php
/**
 * Diagnostic PHPUnit - YANIXX STORE
 * Vérifie les installations de PHPUnit et identifie les conflits
 */

echo "🔍 DIAGNOSTIC PHPUNIT - YANIXX STORE\n";
echo str_repeat("=", 60) . "\n\n";

// 1. Vérifier l'installation Composer
echo "📦 1. Installation via Composer:\n";
if (file_exists('vendor/autoload.php')) {
    echo "   ✅ vendor/autoload.php trouvé\n";
    require_once 'vendor/autoload.php';

    if (class_exists('PHPUnit\Framework\TestCase')) {
        echo "   ✅ PHPUnit Framework disponible\n";
        echo "   📋 Version: " . PHPUnit\Runner\Version::id() . "\n";
        echo "   🔧 Exécutable: " . realpath('vendor/bin/phpunit') . "\n";
    } else {
        echo "   ❌ PHPUnit Framework non disponible\n";
    }
} else {
    echo "   ❌ vendor/autoload.php non trouvé\n";
    echo "   💡 Exécutez: composer install --dev\n";
}

echo "\n";

// 2. Vérifier l'installation globale PEAR
echo "🌐 2. Installation globale PEAR:\n";
$pearPath = 'C:/xampp/php/pear/PHPUnit';
if (file_exists($pearPath)) {
    echo "   ⚠️ Installation PEAR trouvée: $pearPath\n";
    echo "   📋 Cette version peut causer des conflits!\n";

    // Vérifier si phpunit.exe existe dans PATH
    $phpunitInPath = shell_exec('where phpunit 2>nul');
    if (!empty($phpunitInPath)) {
        echo "   ⚠️ phpunit.exe trouvé dans PATH:\n";
        echo "      " . str_replace("\n", "\n      ", trim($phpunitInPath)) . "\n";
    } else {
        echo "   ✅ phpunit.exe non trouvé dans PATH\n";
    }
} else {
    echo "   ✅ Aucune installation PEAR trouvée\n";
}

echo "\n";

// 3. Recommandations
echo "💡 3. Recommandations:\n";
echo "   ✅ Utilisez: php vendor/bin/phpunit\n";
echo "   ❌ Évitez: phpunit (utilise l'ancienne version)\n";

if (file_exists('C:/xampp/php/pear/PHPUnit')) {
    echo "   🧹 Optionnel: Supprimer l'ancienne installation PEAR\n";
    echo "      Supprimez: C:/xampp/php/pear/PHPUnit/\n";
}

echo "\n";

// 4. Tester la version Composer
echo "🧪 4. Test de la version Composer:\n";
try {
    $command = 'php vendor/bin/phpunit --version 2>nul';
    $output = shell_exec($command);

    if (strpos($output, 'PHPUnit') !== false) {
        echo "   ✅ Version Composer fonctionne:\n";
        echo "      " . trim($output) . "\n";
    } else {
        echo "   ❌ Version Composer ne fonctionne pas\n";
    }
} catch (Exception $e) {
    echo "   ❌ Erreur: " . $e->getMessage() . "\n";
}

echo "\n";

// 5. Lister nos tests
echo "📋 5. Tests disponibles:\n";
$testFiles = [
    'tests/Unit/UtilityFunctionsTest.php' => 'Fonctions utilitaires',
    'tests/Unit/DatabaseTest.php' => 'Base de données',
    'tests/Functional/ConnectionTest.php' => 'Connexion',
    'tests/Functional/GuestCartTest.php' => 'Panier invité',
    'tests/Functional/NavigationTest.php' => 'Navigation',
    'tests/Functional/ProductDetailsTest.php' => 'Détails produit'
];

foreach ($testFiles as $file => $description) {
    if (file_exists($file)) {
        echo "   ✅ $description\n";
    } else {
        echo "   ❌ $description (fichier manquant)\n";
    }
}

echo "\n🎯 SOLUTION RAPIDE:\n";
echo "   php vendor/bin/phpunit tests/Functional/ConnectionTest.php\n";
echo "   php tests/run_quick_tests.php\n";
echo "\n";
