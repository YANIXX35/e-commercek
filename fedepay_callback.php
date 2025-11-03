<?php
require_once 'config.php';
require_once 'fedepay_config.php';
require_once __DIR__ . '/vendor/autoload.php';

use FedaPay\FedaPay;
use FedaPay\Transaction;

// Initialiser Fedepay
FedepayConfig::getInstance();

// Récupérer l'ID de transaction depuis l'URL ou les données POST
$transactionId = isset($_POST['id']) ? $_POST['id'] : (isset($_GET['id']) ? $_GET['id'] : '');

if (empty($transactionId)) {
    http_response_code(400);
    echo json_encode(['error' => 'Transaction ID manquant']);
    exit();
}

try {
    // Récupérer les détails de la transaction
    $transaction = Transaction::retrieve($transactionId);

    if ($transaction && $transaction->status == 'approved') {
        // Paiement réussi
        global $pdo;
        try {
            if (!$pdo) {
                $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            }

            // Mettre à jour le statut de la commande
            $stmt = $pdo->prepare("UPDATE orders SET status = 'paid' WHERE transaction_id = ?");
            $stmt->execute([$transactionId]);

            // Vider le panier de l'utilisateur
            if (isset($transaction->metadata['order_id'])) {
                $orderId = $transaction->metadata['order_id'];

                // Récupérer l'user_id de la commande
                $stmt = $pdo->prepare("SELECT user_id FROM orders WHERE order_id = ?");
                $stmt->execute([$orderId]);
                $order = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($order) {
                    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
                    $stmt->execute([$order['user_id']]);
                }
            }

            http_response_code(200);
            echo json_encode(['status' => 'success']);
        } catch (PDOException $e) {
            error_log("Erreur Fedepay Callback: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Erreur base de données']);
        }
    } else {
        // Paiement échoué ou en attente
        http_response_code(200);
        echo json_encode(['status' => 'pending']);
    }
} catch (Exception $e) {
    error_log("Erreur Fedepay Callback: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur']);
}
?>
