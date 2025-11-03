@echo off
echo 🧪 TEST BLOG-DETAILS - YANIXX STORE
echo ===================================
echo.

cd /d %~dp0

echo 🔍 Test du système de blog...
echo.

php test_blog_details.php

if %errorlevel% equ 0 (
    echo.
    echo 🎉 Tests réussis!
    echo.
    echo 📖 Instructions d'utilisation:
    echo    1. Visitez: http://localhost/vente_yao/malefashion-master/blog.php
    echo    2. Cliquez sur un article
    echo    3. Vérifiez que blog-details.php affiche les vraies données
    echo.
    echo 🔧 Pour ajouter des articles:
    echo    - Utilisez l'interface admin
    echo    - Ou modifiez directement la base de données
    echo.
) else (
    echo.
    echo ❌ Tests échoués!
    echo 💡 Exécutez setup_blog.bat pour configurer le système
)

echo.

pause
