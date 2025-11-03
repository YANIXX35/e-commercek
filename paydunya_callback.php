<?php
/**
 * Callback PayDunya - Appelé automatiquement par PayDunya après un paiement
 * Ce fichier est appelé en arrière-plan par les serveurs PayDunya
 */

require_once 'config.php';
require_once 'paydunya_config.php';

// Récupérer les données POST envoyées par PayDunya
$data = json_decode(file_get_contents('php://input'), true);

// Log pour débogage
error_log("PayDunya Callback Data: " . print_r($data, true));

if (!$data) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid data']);
    exit();
}

try {
    global $pdo;
    
    // Extraire les informations
    $token = isset($data['data']['token']) ? $data['data']['token'] : '';
    $status = isset($data['data']['status']) ? $data['data']['status'] : '';
    $customData = isset($data['data']['custom_data']) ? $data['data']['custom_data'] : [];
    
    if (empty($token) || empty($customData['order_id'])) {
        throw new Exception('Missing required data');
    }
    
    $orderId = intval($customData['order_id']);
    
    // Vérifier que la commande existe
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        throw new Exception('Order not found');
    }
    
    // Mettre à jour le statut de la commande selon le statut PayDunya
    if ($status === 'completed') {
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET payment_status = 'completed', 
                status = 'processing',
                paid_at = NOW(),
                payment_token = ?
            WHERE order_id = ?
        ");
        $stmt->execute([$token, $orderId]);
        
        // Envoyer un email de confirmation si disponible
        if (file_exists('sendmail.php')) {
            require_once 'sendmail.php';
            $emailSubject = "Paiement confirmé - Commande #" . $orderId;
            $emailMessage = "
                <h2>Paiement confirmé !</h2>
                <p>Bonjour " . htmlspecialchars($order['customer_name']) . ",</p>
                <p>Votre paiement pour la commande #" . $orderId . " a été confirmé avec succès.</p>
                <p>Montant payé: " . number_format($order['total_amount'], 0, ',', ' ') . " CFA</p>
                <p>Votre commande est maintenant en cours de traitement.</p>
                <p>Merci de votre confiance !</p>
                <p>L'équipe YANIXX STORE</p>
            ";
            sendEmail($order['customer_email'], $order['customer_name'], $emailSubject, $emailMessage);
        }
        
    } elseif ($status === 'cancelled' || $status === 'failed') {
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET payment_status = 'failed', 
                status = 'cancelled'
            WHERE order_id = ?
        ");
        $stmt->execute([$orderId]);
    }
    
    // Répondre à PayDunya
    http_response_code(200);
    echo json_encode(['status' => 'success', 'message' => 'Callback processed']);
    
} catch (Exception $e) {
    error_log("PayDunya Callback Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
