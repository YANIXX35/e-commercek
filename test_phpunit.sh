#!/bin/bash
# Script de test PHPUnit pour Linux/Mac
# YANIXX STORE

echo "🧪 TEST PHPUNIT - YANIXX STORE"
echo "========================================"

cd "$(dirname "$0")"

if [ ! -f "vendor/autoload.php" ]; then
    echo "❌ Erreur: vendor/autoload.php non trouvé"
    echo "💡 Exécutez: composer install --dev"
    exit 1
fi

echo "✅ Autoloader trouvé"

php -r "
require_once 'vendor/autoload.php';
if (class_exists('PHPUnit\Framework\TestCase')) {
    echo '✅ PHPUnit Framework disponible';
    echo '📦 Version: ' . PHPUnit\Runner\Version::id();
} else {
    echo '❌ PHPUnit Framework non disponible';
    exit(1);
}
"

if [ $? -eq 0 ]; then
    echo ""
    echo "🎉 PHPUnit est installé et prêt!"
    echo ""
    echo "📋 Tests disponibles dans: tests/"
    echo "⚙️ Configuration: phpunit.xml"
    echo ""
    echo "💡 Commandes:"
    echo "   php vendor/bin/phpunit"
    echo "   php tests/run_quick_tests.php"
    echo "   php tests/run_full_tests.php"
    echo ""
    echo "📁 Structure des tests:"
    [ -d "tests/Unit" ] && echo "   ✅ tests/Unit/"
    [ -d "tests/Integration" ] && echo "   ✅ tests/Integration/"
    [ -d "tests/Functional" ] && echo "   ✅ tests/Functional/"
    [ -d "tests/Database" ] && echo "   ✅ tests/Database/"
    echo ""
else
    echo ""
    echo "❌ Problème avec PHPUnit"
    echo "💡 Vérifiez l'installation"
fi
