<?php
// Configuration Fedepay
require_once __DIR__ . '/vendor/autoload.php';
use FedaPay\FedaPay;
use FedaPay\Transaction;

class FedepayConfig {
    private static $instance = null;
    private $publicKey;
    private $secretKey;
    private $environment;

    private function __construct() {
        // Charger les variables d'environnement
        $this->publicKey = getenv('FEDEPAY_PUBLIC_KEY') ?: 'pk_sandbox_KDl1nvNHh8KS_fYNFK3wbXWx';
        $this->secretKey = getenv('FEDEPAY_SECRET_KEY') ?: 'sk_sandbox_RraCO49Nlu82hlPnHEeDGk8P';
        $this->environment = getenv('FEDEPAY_ENVIRONMENT') ?: 'sandbox';

        // Configurer Fedapay
        FedaPay::setApiKey($this->secretKey);
        FedaPay::setEnvironment($this->environment);
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getPublicKey() {
        return $this->publicKey;
    }

    public function getEnvironment() {
        return $this->environment;
    }
}
?>
