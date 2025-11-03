<?php
session_start();
require_once 'config.php';

// Récupérer l'ID de commande
$orderId = isset($_GET['order_id']) ? intval($_GET['order_id']) : (isset($_SESSION['pending_order_id']) ? $_SESSION['pending_order_id'] : 0);
$isPending = isset($_GET['pending']) && $_GET['pending'] == '1';

if (!$orderId) {
    header("Location: index.php");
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
        header("Location: index.php");
        exit();
    }
    
    // Nettoyer la session
    unset($_SESSION['pending_order_id']);
    
} catch (Exception $e) {
    error_log("Error loading order: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $isPending ? 'Paiement en attente' : 'Paiement Réussi'; ?> - YANIXX STORE</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .success-container {
            max-width: 600px;
            margin: 100px auto;
            padding: 40px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }
        .success-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            animation: scaleIn 0.5s ease-out;
        }
        .pending-icon {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }
        @keyframes scaleIn {
            from { transform: scale(0); }
            to { transform: scale(1); }
        }
        .success-icon i {
            font-size: 40px;
            color: white;
        }
        .order-details {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin: 30px 0;
            text-align: left;
        }
        .order-details p {
            margin: 10px 0;
            display: flex;
            justify-content: space-between;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 15px 40px;
            border-radius: 10px;
            color: white;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            margin: 10px;
        }
        .btn-secondary {
            background: #6c757d;
            border: none;
            padding: 15px 40px;
            border-radius: 10px;
            color: white;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            margin: 10px;
        }
        .payment-method-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            background: #e0f2fe;
            color: #0369a1;
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-icon <?php echo $isPending ? 'pending-icon' : ''; ?>">
            <i class="fa fa-<?php echo $isPending ? 'clock-o' : 'check'; ?>"></i>
        </div>
        
        <h1 style="color: <?php echo $isPending ? '#f59e0b' : '#10b981'; ?>; margin-bottom: 15px;">
            <?php echo $isPending ? 'Paiement en attente' : 'Paiement Réussi !'; ?>
        </h1>
        <p style="color: #6c757d; font-size: 16px;">
            <?php if ($isPending): ?>
                Votre paiement est en cours de traitement. Vous recevrez une confirmation par email dès que le paiement sera validé.
            <?php else: ?>
                Merci pour votre commande. Votre paiement a été confirmé avec succès.
            <?php endif; ?>
        </p>
        
        <div class="order-details">
            <h4 style="margin-bottom: 20px; color: #2D3748;">Détails de la commande</h4>
            <p>
                <strong>Numéro de commande:</strong>
                <span>#<?php echo str_pad($orderId, 6, '0', STR_PAD_LEFT); ?></span>
            </p>
            <p>
                <strong>Montant total:</strong>
                <span><?php echo number_format($order['total_amount'], 0, ',', ' '); ?> GNF</span>
            </p>
            <p>
                <strong>Mode de paiement:</strong>
                <span class="payment-method-badge">
                    <?php 
                    $method = str_replace('paycard_', '', $order['payment_method']);
                    echo strtoupper($method);
                    ?>
                </span>
            </p>
            <p>
                <strong>Statut:</strong>
                <span style="color: <?php echo $isPending ? '#f59e0b' : '#10b981'; ?>; font-weight: 600;">
                    <?php echo $isPending ? '⏳ En attente' : '✓ Payé'; ?>
                </span>
            </p>
            <p>
                <strong>Client:</strong>
                <span><?php echo htmlspecialchars($order['customer_name']); ?></span>
            </p>
            <p>
                <strong>Téléphone:</strong>
                <span><?php echo htmlspecialchars($order['customer_phone']); ?></span>
            </p>
        </div>
        
        <div style="margin-top: 30px;">
            <p style="color: #6c757d; font-size: 14px; margin-bottom: 20px;">
                <i class="fa fa-info-circle"></i> Vous recevrez un email de confirmation à <strong><?php echo htmlspecialchars($order['customer_email']); ?></strong>
            </p>
            <?php if (!$isPending): ?>
            <p style="color: #6c757d; font-size: 14px;">
                <i class="fa fa-truck"></i> Nous vous contacterons au <strong><?php echo htmlspecialchars($order['customer_phone']); ?></strong> pour organiser la livraison.
            </p>
            <?php endif; ?>
        </div>
        
        <div style="margin-top: 40px;">
            <a href="index.php" class="btn-primary">
                <i class="fa fa-home"></i> Retour à l'accueil
            </a>
            <a href="shop.php" class="btn-secondary">
                <i class="fa fa-shopping-bag"></i> Continuer mes achats
            </a>
        </div>
    </div>
</body>
</html>
