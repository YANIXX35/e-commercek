<?php
session_start();
require_once 'config.php';
require_once 'paydunya_config.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=cart.php");
    exit();
}

// Vérifier si c'est une requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: cart.php");
    exit();
}

// Récupérer les données du formulaire
$userId = $_SESSION['user_id'];
$totalAmount = floatval($_POST['total_amount']);
$customerName = trim($_POST['customer_name']);
$customerEmail = trim($_POST['customer_email']);
$customerPhone = trim($_POST['customer_phone']);
$customerCity = trim($_POST['customer_city']);
$address = trim($_POST['address']);

// Validation des données
if (empty($customerName) || empty($customerEmail) || empty($customerPhone) || empty($address)) {
    $_SESSION['error'] = "Veuillez remplir tous les champs obligatoires.";
    header("Location: cart.php");
    exit();
}

if ($totalAmount <= 0) {
    $_SESSION['error'] = "Le montant de la commande est invalide.";
    header("Location: cart.php");
    exit();
}

try {
    global $pdo;
    
    // Récupérer les articles du panier
    $stmt = $pdo->prepare("
        SELECT c.*, p.name, p.price, p.photo 
        FROM cart c 
        JOIN products p ON c.product_id = p.product_id 
        WHERE c.user_id = ?
    ");
    $stmt->execute([$userId]);
    $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($cartItems)) {
        $_SESSION['error'] = "Votre panier est vide.";
        header("Location: cart.php");
        exit();
    }
    
    // Créer la commande dans la base de données
    $stmt = $pdo->prepare("
        INSERT INTO orders (user_id, total_amount, payment_method, payment_status, status, 
                           customer_name, customer_email, customer_phone, customer_city, address, created_at) 
        VALUES (?, ?, 'paydunya', 'pending', 'pending', ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([
        $userId, 
        $totalAmount, 
        $customerName, 
        $customerEmail, 
        $customerPhone, 
        $customerCity, 
        $address
    ]);
    
    $orderId = $pdo->lastInsertId();
    
    // Ajouter les articles de la commande
    $stmt = $pdo->prepare("
        INSERT INTO order_items (order_id, product_id, quantity, price) 
        VALUES (?, ?, ?, ?)
    ");
    
    foreach ($cartItems as $item) {
        $stmt->execute([
            $orderId,
            $item['product_id'],
            $item['quantity'],
            $item['price']
        ]);
    }
    
    // Initialiser PayDunya
    // Note: Vous devez télécharger le SDK PayDunya depuis https://github.com/paydunya/paydunya-php
    // et le placer dans le dossier paydunya-php/
    
    // Pour l'instant, créons une implémentation simple avec cURL
    $invoiceData = [
        'invoice' => [
            'total_amount' => $totalAmount,
            'description' => 'Commande #' . $orderId . ' - YANIXX STORE'
        ],
        'store' => [
            'name' => PAYDUNYA_STORE_NAME,
            'tagline' => PAYDUNYA_STORE_TAGLINE,
            'phone' => PAYDUNYA_STORE_PHONE,
            'logo_url' => PAYDUNYA_STORE_LOGO,
            'website_url' => PAYDUNYA_STORE_WEBSITE
        ],
        'actions' => [
            'cancel_url' => PAYDUNYA_CANCEL_URL,
            'return_url' => PAYDUNYA_RETURN_URL . '?order_id=' . $orderId,
            'callback_url' => PAYDUNYA_CALLBACK_URL
        ],
        'custom_data' => [
            'order_id' => $orderId,
            'user_id' => $userId,
            'customer_name' => $customerName,
            'customer_email' => $customerEmail,
            'customer_phone' => $customerPhone
        ]
    ];
    
    // Ajouter les items
    $items = [];
    foreach ($cartItems as $item) {
        $items[] = [
            'name' => $item['name'],
            'quantity' => $item['quantity'],
            'unit_price' => $item['price'],
            'total_price' => $item['price'] * $item['quantity'],
            'description' => 'Produit #' . $item['product_id']
        ];
    }
    $invoiceData['invoice']['items'] = $items;
    
    // Envoyer la requête à PayDunya
    $apiUrl = PAYDUNYA_MODE === 'live' 
        ? 'https://app.paydunya.com/api/v1/checkout-invoice/create'
        : 'https://app.paydunya.com/sandbox-api/v1/checkout-invoice/create';
    
    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($invoiceData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'PAYDUNYA-MASTER-KEY: ' . PAYDUNYA_MASTER_KEY,
        'PAYDUNYA-PRIVATE-KEY: ' . PAYDUNYA_PRIVATE_KEY,
        'PAYDUNYA-TOKEN: ' . PAYDUNYA_TOKEN
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    // Log de la réponse pour débogage
    error_log("PayDunya Response: " . $response);
    error_log("HTTP Code: " . $httpCode);
    
    $result = json_decode($response, true);
    
    if ($httpCode === 200 && isset($result['response_code']) && $result['response_code'] === '00') {
        // Succès - Mettre à jour la commande avec le token PayDunya
        $paydunyaToken = $result['token'];
        $paymentUrl = $result['response_text'];
        
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET payment_token = ?, payment_url = ? 
            WHERE order_id = ?
        ");
        $stmt->execute([$paydunyaToken, $paymentUrl, $orderId]);
        
        // Vider le panier
        $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->execute([$userId]);
        
        // Envoyer un email de confirmation (optionnel)
        if (file_exists('sendmail.php')) {
            require_once 'sendmail.php';
            $emailSubject = "Confirmation de commande #" . $orderId;
            $emailMessage = "
                <h2>Merci pour votre commande !</h2>
                <p>Bonjour " . htmlspecialchars($customerName) . ",</p>
                <p>Votre commande #" . $orderId . " a été créée avec succès.</p>
                <p>Montant total: " . number_format($totalAmount, 0, ',', ' ') . " CFA</p>
                <p>Veuillez cliquer sur le lien ci-dessous pour procéder au paiement:</p>
                <p><a href='" . htmlspecialchars($paymentUrl) . "'>Payer maintenant</a></p>
                <p>Merci de votre confiance !</p>
                <p>L'équipe YANIXX STORE</p>
            ";
            sendEmail($customerEmail, $customerName, $emailSubject, $emailMessage);
        }
        
        // Rediriger vers la page de paiement PayDunya
        header("Location: " . $paymentUrl);
        exit();
        
    } else {
        // Erreur
        $errorMessage = isset($result['response_text']) ? $result['response_text'] : 'Erreur lors de la création de la facture PayDunya';
        error_log("PayDunya Error: " . $errorMessage);
        
        // Supprimer la commande en cas d'erreur
        $stmt = $pdo->prepare("DELETE FROM orders WHERE order_id = ?");
        $stmt->execute([$orderId]);
        
        $_SESSION['error'] = "Erreur de paiement: " . $errorMessage;
        header("Location: cart.php");
        exit();
    }
    
} catch (Exception $e) {
    error_log("PayDunya Payment Error: " . $e->getMessage());
    $_SESSION['error'] = "Une erreur est survenue lors du traitement de votre paiement.";
    header("Location: cart.php");
    exit();
}
