<?php
session_start();
require_once 'config.php';
require_once 'paydunya_config.php';

// Récupérer l'ID de commande
$orderId = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$token = isset($_GET['token']) ? $_GET['token'] : '';

if (!$orderId) {
    $_SESSION['error'] = "Commande introuvable.";
    header("Location: cart.php");
    exit();
}

try {
    global $pdo;
    
    // Récupérer les informations de la commande
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        $_SESSION['error'] = "Commande introuvable.";
        header("Location: cart.php");
        exit();
    }
    
    // Vérifier le statut du paiement auprès de PayDunya
    if (!empty($token)) {
        $apiUrl = PAYDUNYA_MODE === 'live' 
            ? 'https://app.paydunya.com/api/v1/checkout-invoice/confirm/' . $token
            : 'https://app.paydunya.com/sandbox-api/v1/checkout-invoice/confirm/' . $token;
        
        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'PAYDUNYA-MASTER-KEY: ' . PAYDUNYA_MASTER_KEY,
            'PAYDUNYA-PRIVATE-KEY: ' . PAYDUNYA_PRIVATE_KEY,
            'PAYDUNYA-TOKEN: ' . PAYDUNYA_TOKEN
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        error_log("PayDunya Confirm Response: " . $response);
        
        $result = json_decode($response, true);
        
        if ($httpCode === 200 && isset($result['response_code']) && $result['response_code'] === '00') {
            // Paiement réussi
            $paymentStatus = $result['status'];
            
            if ($paymentStatus === 'completed') {
                // Mettre à jour la commande
                $stmt = $pdo->prepare("
                    UPDATE orders 
                    SET payment_status = 'completed', 
                        status = 'processing',
                        paid_at = NOW()
                    WHERE order_id = ?
                ");
                $stmt->execute([$orderId]);
                
                $_SESSION['success'] = "Paiement effectué avec succès ! Votre commande #" . $orderId . " est en cours de traitement.";
                header("Location: order_success.php?order_id=" . $orderId);
                exit();
            } else {
                $_SESSION['warning'] = "Paiement en attente de confirmation. Statut: " . $paymentStatus;
            }
        } else {
            $_SESSION['error'] = "Impossible de vérifier le statut du paiement.";
        }
    }
    
} catch (Exception $e) {
    error_log("PayDunya Return Error: " . $e->getMessage());
    $_SESSION['error'] = "Une erreur est survenue lors de la vérification du paiement.";
}

// Rediriger vers la page de commande
header("Location: user_dashboard.php");
exit();
