<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['order_id'])) {
    header("Location: index.php");
    exit();
}

$orderId = intval($_GET['order_id']);
$paymentMethod = $_GET['payment'] ?? 'unknown';

global $pdo;
try {
    if (!$pdo) {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
    
    // Récupérer les détails de la commande
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ? AND user_id = ?");
    $stmt->execute([$orderId, $_SESSION['user_id']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        header("Location: index.php");
        exit();
    }
    
} catch (PDOException $e) {
    die("Erreur : " . $e->getMessage());
}

$paymentNames = [
    'mtn' => 'MTN Mobile Money',
    'moov' => 'Moov Money',
    'wave' => 'Wave',
    'card' => 'Carte Bancaire',
    'cash' => 'Paiement en Espèces'
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation de commande - YANIXX STORE</title>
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
        .confirmation-container {
            background: white;
            border-radius: 20px;
            padding: 50px;
            max-width: 600px;
            text-align: center;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        }
        .success-icon {
            width: 100px;
            height: 100px;
            background: #10b981;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            animation: scaleIn 0.5s ease;
        }
        .success-icon i {
            font-size: 50px;
            color: white;
        }
        @keyframes scaleIn {
            from { transform: scale(0); }
            to { transform: scale(1); }
        }
        h1 {
            color: #10b981;
            font-weight: 800;
            margin-bottom: 20px;
        }
        .order-details {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 15px;
            margin: 30px 0;
            text-align: left;
        }
        .order-details p {
            margin: 10px 0;
            font-size: 16px;
        }
        .order-details strong {
            color: #667eea;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 40px;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 700;
            text-decoration: none;
            display: inline-block;
            margin: 10px;
        }
        .btn-secondary {
            background: #6b7280;
            color: white;
            padding: 15px 40px;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 700;
            text-decoration: none;
            display: inline-block;
            margin: 10px;
        }
    </style>
</head>
<body>
    <div class="confirmation-container">
        <div class="success-icon">
            <i class="fa fa-check"></i>
        </div>
        
        <h1>Commande Confirmée !</h1>
        <p style="font-size: 18px; color: #666;">Merci pour votre achat. Votre commande a été enregistrée avec succès.</p>
        
        <div class="order-details">
            <p><strong>Numéro de commande :</strong> #<?php echo str_pad($orderId, 6, '0', STR_PAD_LEFT); ?></p>
            <p><strong>Montant total :</strong> <?php echo number_format($order['total_amount'], 0, ',', ' '); ?> CFA</p>
            <p><strong>Mode de paiement :</strong> <?php echo $paymentNames[$paymentMethod] ?? 'Non spécifié'; ?></p>
            <p><strong>Statut :</strong> <span style="color: #f59e0b;">En attente de traitement</span></p>
            <p><strong>Date de commande :</strong> <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></p>
        </div>
        
        <?php if ($paymentMethod === 'wave'): ?>
            <div style="background: #f0fdf4; padding: 30px; border-radius: 15px; margin: 20px 0; text-align: center;">
                <p style="color: #065f46; font-weight: 600; margin-bottom: 20px; font-size: 18px;">
                    <i class="fa fa-qrcode" style="font-size: 30px;"></i><br>
                    Paiement Wave
                </p>
                
                <div style="background: white; padding: 30px; border-radius: 15px; display: inline-block; box-shadow: 0 4px 12px rgba(0,0,0,0.1); max-width: 450px;">
                    <h4 style="color: #00d9a3; margin-bottom: 20px;">📱 Scannez pour payer</h4>
                    
                    <!-- QR Code Wave -->
                    <div style="background: white; padding: 20px; border-radius: 12px; margin: 20px auto; display: inline-block; border: 3px solid #00d9a3;">
                        <?php 
                        $qr_path = 'img/wave_qr.png';
                        if (file_exists($qr_path)): 
                        ?>
                            <img src="<?php echo $qr_path; ?>" alt="QR Code Wave YANIXX STORE" style="width: 250px; height: 250px; display: block;">
                        <?php else: ?>
                            <div style="width: 250px; height: 250px; display: flex; align-items: center; justify-content: center; background: #f0fdf4; border: 2px dashed #00d9a3; border-radius: 8px;">
                                <div style="text-align: center; padding: 20px;">
                                    <i class="fa fa-qrcode" style="font-size: 60px; color: #00d9a3; margin-bottom: 15px;"></i>
                                    <p style="color: #00d9a3; font-weight: 600; margin: 0;">QR Code Wave</p>
                                    <p style="color: #666; font-size: 12px; margin: 10px 0;">Placez wave_qr.png dans le dossier img/</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div style="text-align: center; margin: 20px 0;">
                        <p style="color: #00d9a3; font-weight: 700; font-size: 16px; margin: 5px 0;">YANIXX STORE</p>
                        <p style="color: #666; font-size: 14px; margin: 5px 0;">Scannez avec votre application Wave</p>
                    </div>
                    
                    <div style="background: #fef3c7; padding: 20px; border-radius: 12px; margin: 20px 0;">
                        <p style="color: #92400e; font-size: 14px; margin-bottom: 10px;">Montant à payer :</p>
                        <p style="font-size: 36px; font-weight: 700; color: #e7ab3c; margin: 0;"><?php echo number_format($order['total_amount'], 0, ',', ' '); ?> CFA</p>
                    </div>
                    
                    <div style="background: #e5e7eb; padding: 15px; border-radius: 8px; margin: 20px 0;">
                        <p style="font-size: 12px; color: #666; margin: 0;">Référence de commande</p>
                        <p style="font-weight: 700; font-size: 18px; margin: 5px 0; color: #333;">CMD<?php echo str_pad($orderId, 6, '0', STR_PAD_LEFT); ?></p>
                    </div>
                    
                    <div style="background: #dbeafe; padding: 15px; border-radius: 8px; margin-top: 20px;">
                        <p style="color: #1e40af; margin: 0; font-size: 13px;">
                            <i class="fa fa-info-circle"></i> 
                            Après le scan, confirmez le paiement dans votre app Wave. Votre commande sera validée automatiquement.
                        </p>
                    </div>
                </div>
                
                <p style="color: #666; font-size: 14px; margin-top: 20px;">
                    Commande #<?php echo str_pad($orderId, 6, '0', STR_PAD_LEFT); ?> | <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?>
                </p>
            </div>
        <?php elseif (in_array($paymentMethod, ['mtn', 'moov'])): ?>
            <div style="background: #fef3c7; padding: 20px; border-radius: 10px; margin: 20px 0;">
                <p style="color: #92400e; margin: 0;">
                    <i class="fa fa-info-circle"></i> 
                    <strong>Instructions de paiement :</strong><br>
                    Vous recevrez un message sur votre téléphone pour confirmer le paiement via <?php echo $paymentNames[$paymentMethod]; ?>.
                </p>
            </div>
        <?php elseif ($paymentMethod === 'cash'): ?>
            <div style="background: #d1fae5; padding: 20px; border-radius: 10px; margin: 20px 0;">
                <p style="color: #065f46; margin: 0;">
                    <i class="fa fa-info-circle"></i> 
                    <strong>Paiement à la livraison :</strong><br>
                    Préparez le montant exact. Le livreur vous contactera bientôt.
                </p>
            </div>
        <?php endif; ?>
        
        <div style="margin-top: 30px;">
            <a href="user_dashboard.php" class="btn-primary">
                <i class="fa fa-dashboard"></i> Voir mes commandes
            </a>
            <a href="shop.php" class="btn-secondary">
                <i class="fa fa-shopping-bag"></i> Continuer mes achats
            </a>
        </div>
    </div>
</body>
</html>
