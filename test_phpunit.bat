@echo off
echo 🧪 TEST PHPUNIT - YANIXX STORE
echo ========================================
echo.

cd /d %~dp0

if not exist "vendor\autoload.php" (
    echo ❌ Erreur: vendor/autoload.php non trouvé
    echo 💡 Executez: composer install --dev
    pause
    exit /b 1
)

echo ✅ Autoloader trouvé

php -r "
require_once 'vendor/autoload.php';
if (class_exists('PHPUnit\Framework\TestCase')) {
    echo '✅ PHPUnit Framework disponible';
    echo PHP_EOL . '📦 Version: ' . PHPUnit\Runner\Version::id();
} else {
    echo '❌ PHPUnit Framework non disponible';
}
" 2>nul

if %errorlevel% equ 0 (
    echo.
    echo 🎉 PHPUnit est installé et prêt!
    echo.
    echo 📋 Tests disponibles dans: tests/
    echo ⚙️ Configuration: phpunit.xml
    echo.
    echo 💡 Commandes:
    echo    php vendor/bin/phpunit
    echo    php tests/run_quick_tests.php
) else (
    echo.
    echo ❌ Problème avec PHPUnit
    echo 💡 Vérifiez l'installation
)

echo.
echo 📁 Structure des tests:
if exist "tests\Unit" echo    ✅ tests/Unit/
if exist "tests\Integration" echo    ✅ tests/Integration/
if exist "tests\Functional" echo    ✅ tests/Functional/
if exist "tests\Database" echo    ✅ tests/Database/

echo.
pause
