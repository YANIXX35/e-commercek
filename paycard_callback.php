<?php
/**
 * Callback PayCard - GET
 * Ce fichier est appelé par PayCard après un paiement
 * IMPORTANT: Le callback est en GET pour éviter l'erreur 419 CSRF
 */

session_start();
require_once 'config.php';
require_once 'paycard_config.php';

// Log pour débogage
error_log("PayCard Callback - GET Data: " . print_r($_GET, true));

// Récupérer les paramètres GET
$orderId = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$status = isset($_GET['status']) ? $_GET['status'] : '';
$reference = isset($_GET['reference']) ? $_GET['reference'] : '';
$transactionId = isset($_GET['transaction_id']) ? $_GET['transaction_id'] : '';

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
    
    // Mettre à jour le statut selon la réponse de PayCard
    if ($status === 'success' || $status === 'completed' || $status === 'paid') {
        // Paiement réussi
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET payment_status = 'completed', 
                status = 'processing',
                paid_at = NOW(),
                payment_token = ?
            WHERE order_id = ?
        ");
        $stmt->execute([$transactionId ?: $reference, $orderId]);
        
        error_log("PayCard: Order #" . $orderId . " marked as completed");
        
        // Envoyer un email de confirmation
        if (file_exists('sendmail.php')) {
            require_once 'sendmail.php';
            $emailSubject = "Paiement confirmé - Commande #" . $orderId;
            $emailMessage = "
                <h2>Paiement confirmé !</h2>
                <p>Bonjour " . htmlspecialchars($order['customer_name']) . ",</p>
                <p>Votre paiement pour la commande #" . $orderId . " a été confirmé avec succès.</p>
                <p>Montant payé: " . number_format($order['total_amount'], 0, ',', ' ') . " GNF</p>
                <p>Référence: " . htmlspecialchars($reference) . "</p>
                <hr>
                <p>Votre commande est maintenant en cours de traitement.</p>
                <p>Vous serez contacté au " . htmlspecialchars($order['customer_phone']) . " pour la livraison.</p>
                <p>Merci de votre confiance !</p>
                <p>L'équipe YANIXX STORE</p>
            ";
            sendEmail($order['customer_email'], $order['customer_name'], $emailSubject, $emailMessage);
        }
        
        // Rediriger vers la page de succès
        $_SESSION['success'] = "Paiement effectué avec succès !";
        header("Location: paycard_success.php?order_id=" . $orderId);
        exit();
        
    } elseif ($status === 'cancelled' || $status === 'failed' || $status === 'declined') {
        // Paiement échoué ou annulé
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET payment_status = 'failed', 
                status = 'cancelled'
            WHERE order_id = ?
        ");
        $stmt->execute([$orderId]);
        
        error_log("PayCard: Order #" . $orderId . " marked as failed/cancelled");
        
        $_SESSION['error'] = "Le paiement a échoué ou a été annulé.";
        header("Location: cart.php");
        exit();
        
    } elseif ($status === 'pending' || $status === 'processing') {
        // Paiement en attente
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET payment_status = 'pending'
            WHERE order_id = ?
        ");
        $stmt->execute([$orderId]);
        
        error_log("PayCard: Order #" . $orderId . " is pending");
        
        $_SESSION['warning'] = "Paiement en attente de confirmation.";
        header("Location: paycard_success.php?order_id=" . $orderId . "&pending=1");
        exit();
    } else {
        // Statut inconnu
        error_log("PayCard: Unknown status '" . $status . "' for order #" . $orderId);
        $_SESSION['warning'] = "Statut de paiement inconnu. Veuillez contacter le support.";
        header("Location: paycard_success.php?order_id=" . $orderId);
        exit();
    }
    
} catch (Exception $e) {
    error_log("PayCard Callback Error: " . $e->getMessage());
    $_SESSION['error'] = "Une erreur est survenue lors de la vérification du paiement.";
    header("Location: cart.php");
    exit();
}
