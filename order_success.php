<?php
session_start();
require_once 'config.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Récupérer l'ID de commande
$orderId = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if (!$orderId) {
    header("Location: user_dashboard.php");
    exit();
}

global $pdo;

// Récupérer les détails de la commande
$stmt = $pdo->prepare("
    SELECT o.*, 
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.order_id) as items_count
    FROM orders o 
    WHERE o.order_id = ? AND o.user_id = ?
");
$stmt->execute([$orderId, $_SESSION['user_id']]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header("Location: user_dashboard.php");
    exit();
}

// Récupérer les articles de la commande
$stmt = $pdo->prepare("
    SELECT oi.*, p.name, p.photo 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.product_id 
    WHERE oi.order_id = ?
");
$stmt->execute([$orderId]);
$orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commande Confirmée - YANIXX STORE</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/style.css" type="text/css">
    <link rel="stylesheet" href="css/african-style.css">
    <style>
        .success-container {
            max-width: 800px;
            margin: 80px auto;
            padding: 40px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        .success-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            animation: scaleIn 0.5s ease-out;
        }
        .success-icon i {
            font-size: 50px;
            color: white;
        }
        @keyframes scaleIn {
            from {
                transform: scale(0);
            }
            to {
                transform: scale(1);
            }
        }
        .order-details {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 15px;
            margin: 30px 0;
        }
        .order-item {
            display: flex;
            align-items: center;
            padding: 15px;
            background: white;
            border-radius: 10px;
            margin-bottom: 10px;
        }
        .order-item img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 15px;
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-icon">
            <i class="fa fa-check"></i>
        </div>
        
        <h1 style="text-align: center; color: #2D3748; margin-bottom: 15px;">
            🎉 Commande Confirmée !
        </h1>
        
        <p style="text-align: center; color: #718096; font-size: 18px; margin-bottom: 30px;">
            Merci pour votre achat ! Votre commande a été enregistrée avec succès.
        </p>
        
        <div class="order-details">
            <h3 style="color: #2D3748; margin-bottom: 20px;">
                <i class="fa fa-shopping-bag"></i> Détails de la commande
            </h3>
            
            <div style="display: flex; justify-content: space-between; margin-bottom: 15px;">
                <span style="color: #718096;">Numéro de commande:</span>
                <strong style="color: #2D3748;">#<?php echo $orderId; ?></strong>
            </div>
            
            <div style="display: flex; justify-content: space-between; margin-bottom: 15px;">
                <span style="color: #718096;">Date:</span>
                <strong style="color: #2D3748;"><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></strong>
            </div>
            
            <div style="display: flex; justify-content: space-between; margin-bottom: 15px;">
                <span style="color: #718096;">Statut du paiement:</span>
                <strong style="color: <?php echo $order['payment_status'] === 'completed' ? '#10b981' : '#f59e0b'; ?>;">
                    <?php 
                    echo $order['payment_status'] === 'completed' ? '✓ Payé' : '⏳ En attente';
                    ?>
                </strong>
            </div>
            
            <div style="display: flex; justify-content: space-between; margin-bottom: 15px;">
                <span style="color: #718096;">Montant total:</span>
                <strong style="color: #FF6B35; font-size: 24px;">
                    <?php echo number_format($order['total_amount'], 0, ',', ' '); ?> CFA
                </strong>
            </div>
            
            <hr style="margin: 20px 0;">
            
            <h4 style="color: #2D3748; margin-bottom: 15px;">
                <i class="fa fa-box"></i> Articles commandés (<?php echo $order['items_count']; ?>)
            </h4>
            
            <?php foreach ($orderItems as $item): ?>
            <div class="order-item">
                <img src="<?php echo $item['photo'] ? htmlspecialchars($item['photo']) : 'img/product/placeholder.jpg'; ?>" 
                     alt="<?php echo htmlspecialchars($item['name']); ?>">
                <div style="flex: 1;">
                    <strong style="color: #2D3748;"><?php echo htmlspecialchars($item['name']); ?></strong>
                    <p style="color: #718096; margin: 5px 0 0 0; font-size: 14px;">
                        Quantité: <?php echo $item['quantity']; ?> × <?php echo number_format($item['price'], 0, ',', ' '); ?> CFA
                    </p>
                </div>
                <strong style="color: #FF6B35;">
                    <?php echo number_format($item['price'] * $item['quantity'], 0, ',', ' '); ?> CFA
                </strong>
            </div>
            <?php endforeach; ?>
            
            <hr style="margin: 20px 0;">
            
            <h4 style="color: #2D3748; margin-bottom: 15px;">
                <i class="fa fa-truck"></i> Informations de livraison
            </h4>
            
            <p style="color: #718096; margin: 5px 0;">
                <strong>Nom:</strong> <?php echo htmlspecialchars($order['customer_name']); ?>
            </p>
            <p style="color: #718096; margin: 5px 0;">
                <strong>Téléphone:</strong> <?php echo htmlspecialchars($order['customer_phone']); ?>
            </p>
            <p style="color: #718096; margin: 5px 0;">
                <strong>Email:</strong> <?php echo htmlspecialchars($order['customer_email']); ?>
            </p>
            <p style="color: #718096; margin: 5px 0;">
                <strong>Ville:</strong> <?php echo htmlspecialchars($order['customer_city']); ?>
            </p>
            <p style="color: #718096; margin: 5px 0;">
                <strong>Adresse:</strong> <?php echo htmlspecialchars($order['address']); ?>
            </p>
        </div>
        
        <div style="background: #e0f2fe; padding: 20px; border-radius: 10px; border-left: 4px solid #0284c7; margin-bottom: 30px;">
            <h4 style="color: #0c4a6e; margin-bottom: 10px;">
                <i class="fa fa-info-circle"></i> Que se passe-t-il maintenant ?
            </h4>
            <ul style="color: #075985; margin: 0; padding-left: 20px;">
                <li>Vous recevrez un email de confirmation à <strong><?php echo htmlspecialchars($order['customer_email']); ?></strong></li>
                <li>Votre commande sera traitée dans les 24-48 heures</li>
                <li>Vous serez contacté au <strong><?php echo htmlspecialchars($order['customer_phone']); ?></strong> pour la livraison</li>
                <li>Suivez l'état de votre commande dans votre tableau de bord</li>
            </ul>
        </div>
        
        <div style="text-align: center;">
            <a href="user_dashboard.php" class="african-btn" style="margin-right: 15px; text-decoration: none;">
                <i class="fa fa-dashboard"></i> Mon Tableau de Bord
            </a>
            <a href="shop.php" class="african-outline-btn" style="text-decoration: none; border: 2px solid #667eea; color: #667eea; padding: 15px 30px; border-radius: 50px; display: inline-block;">
                <i class="fa fa-shopping-bag"></i> Continuer mes achats
            </a>
        </div>
        
        <div style="text-align: center; margin-top: 30px; padding-top: 30px; border-top: 1px solid #e5e7eb;">
            <p style="color: #718096; margin-bottom: 15px;">
                Besoin d'aide ? Contactez-nous :
            </p>
            <a href="https://wa.me/2250143875302" target="_blank" style="color: #25D366; font-size: 18px; text-decoration: none; margin: 0 10px;">
                <i class="fa fa-whatsapp"></i> WhatsApp
            </a>
            <a href="tel:+2250143875302" style="color: #667eea; font-size: 18px; text-decoration: none; margin: 0 10px;">
                <i class="fa fa-phone"></i> Téléphone
            </a>
            <a href="mailto:contact@yanixxstore.com" style="color: #667eea; font-size: 18px; text-decoration: none; margin: 0 10px;">
                <i class="fa fa-envelope"></i> Email
            </a>
        </div>
    </div>
    
    <!-- WhatsApp Float Button -->
    <a href="https://wa.me/2250143875302?text=Bonjour,%20j'ai%20une%20question%20concernant%20ma%20commande%20%23<?php echo $orderId; ?>"
       target="_blank"
       class="whatsapp-float african-whatsapp"
       title="Contactez-nous sur WhatsApp">
        <i class="fa fa-whatsapp"></i>
    </a>
</body>
</html>
