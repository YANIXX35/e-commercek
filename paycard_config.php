<?php
/**
 * Configuration PayCard
 * Documentation: https://paycard.co
 * Contact: https://paycard.co/contact
 */

// ========================================
// CLÉ API PAYCARD
// ========================================

// Clé API PayCard (à obtenir sur https://paycard.co/contact)
define('PAYCARD_API_KEY', 'votre_cle_api_paycard');

// ========================================
// URLS API PAYCARD
// ========================================

// URL de l'API PayCard
define('PAYCARD_API_URL', 'https://paycard.co/api/v1');

// Endpoint pour initialiser un paiement
define('PAYCARD_PAYMENT_ENDPOINT', PAYCARD_API_URL . '/payment/initiate');

// ========================================
// INFORMATIONS DE LA BOUTIQUE
// ========================================

// Nom de votre boutique
define('PAYCARD_STORE_NAME', 'YANIXX STORE');

// Email de la boutique
define('PAYCARD_STORE_EMAIL', 'contact@yanixxstore.com');

// Téléphone de la boutique
define('PAYCARD_STORE_PHONE', '+225 01 43 87 53 02');

// ========================================
// URLS DE RETOUR
// ========================================

// URL de callback après paiement (GET)
define('PAYCARD_CALLBACK_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/malefashion-master/paycard_callback.php');

// URL de retour si le client annule
define('PAYCARD_CANCEL_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/malefashion-master/cart.php');

// ========================================
// CONFIGURATION
// ========================================

// Auto-redirection après paiement
define('PAYCARD_AUTO_REDIRECT', true);

// Redirection avec GET (important pour éviter erreur CSRF)
define('PAYCARD_REDIRECT_WITH_GET', true);

// Timeout pour les requêtes API (en secondes)
define('PAYCARD_TIMEOUT', 30);

// ========================================
// MODES DE PAIEMENT SUPPORTÉS
// ========================================

// Orange Money Guinea
define('PAYCARD_ORANGE_MONEY', 'orange_money');

// MTN Mobile Money
define('PAYCARD_MTN_MOMO', 'mtn_momo');

// Carte Visa/Mastercard
define('PAYCARD_CARD', 'card');

// PayCard
define('PAYCARD_PAYCARD', 'paycard');
