@echo off
echo 📰 CONFIGURATION BLOG DETAILS - YANIXX STORE
echo ============================================
echo.

cd /d %~dp0

echo 🔍 Vérification de la base de données...
echo.

if not exist "config.php" (
    echo ❌ config.php non trouvé
    echo 💡 Vérifiez l'installation du projet
    goto :end
)

echo ✅ Configuration trouvée
echo.

echo 🚀 Configuration du système de blog...
echo.

php setup_blog_posts.php

if %errorlevel% equ 0 (
    echo.
    echo 🎉 Configuration réussie!
    echo.
    echo 📖 Test de la page blog-details:
    echo    1. Ouvrez: http://localhost/vente_yao/malefashion-master/blog.php
    echo    2. Cliquez sur un article pour voir les détails
    echo    3. Vérifiez que les vraies données s'affichent
    echo.
    echo 🔧 Fonctionnalités implémentées:
    echo    ✅ Connexion à la base de données
    echo    ✅ Récupération d'articles via slug
    echo    ✅ Incrémentation automatique des vues
    echo    ✅ Articles similaires par auteur
    echo    ✅ Partage sur réseaux sociaux
    echo    ✅ Interface responsive
    echo.
) else (
    echo.
    echo ❌ Problème lors de la configuration
    echo 💡 Vérifiez les permissions base de données
)

echo.

:end
pause
