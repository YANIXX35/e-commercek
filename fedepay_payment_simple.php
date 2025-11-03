<?php
// Version simplifiée Fedepay sans SDK - Utilise directement l'API HTTP
session_start();
require_once 'config.php';
require_once 'fedepay_simple_config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?message=Veuillez vous connecter pour effectuer un paiement");
    exit();
}

// Vérifier si c'est une requête de paiement Fedepay
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['payment_method']) && $_POST['payment_method'] === 'fedepay') {
    $userId = $_SESSION['user_id'];
    $totalAmount = floatval($_POST['total_amount']);
    $customerPhone = trim($_POST['customer_phone']);
    $customerName = trim($_POST['customer_name']);
    $customerEmail = trim($_POST['customer_email']);
    $customerCity = trim($_POST['customer_city']);
    $address = trim($_POST['address']);

    // Validation des données
    if (empty($customerName) || empty($customerEmail) || empty($customerPhone) || empty($customerCity) || empty($address)) {
        header("Location: cart.php?error=" . urlencode("Veuillez remplir tous les champs"));
        exit();
    }

    if ($totalAmount <= 0) {
        header("Location: cart.php?error=" . urlencode("Montant invalide"));
        exit();
    }

    global $pdo;
    try {
        if (!$pdo) {
            $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        }

        // Créer la commande
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, status, total_amount, created_at) VALUES (?, 'pending', ?, NOW())");
        $stmt->execute([$userId, $totalAmount]);
        $orderId = $pdo->lastInsertId();

        // Récupérer les produits du panier
        $stmt = $pdo->prepare("
            SELECT c.cart_id, c.quantity, p.product_id, p.name, p.price
            FROM cart c
            JOIN products p ON c.product_id = p.product_id
            WHERE c.user_id = ?
        ");
        $stmt->execute([$userId]);
        $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Ajouter les produits à la commande
        foreach ($cartItems as $item) {
            $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmt->execute([$orderId, $item['product_id'], $item['quantity'], $item['price']]);
        }

        // Générer un ID de transaction unique
        $transactionId = 'YAN_' . $orderId . '_' . time() . '_' . rand(100, 999);

        // Préparer les données pour Fedepay selon la documentation officielle
        $fedepayData = [
            'amount' => (int)$totalAmount,
            'currency' => 'XOF',
            'description' => 'Paiement commande YANIXX STORE #' . str_pad($orderId, 6, '0', STR_PAD_LEFT),
            'customer' => [
                'name' => $customerName,
                'email' => $customerEmail,
                'phone_number' => $customerPhone,
                'city' => $customerCity,
                'country' => 'CI'
            ],
            'custom_data' => [
                'order_id' => $orderId,
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
                'customer_city' => $customerCity,
                'customer_address' => $address
            ],
            'callback_url' => 'https://' . $_SERVER['HTTP_HOST'] . '/malefashion-master/fedepay_callback_simple.php',
            'return_url' => 'https://' . $_SERVER['HTTP_HOST'] . '/malefashion-master/fedepay_return.php?transaction_id=' . $transactionId,
            'cancel_url' => 'https://' . $_SERVER['HTTP_HOST'] . '/malefashion-master/cart.php',
            'transaction_id' => $transactionId,
            'payment_methods' => ['mtn_ci', 'moov_ci', 'orange_ci', 'card'],
            'mode' => 'test' // Changer en 'live' pour la production
        ];

        // Récupérer les clés API depuis la configuration
        $publicKey = FedepayConfigSimple::getPublicKey();
        $apiUrl = FedepayConfigSimple::getApiUrl();

        // Créer la requête cURL pour Fedepay
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl . '/transactions');
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fedepayData));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $publicKey
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Pour les tests locaux

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        // Log pour déboguer
        error_log("Fedepay Request: " . json_encode($fedepayData));
        error_log("Fedepay Response: " . $response);
        error_log("HTTP Code: " . $httpCode);

        if ($curlError) {
            error_log("cURL Error: " . $curlError);
            header("Location: cart.php?error=" . urlencode("Erreur de connexion à Fedepay"));
            exit();
        }

        $result = json_decode($response, true);

        if ($httpCode == 201 && isset($result['url'])) {
            // Sauvegarder l'ID de transaction
            $stmt = $pdo->prepare("UPDATE orders SET transaction_id = ? WHERE order_id = ?");
            $stmt->execute([$transactionId, $orderId]);

            // Envoyer email de confirmation
            $subject = "Confirmation de commande #" . str_pad($orderId, 6, '0', STR_PAD_LEFT);
            $body = "
                <h2>Merci pour votre commande !</h2>
                <p>Bonjour <strong>{$customerName}</strong>,</p>
                <p>Votre commande a été enregistrée avec succès.</p>
                <h3>Détails de la commande :</h3>
                <ul>
                    <li><strong>Numéro de commande :</strong> #" . str_pad($orderId, 6, '0', STR_PAD_LEFT) . "</li>
                    <li><strong>Montant total :</strong> " . number_format($totalAmount, 0, ',', ' ') . " CFA</li>
                    <li><strong>Mode de paiement :</strong> Fedepay (Mobile Money, Carte)</li>
                    <li><strong>Numéro de téléphone :</strong> {$customerPhone}</li>
                    <li><strong>Adresse de livraison :</strong> {$address}, {$customerCity}</li>
                </ul>
                <p>Vous allez être redirigé vers la page de paiement sécurisée Fedepay.</p>
                <p>Cordialement,<br>L'équipe YANIXX STORE</p>
            ";
            sendMail($customerEmail, $customerName, $subject, $body);

            // Rediriger vers la page de paiement Fedepay
            header("Location: " . $result['url']);
            exit();

        } else {
            $errorMessage = isset($result['message']) ? $result['message'] : "Erreur lors de l'initialisation du paiement";
            error_log("Fedepay Error: " . $errorMessage);
            header("Location: cart.php?error=" . urlencode("Erreur Fedepay: " . $errorMessage));
            exit();
        }

    } catch (Exception $e) {
        error_log("Fedepay Exception: " . $e->getMessage());
        header("Location: cart.php?error=" . urlencode("Erreur système: " . $e->getMessage()));
        exit();
    }
} else {
    header("Location: cart.php");
    exit();
}
?>
