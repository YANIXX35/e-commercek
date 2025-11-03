<?php
session_start();
require_once 'config.php';

$orderId = $_GET['order_id'] ?? 0;
if (!$orderId || !isset($_SESSION['user_id'])) {
    header("Location: cart.php");
    exit();
}

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("
        SELECT o.*, u.username, u.email 
        FROM orders o 
        JOIN users u ON o.user_id = u.user_id 
        WHERE o.order_id = ? AND o.user_id = ?
    ");
    $stmt->execute([$orderId, $_SESSION['user_id']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        header("Location: cart.php");
        exit();
    }

    $stmt = $pdo->prepare("
        SELECT oi.*, p.name 
        FROM order_items oi 
        JOIN products p ON oi.product_id = p.product_id 
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$orderId]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    die("Erreur");
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commande Confirmée</title>
    <style>
        body { font-family: Arial; background: #f8f9fa; padding: 40px; }
        .container { max-width: 600px; margin: auto; background: white; padding: 40px; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); text-align: center; }
        .success { color: #28a745; font-size: 60px; }
        h1 { color: #e7ab3c; }
        .order-id { font-size: 24px; font-weight: bold; color: #333; }
        .btn { display: inline-block; margin: 20px; padding: 12px 30px; background: #e7ab3c; color: white; text-decoration: none; border-radius: 8px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="success">✓</div>
        <h1>Commande Confirmée !</h1>
        <p class="order-id">#<?php echo $orderId; ?></p>
        <p>Un email avec les détails vous a été envoyé à <strong><?php echo htmlspecialchars($order['email']); ?></strong></p>
        <p>Statut actuel : <strong style="color:#e7ab3c;">En attente</strong></p>
        <a href="index.php" class="btn">Retour à l'accueil</a>
        <a href="dashboard.php" class="btn" style="background:#667eea;">Mon compte</a>
    </div>
</body>
</html>