<?php
// Page de callback Fedepay (version simplifiée)
// Cette page est appelée par Fedepay pour notifier le statut du paiement

require_once 'config.php';

// Récupérer les données envoyées par Fedepay
$data = json_decode(file_get_contents('php://input'), true);

if (isset($data['transaction_id'])) {
    $transactionId = $data['transaction_id'];

    // Récupérer les clés depuis le fichier .env
    $secretKey = getenv('FEDEPAY_SECRET_KEY') ?: 'sk_sandbox_RraCO49Nlu82hlPnHEeDGk8P';

    // Vérifier la signature (optionnel mais recommandé)
    // Pour l'instant, on fait confiance à la requête

    if ($data['status'] == 'approved') {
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
            if (isset($data['metadata']['order_id'])) {
                $orderId = $data['metadata']['order_id'];

                // Récupérer l'user_id de la commande
                $stmt = $pdo->prepare("SELECT user_id FROM orders WHERE order_id = ?");
                $stmt->execute([$orderId]);
                $order = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($order) {
                    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
                    $stmt->execute([$order['user_id']]);
                }
            }

            echo json_encode(['status' => 'success']);
        } catch (PDOException $e) {
            error_log("Erreur Fedepay Callback: " . $e->getMessage());
            echo json_encode(['status' => 'error', 'message' => 'Erreur base de données']);
        }
    } else {
        // Paiement échoué ou en attente
        echo json_encode(['status' => 'pending']);
    }
} else {
    echo json_encode(['status' => 'invalid']);
}
?>
