<?php
// Configuration Fedepay simplifiée
class FedepayConfigSimple {
    private static $publicKey;
    private static $secretKey;
    private static $environment;

    public static function init() {
        self::$publicKey = getenv('FEDEPAY_PUBLIC_KEY') ?: 'pk_sandbox_KDl1nvNHh8KS_fYNFK3wbXWx';
        self::$secretKey = getenv('FEDEPAY_SECRET_KEY') ?: 'sk_sandbox_RraCO49Nlu82hlPnHEeDGk8P';
        self::$environment = getenv('FEDEPAY_ENVIRONMENT') ?: 'sandbox';
    }

    public static function getPublicKey() {
        if (!self::$publicKey) self::init();
        return self::$publicKey;
    }

    public static function getSecretKey() {
        if (!self::$secretKey) self::init();
        return self::$secretKey;
    }

    public static function getApiUrl() {
        if (!self::$environment) self::init();
        // Utiliser l'URL de base de Fedepay
        return self::$environment === 'live'
            ? 'https://api.fedapay.com/v1'
            : 'https://api.fedapay.com/v1'; // Même URL pour sandbox et live selon la doc
    }

    public static function getBaseUrl() {
        if (!self::$environment) self::init();
        return self::$environment === 'live'
            ? 'https://fedapay.com'
            : 'https://sandbox.fedapay.com';
    }

    public static function getEnvironment() {
        if (!self::$environment) self::init();
        return self::$environment;
    }
}

// Initialiser la configuration
FedepayConfigSimple::init();
?>
