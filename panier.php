<?php
session_start();
require_once 'config.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];

global $pdo;
try {
    if (!$pdo) {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    // Gérer les actions du panier
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        // Ajouter au panier
        if (isset($_POST['add_to_cart'])) {
            $productId = intval($_POST['product_id']);
            $quantity = intval($_POST['quantity']) ?: 1;
            
            // Vérifier si le produit existe déjà dans le panier
            $stmt = $pdo->prepare("SELECT cart_id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$userId, $productId]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($existing) {
                // Mettre à jour la quantité
                $newQuantity = $existing['quantity'] + $quantity;
                $stmt = $pdo->prepare("UPDATE cart SET quantity = ?, updated_at = NOW() WHERE cart_id = ?");
                $stmt->execute([$newQuantity, $existing['cart_id']]);
            } else {
                // Ajouter nouveau produit
                $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity, created_at) VALUES (?, ?, ?, NOW())");
                $stmt->execute([$userId, $productId, $quantity]);
            }
            
            header("Location: panier.php?message=Produit ajouté au panier");
            exit;
        }
        
        // Mettre à jour la quantité
        if (isset($_POST['update_quantity'])) {
            $cartId = intval($_POST['cart_id']);
            $quantity = intval($_POST['quantity']);
            
            if ($quantity > 0) {
                $stmt = $pdo->prepare("UPDATE cart SET quantity = ?, updated_at = NOW() WHERE cart_id = ? AND user_id = ?");
                $stmt->execute([$quantity, $cartId, $userId]);
            }
            
            header("Location: panier.php?message=Quantité mise à jour");
            exit;
        }
        
        // Supprimer du panier
        if (isset($_POST['remove_from_cart'])) {
            $cartId = intval($_POST['cart_id']);
            $stmt = $pdo->prepare("DELETE FROM cart WHERE cart_id = ? AND user_id = ?");
            $stmt->execute([$cartId, $userId]);
            
            header("Location: panier.php?message=Produit retiré du panier");
            exit;
        }
        
        // Vider le panier
        if (isset($_POST['clear_cart'])) {
            $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            header("Location: panier.php?message=Panier vidé");
            exit;
        }
    }

    // Récupérer les produits du panier
    $stmt = $pdo->prepare("
        SELECT c.cart_id, c.quantity, p.product_id, p.name, p.price, p.photo, p.stock, u.username as seller
        FROM cart c
        JOIN products p ON c.product_id = p.product_id
        LEFT JOIN users u ON p.user_id = u.user_id
        WHERE c.user_id = ? AND p.deleted = 0
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$userId]);
    $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculer le total
    $total = 0;
    foreach ($cartItems as $item) {
        $total += $item['price'] * $item['quantity'];
    }

} catch (PDOException $e) {
    die("Erreur : " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Panier - YANIXX STORE</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            font-family: 'Nunito Sans', sans-serif;
            background-color: #f8f9fa;
        }
        .cart-container {
            max-width: 1200px;
            margin: 50px auto;
            padding: 20px;
        }
        .cart-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        .cart-item {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .cart-item img {
            width: 100px;
            height: 100px;
            object-fit: contain;
            border-radius: 8px;
            background: #f8f9fa;
        }
        .cart-item-details {
            flex: 1;
        }
        .cart-item-name {
            font-weight: 700;
            font-size: 18px;
            color: #333;
        }
        .cart-item-seller {
            font-size: 14px;
            color: #666;
        }
        .cart-item-price {
            font-size: 20px;
            color: #e7ab3c;
            font-weight: 700;
        }
        .quantity-control {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .quantity-btn {
            width: 35px;
            height: 35px;
            border: none;
            background: #667eea;
            color: white;
            border-radius: 5px;
            cursor: pointer;
            font-size: 18px;
        }
        .quantity-btn:hover {
            background: #5568d3;
        }
        .quantity-input {
            width: 60px;
            text-align: center;
            border: 2px solid #e5e7eb;
            border-radius: 5px;
            padding: 5px;
        }
        .cart-summary {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .btn-checkout {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.3s;
        }
        .btn-checkout:hover {
            transform: translateY(-2px);
        }
        .btn-danger {
            background: #ef4444;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
        }
        .success-message {
            background: #d1fae5;
            color: #065f46;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="cart-container">
        <div class="cart-header">
            <h1><i class="fa fa-shopping-cart"></i> Mon Panier</h1>
            <p>Gérez vos articles avant de passer commande</p>
        </div>

        <?php if (isset($_GET['message'])): ?>
            <div class="success-message"><?php echo htmlspecialchars($_GET['message']); ?></div>
        <?php endif; ?>

        <?php if (empty($cartItems)): ?>
            <div class="text-center" style="background: white; padding: 50px; border-radius: 15px;">
                <i class="fa fa-shopping-cart" style="font-size: 80px; color: #ccc;"></i>
                <h3>Votre panier est vide</h3>
                <p>Ajoutez des produits pour commencer vos achats</p>
                <a href="shop.php" class="btn btn-primary">Continuer mes achats</a>
            </div>
        <?php else: ?>
            <div class="row">
                <div class="col-lg-8">
                    <?php foreach ($cartItems as $item): ?>
                        <div class="cart-item">
                            <img src="<?php echo htmlspecialchars($item['photo']) ?: 'img/product/placeholder.jpg'; ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                            
                            <div class="cart-item-details">
                                <div class="cart-item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                <div class="cart-item-seller"><i class="fa fa-user"></i> Vendeur: <?php echo htmlspecialchars($item['seller']); ?></div>
                                <div class="cart-item-price"><?php echo number_format($item['price'], 0, ',', ' '); ?> CFA</div>
                            </div>
                            
                            <div class="quantity-control">
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                    <input type="hidden" name="quantity" value="<?php echo max(1, $item['quantity'] - 1); ?>">
                                    <button type="submit" name="update_quantity" class="quantity-btn">-</button>
                                </form>
                                
                                <input type="number" class="quantity-input" value="<?php echo $item['quantity']; ?>" readonly>
                                
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                    <input type="hidden" name="quantity" value="<?php echo $item['quantity'] + 1; ?>">
                                    <button type="submit" name="update_quantity" class="quantity-btn">+</button>
                                </form>
                            </div>
                            
                            <form method="post" style="display: inline;">
                                <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                <button type="submit" name="remove_from_cart" class="btn-danger" onclick="return confirm('Retirer ce produit ?');">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                    
                    <form method="post" style="margin-top: 20px;">
                        <button type="submit" name="clear_cart" class="btn btn-danger" onclick="return confirm('Vider tout le panier ?');">
                            <i class="fa fa-trash"></i> Vider le panier
                        </button>
                    </form>
                </div>
                
                <div class="col-lg-4">
                    <div class="cart-summary">
                        <h3>Résumé de la commande</h3>
                        <hr>
                        <div style="display: flex; justify-content: space-between; margin: 15px 0;">
                            <span>Sous-total</span>
                            <strong><?php echo number_format($total, 0, ',', ' '); ?> CFA</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin: 15px 0;">
                            <span>Livraison</span>
                            <strong>Gratuite</strong>
                        </div>
                        <hr>
                        <div style="display: flex; justify-content: space-between; font-size: 24px; color: #e7ab3c; font-weight: 700;">
                            <span>Total</span>
                            <span><?php echo number_format($total, 0, ',', ' '); ?> CFA</span>
                        </div>
                        <hr>
                        <a href="paiement.php" class="btn-checkout">
                            <i class="fa fa-credit-card"></i> Passer au paiement
                        </a>
                        <a href="shop.php" class="btn btn-secondary" style="width: 100%; margin-top: 10px;">
                            <i class="fa fa-arrow-left"></i> Continuer mes achats
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
