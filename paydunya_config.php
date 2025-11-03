<?php
/**
 * Configuration PayDunya (Paiement Pro)
 * Documentation: https://paydunya.com/developers/php
 */

// Clés API PayDunya - À remplacer par vos vraies clés
define('PAYDUNYA_MASTER_KEY', 'PP-F6601');  // Votre Master Key
define('PAYDUNYA_PRIVATE_KEY', 'test_private_YOUR_PRIVATE_KEY');  // Votre Private Key
define('PAYDUNYA_TOKEN', 'test_token_YOUR_TOKEN');  // Votre Token

// Mode de test ou production
define('PAYDUNYA_MODE', 'test');  // 'test' ou 'live'

// Nom de votre boutique
define('PAYDUNYA_STORE_NAME', 'YANIXX STORE');
define('PAYDUNYA_STORE_TAGLINE', 'Mode Africaine Authentique');
define('PAYDUNYA_STORE_PHONE', '+225 01 43 87 53 02');
define('PAYDUNYA_STORE_LOGO', 'https://votre-site.com/img/logo.png');
define('PAYDUNYA_STORE_WEBSITE', 'https://votre-site.com');

// URLs de retour
define('PAYDUNYA_RETURN_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/malefashion-master/paydunya_return.php');
define('PAYDUNYA_CANCEL_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/malefashion-master/cart.php');
define('PAYDUNYA_CALLBACK_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/malefashion-master/paydunya_callback.php');
