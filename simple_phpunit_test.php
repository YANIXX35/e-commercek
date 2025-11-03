<?php
/**
 * Test simple PHPUnit - Version minimale
 */

echo "Test PHPUnit YANIXX STORE\n";
echo "==========================\n";

try {
    // Charger l'autoloader
    if (file_exists('vendor/autoload.php')) {
        require_once 'vendor/autoload.php';
        echo "✅ Autoloader chargé\n";
    } else {
        echo "❌ Autoloader non trouvé\n";
        exit(1);
    }

    // Vérifier PHPUnit
    if (class_exists('PHPUnit\Framework\TestCase')) {
        echo "✅ PHPUnit Framework disponible\n";
        echo "📦 Version: " . PHPUnit\Runner\Version::id() . "\n";
    } else {
        echo "❌ PHPUnit Framework non disponible\n";
        exit(1);
    }

    // Test basique
    $test = new PHPUnit\Framework\TestCase();
    echo "✅ Instance TestCase créée\n";

    // Vérifier les fichiers de test
    if (file_exists('tests/DatabaseHelper.php')) {
        echo "✅ DatabaseHelper trouvé\n";
    }

    if (file_exists('tests/Unit/UtilityFunctionsTest.php')) {
        echo "✅ Tests unitaires trouvés\n";
    }

    echo "\n🎉 PHPUnit est installé et configuré!\n";
    echo "📋 Utilisez: php vendor/bin/phpunit\n";

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    exit(1);
}
