@echo off
echo 🧪 DIAGNOSTIC PHPUNIT - YANIXX STORE
echo =======================================
echo.

cd /d %~dp0

echo 🔍 1. Vérification de l'installation Composer:
if exist "vendor\autoload.php" (
    echo    ✅ vendor/autoload.php trouvé
    php -r "require_once 'vendor/autoload.php'; echo '✅ PHPUnit: ' . PHPUnit\Runner\Version::id();" 2>nul
    if %errorlevel% equ 0 (
        echo    ✅ PHPUnit fonctionne via Composer
    ) else (
        echo    ❌ Problème avec PHPUnit via Composer
    )
) else (
    echo    ❌ vendor/autoload.php non trouvé
    echo    💡 Exécutez: composer install --dev
)

echo.

echo 🌐 2. Vérification de l'installation globale PEAR:
if exist "C:\xampp\php\pear\PHPUnit" (
    echo    ⚠️ Installation PEAR trouvée (ancienne version)
    where phpunit 2>nul
    if %errorlevel% equ 0 (
        echo    ⚠️ phpunit.exe trouvé dans PATH (utilise l'ancienne version)
    ) else (
        echo    ✅ phpunit.exe non trouvé dans PATH
    )
) else (
    echo    ✅ Aucune installation PEAR trouvée
)

echo.

echo 🧪 3. Test des exécutables:
echo    Test de la version Composer:
php vendor\bin\phpunit --version 2>nul
if %errorlevel% equ 0 (
    echo    ✅ Version Composer fonctionne
) else (
    echo    ❌ Version Composer ne fonctionne pas
)

echo    Test de la version globale:
phpunit --version 2>nul
if %errorlevel% equ 0 (
    echo    ✅ Version globale fonctionne
) else (
    echo    ❌ Version globale ne fonctionne pas
)

echo.

echo 📋 4. Tests disponibles:
set test_count=0
if exist "tests\Unit\UtilityFunctionsTest.php" (
    echo    ✅ tests/Unit/UtilityFunctionsTest.php
    set /a test_count+=1
)
if exist "tests\Unit\DatabaseTest.php" (
    echo    ✅ tests/Unit/DatabaseTest.php
    set /a test_count+=1
)
if exist "tests\Functional\ConnectionTest.php" (
    echo    ✅ tests/Functional/ConnectionTest.php
    set /a test_count+=1
)
if exist "tests\Functional\GuestCartTest.php" (
    echo    ✅ tests/Functional/GuestCartTest.php
    set /a test_count+=1
)
if exist "tests\Functional\NavigationTest.php" (
    echo    ✅ tests/Functional/NavigationTest.php
    set /a test_count+=1
)
if exist "tests\Functional\ProductDetailsTest.php" (
    echo    ✅ tests/Functional/ProductDetailsTest.php
    set /a test_count+=1
)

echo    📊 Total: %test_count% tests trouvés

echo.

echo 🎯 5. RECOMMANDATIONS:
if exist "vendor\autoload.php" (
    echo    ✅ Utilisez: php vendor/bin/phpunit tests/Functional/ConnectionTest.php
    echo    ✅ Utilisez: php tests/run_quick_tests.php
    echo    ❌ Évitez: phpunit (utilise l'ancienne version)
) else (
    echo    ❌ Installez d'abord PHPUnit: composer install --dev
)

echo.

if exist "C:\xampp\php\pear\PHPUnit" (
    echo    🧹 OPTIONNEL: Supprimer l'ancienne installation PEAR
    echo       Supprimez: C:\xampp\php\pear\PHPUnit\
)

echo.

echo 💡 Commandes de test recommandées:
echo    php test_direct_phpunit.php
echo    php tests/run_quick_tests.php
echo    php vendor/bin/phpunit tests/Functional/ConnectionTest.php --verbose

echo.
pause
