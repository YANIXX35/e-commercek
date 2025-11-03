<?php
session_start();
require_once 'config.php';
require_once 'sendmail.php';

// Vérifier connexion
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$error = '';

// Connexion PDO
global $pdo;
try {
    if (!$pdo) {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
} catch (Exception $e) {
    $error = "Connexion à la base de données échouée.";
}

// Récupérer panier
try {
    $stmt = $pdo->prepare("
        SELECT c.cart_id, c.quantity, p.product_id, p.name, p.price
        FROM cart c
        JOIN products p ON c.product_id = p.product_id
        WHERE c.user_id = ? AND p.deleted = 0
    ");
    $stmt->execute([$userId]);
    $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($cartItems)) {
        header("Location: cart.php");
        exit();
    }

    $total = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $cartItems));

    // Infos utilisateur
    $stmt = $pdo->prepare("SELECT username, email FROM users WHERE user_id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $error = "Impossible de charger le panier.";
}

// Traitement du paiement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_payment'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $paymentMethod = $_POST['payment_method'] ?? '';

    if (empty($name) || empty($email) || empty($phone) || empty($address) || empty($paymentMethod)) {
        $error = "Tous les champs sont obligatoires.";
    } else {
        try {
            // Créer commande
            $stmt = $pdo->prepare("
                INSERT INTO orders 
                (user_id, status, total_amount, shipping_address, payment_method, customer_name, customer_email, customer_phone, created_at)
                VALUES (?, 'pending', ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$userId, $total, $address, $paymentMethod, $name, $email, $phone]);
            $orderId = $pdo->lastInsertId();

            // Ajouter articles
            foreach ($cartItems as $item) {
                $stmt = $pdo->prepare("
                    INSERT INTO order_items (order_id, product_id, quantity, price)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$orderId, $item['product_id'], $item['quantity'], $item['price']]);
            }

            // Vider panier
            $pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$userId]);

            // Générer facture
            $itemsHtml = '';
            foreach ($cartItems as $item) {
                $itemsHtml .= "
                    <tr>
                        <td style='padding:10px; border-bottom:1px solid #eee;'>" . htmlspecialchars($item['name']) . "</td>
                        <td style='padding:10px; text-align:center;'>{$item['quantity']}</td>
                        <td style='padding:10px; text-align:right;'>" . number_format($item['price'], 0, ',', ' ') . " CFA</td>
                        <td style='padding:10px; text-align:right;'>" . number_format($item['price'] * $item['quantity'], 0, ',', ' ') . " CFA</td>
                    </tr>
                ";
            }

            $facture = "
            <div style='font-family:Arial,sans-serif; max-width:600px; margin:auto; border:1px solid #eee; padding:20px; border-radius:10px;'>
                <h2 style='color:#e7ab3c; text-align:center;'>FACTURE - COMMANDE #$orderId</h2>
                <p><strong>Client :</strong> " . htmlspecialchars($name) . "<br>
                   <strong>Email :</strong> " . htmlspecialchars($email) . "<br>
                   <strong>Téléphone :</strong> " . htmlspecialchars($phone) . "<br>
                   <strong>Adresse :</strong> " . nl2br(htmlspecialchars($address)) . "<br>
                   <strong>Paiement :</strong> " . htmlspecialchars($paymentMethod) . "</p>
                <table width='100%' style='border-collapse:collapse; margin:20px 0;'>
                    <thead>
                        <tr style='background:#f8f9fa;'>
                            <th style='padding:10px; text-align:left; border-bottom:2px solid #ddd;'>Produit</th>
                            <th style='padding:10px; text-align:center; border-bottom:2px solid #ddd;'>Qté</th>
                            <th style='padding:10px; text-align:right; border-bottom:2px solid #ddd;'>Prix</th>
                            <th style='padding:10px; text-align:right; border-bottom:2px solid #ddd;'>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        $itemsHtml
                        <tr>
                            <td colspan='3' style='padding:15px; text-align:right; font-weight:bold; font-size:18px;'>TOTAL</td>
                            <td style='padding:15px; text-align:right; font-weight:bold; color:#e7ab3c; font-size:18px;'>" . number_format($total, 0, ',', ' ') . " CFA</td>
                        </tr>
                    </tbody>
                </table>
                <p style='text-align:center; color:#666; font-size:14px;'>Merci pour votre achat !</p>
            </div>
            ";

            // Envoyer email
            $subject = "Votre commande #$orderId est confirmée !";
            $body = "<h1>Merci $name !</h1><p>Votre commande a été reçue avec succès.</p><hr>$facture";
            sendMail($email, $name, $subject, $body);

            // Redirection
            header("Location: order_confirmation.php?order_id=$orderId");
            exit();

        } catch (PDOException $e) {
            error_log("SQL Error: " . $e->getMessage());
            $error = "Erreur de base de données. Vérifiez les colonnes de la table `orders`.";
        } catch (Exception $e) {
            error_log("Error: " . $e->getMessage());
            $error = "Une erreur est survenue.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finaliser votre commande</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #e7ab3c;
            --danger: #dc3545;
            --light: #f8f9fa;
            --gray: #6c757d;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Nunito Sans', sans-serif;
            background: var(--light);
            padding: 20px;
            color: #333;
        }
        .container {
            max-width: 520px;
            margin: 20px auto;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }
        .header {
            background: var(--primary);
            color: white;
            padding: 28px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 26px;
            font-weight: 700;
        }
        .header p {
            margin: 8px 0 0;
            font-size: 15px;
            opacity: 0.9;
        }
        .content {
            padding: 32px;
        }
        .error {
            background: #fde8e8;
            color: var(--danger);
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 600;
            border: 1px solid #f5c6cb;
        }
        .form-group {
            margin-bottom: 18px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #444;
        }
        input[type="text"],
        input[type="email"],
        input[type="tel"],
        textarea {
            width: 100%;
            padding: 14px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 16px;
            transition: border 0.3s;
        }
        input:focus, textarea:focus {
            outline: none;
            border-color: var(--primary);
        }
        textarea {
            height: 110px;
            resize: none;
        }
        .payment-methods {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin: 25px 0;
        }
        .method {
            background: #f8f9fa;
            border: 2px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
        }
        .method:hover {
            border-color: var(--primary);
            background: #fff8f0;
        }
        .method.selected {
            border-color: var(--primary);
            background: #fff8f0;
            box-shadow: 0 0 0 3px rgba(231, 171, 60, 0.2);
        }
        .method input {
            display: none;
        }
        .total {
            text-align: center;
            font-size: 22px;
            font-weight: 800;
            color: var(--primary);
            margin: 25px 0;
            padding: 15px;
            background: #fff8f0;
            border-radius: 12px;
        }
        .btn-pay {
            width: 100%;
            padding: 18px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 14px;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.3s;
        }
        .btn-pay:hover {
            background: #d89a2c;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #667eea;
            font-size: 14px;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Finaliser votre commande</h1>
            <p>Choisissez votre mode de paiement</p>
        </div>

        <div class="content">
            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="post" id="paymentForm">
                <div class="form-group">
                    <label>Nom complet</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                </div>

                <div class="form-group">
                    <label>Téléphone</label>
                    <input type="tel" name="phone" placeholder="ex: 07 77 77 77 77" pattern="[0-9]{8,10}" required>
                </div>

                <div class="form-group">
                    <label>Adresse complète de livraison</label>
                    <textarea name="address" placeholder="Quartier, rue, ville..." required></textarea>
                </div>

                <label><strong>Méthode de paiement</strong></label>
                <div class="payment-methods">
                    <label class="method" onclick="selectMethod('Wave')">
                        <input type="radio" name="payment_method" value="Wave" required>
                        <div>Wave</div>
                    </label>
                    <label class="method" onclick="selectMethod('Moov Money')">
                        <input type="radio" name="payment_method" value="Moov Money">
                        <div>Moov Money</div>
                    </label>
                    <label class="method" onclick="selectMethod('Orange Money')">
                        <input type="radio" name="payment_method" value="Orange Money">
                        <div>Orange Money</div>
                    </label>
                    <label class="method" onclick="selectMethod('Virement bancaire')">
                        <input type="radio" name="payment_method" value="Virement bancaire">
                        <div>Virement bancaire</div>
                    </label>
                </div>

                <div class="total">
                    Total : <?php echo number_format($total, 0, ',', ' '); ?> CFA
                </div>

                <button type="submit" name="process_payment" class="btn-pay">
                    Confirmer & Payer
                </button>
            </form>

            <a href="cart.php" class="back-link">Retour au panier</a>
        </div>
    </div>

    <script>
        function selectMethod(value) {
            document.querySelectorAll('.method').forEach(m => m.classList.remove('selected'));
            const selected = document.querySelector(`input[value="${value}"]`);
            selected.parentElement.classList.add('selected');
            selected.checked = true;
        }
    </script>
</body>
</html>