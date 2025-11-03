<?php
session_start();
require_once 'config.php';
require_once 'fedepay_config.php';
require_once __DIR__ . '/vendor/autoload.php';

use FedaPay\FedaPay;
use FedaPay\Transaction;

// Récupérer l'ID de transaction depuis l'URL
$transactionId = isset($_GET['transaction_id']) ? $_GET['transaction_id'] : '';

if (empty($transactionId)) {
    header("Location: index.php");
    exit();
}

// Initialiser Fedepay
FedepayConfig::getInstance();

try {
    // Récupérer les détails de la transaction
    $transaction = Transaction::retrieve($transactionId);

    $paymentStatus = 'pending';
    $paymentMessage = 'Paiement en cours de traitement';
    $orderId = 0;

    if ($transaction) {
        $paymentStatus = strtolower($transaction->status);

        // Extraire l'order_id depuis les metadata
        if (isset($transaction->metadata['order_id'])) {
            $orderId = $transaction->metadata['order_id'];
        }

        switch ($paymentStatus) {
            case 'approved':
            case 'paid':
                $paymentMessage = 'Paiement réussi !';
                break;
            case 'declined':
            case 'failed':
                $paymentMessage = 'Paiement échoué';
                break;
            case 'pending':
                $paymentMessage = 'Paiement en attente';
                break;
            default:
                $paymentMessage = 'Statut du paiement : ' . $paymentStatus;
        }
    }
} catch (Exception $e) {
    $paymentMessage = 'Erreur lors de la vérification du paiement';
    $paymentStatus = 'error';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Résultat du Paiement - YANIXX STORE</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <style>
        body {
            font-family: 'Nunito Sans', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .result-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            max-width: 600px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            text-align: center;
        }
        .status-icon {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            font-size: 50px;
            color: white;
        }
        .status-success { background: #10b981; animation: scaleIn 0.5s; }
        .status-error { background: #ef4444; animation: shake 0.5s; }
        .status-pending { background: #f59e0b; animation: pulse 2s infinite; }

        @keyframes scaleIn {
            0% { transform: scale(0); }
            100% { transform: scale(1); }
        }
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        .order-details {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin: 30px 0;
            text-align: left;
        }
        .btn-home {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 40px;
            border-radius: 10px;
            text-decoration: none;
            display: inline-block;
            margin-top: 20px;
            font-weight: 600;
            transition: transform 0.3s;
        }
        .btn-home:hover {
            transform: translateY(-2px);
            color: white;
        }
    </style>
</head>
<body>
    <div class="result-container">
        <?php if ($paymentStatus == 'approved' || $paymentStatus == 'paid'): ?>
            <div class="status-icon status-success">
                <i class="fa fa-check"></i>
            </div>
            <h1 style="color: #10b981; margin-bottom: 10px;">Paiement Réussi !</h1>
            <p style="color: #666; font-size: 18px;">Votre commande a été confirmée</p>

            <?php if ($orderId > 0): ?>
            <div class="order-details">
                <p><strong>Numéro de commande :</strong> #<?php echo str_pad($orderId, 6, '0', STR_PAD_LEFT); ?></p>
                <p><strong>ID Transaction :</strong> <?php echo htmlspecialchars($transactionId); ?></p>
                <p><strong>Statut :</strong> <span style="color: #10b981; font-weight: 600;">Payé</span></p>
            </div>
            <?php endif; ?>

            <div style="background: #d1fae5; padding: 15px; border-radius: 10px; margin: 20px 0;">
                <p style="color: #065f46; margin: 0;">
                    <i class="fa fa-envelope"></i> Un email de confirmation vous a été envoyé.
                </p>
            </div>

        <?php elseif ($paymentStatus == 'declined' || $paymentStatus == 'failed'): ?>
            <div class="status-icon status-error">
                <i class="fa fa-times"></i>
            </div>
            <h1 style="color: #ef4444; margin-bottom: 10px;">Paiement Échoué</h1>
            <p style="color: #666; font-size: 18px;"><?php echo htmlspecialchars($paymentMessage); ?></p>

            <div style="background: #fee2e2; padding: 15px; border-radius: 10px; margin: 20px 0;">
                <p style="color: #991b1b; margin: 0;">
                    <i class="fa fa-exclamation-circle"></i> Veuillez réessayer ou contacter le support.
                </p>
            </div>

        <?php else: ?>
            <div class="status-icon status-pending">
                <i class="fa fa-clock-o"></i>
            </div>
            <h1 style="color: #f59e0b; margin-bottom: 10px;">Paiement en Attente</h1>
            <p style="color: #666; font-size: 18px;"><?php echo htmlspecialchars($paymentMessage); ?></p>

            <div style="background: #fef3c7; padding: 15px; border-radius: 10px; margin: 20px 0;">
                <p style="color: #92400e; margin: 0;">
                    <i class="fa fa-info-circle"></i> Votre paiement est en cours de traitement.
                </p>
            </div>
        <?php endif; ?>

        <a href="index.php" class="btn-home">
            <i class="fa fa-home"></i> Retour à l'accueil
        </a>

        <?php if ($orderId > 0): ?>
        <a href="user_dashboard.php" style="display: block; margin-top: 15px; color: #667eea;">
            <i class="fa fa-dashboard"></i> Voir mes commandes
        </a>
        <?php endif; ?>
    </div>
</body>
</html>
