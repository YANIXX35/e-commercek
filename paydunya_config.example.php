<?php
/**
 * Configuration PayDunya (Paiement Pro) - EXEMPLE
 * 
 * INSTRUCTIONS:
 * 1. Copiez ce fichier et renommez-le en "paydunya_config.php"
 * 2. Remplacez les valeurs par vos vraies clés API PayDunya
 * 3. Ne commitez JAMAIS le fichier paydunya_config.php dans Git
 * 
 * Pour obtenir vos clés:
 * - Allez sur https://paydunya.com
 * - Connectez-vous à votre compte
 * - Allez dans Paramètres > API
 * - Copiez vos clés Master Key, Private Key et Token
 */

// ========================================
// CLÉS API PAYDUNYA
// ========================================

// Master Key - Identifiant principal de votre compte
define('PAYDUNYA_MASTER_KEY', 'PP-F6601');  // Remplacez par votre Master Key

// Private Key - Clé privée pour l'authentification
define('PAYDUNYA_PRIVATE_KEY', 'test_private_VOTRE_CLE_PRIVEE_ICI');  // Remplacez par votre Private Key

// Token - Token d'authentification
define('PAYDUNYA_TOKEN', 'test_token_VOTRE_TOKEN_ICI');  // Remplacez par votre Token


// ========================================
// MODE D'ENVIRONNEMENT
// ========================================

// Mode: 'test' pour sandbox (tests), 'live' pour production (vrais paiements)
define('PAYDUNYA_MODE', 'test');  // Changez en 'live' pour la production


// ========================================
// INFORMATIONS DE LA BOUTIQUE
// ========================================

// Nom de votre boutique (affiché sur la page de paiement)
define('PAYDUNYA_STORE_NAME', 'YANIXX STORE');

// Slogan de votre boutique
define('PAYDUNYA_STORE_TAGLINE', 'Mode Africaine Authentique');

// Numéro de téléphone de la boutique
define('PAYDUNYA_STORE_PHONE', '+225 01 43 87 53 02');

// URL du logo de votre boutique (doit être accessible publiquement)
define('PAYDUNYA_STORE_LOGO', 'https://votre-site.com/img/logo.png');  // Remplacez par l'URL de votre logo

// URL de votre site web
define('PAYDUNYA_STORE_WEBSITE', 'https://votre-site.com');  // Remplacez par l'URL de votre site


// ========================================
// URLS DE RETOUR
// ========================================

// URL de retour après paiement réussi
// Le client sera redirigé ici après avoir payé
define('PAYDUNYA_RETURN_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/malefashion-master/paydunya_return.php');

// URL de retour si le client annule le paiement
define('PAYDUNYA_CANCEL_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/malefashion-master/cart.php');

// URL du webhook pour les notifications PayDunya
// PayDunya enverra des notifications à cette URL
// IMPORTANT: Cette URL doit être accessible publiquement (pas localhost en production)
define('PAYDUNYA_CALLBACK_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/malefashion-master/paydunya_callback.php');


// ========================================
// NOTES IMPORTANTES
// ========================================

/*
 * MODE TEST (Sandbox):
 * - Utilisez les clés de test (commencent par "test_")
 * - Aucun vrai argent n'est débité
 * - Utilisez les numéros de test fournis par PayDunya
 * 
 * MODE LIVE (Production):
 * - Utilisez les clés de production (commencent par "live_")
 * - Les vrais paiements sont traités
 * - Assurez-vous que votre site utilise HTTPS
 * - Configurez le webhook dans votre compte PayDunya
 * 
 * SÉCURITÉ:
 * - Ne partagez JAMAIS vos clés API
 * - Ne commitez JAMAIS paydunya_config.php dans Git
 * - Utilisez HTTPS en production
 * - Gardez vos clés dans un endroit sûr
 */
