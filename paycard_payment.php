<?php
session_start();
require_once 'config.php';
require_once 'paycard_config.php';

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
$paymentMethod = isset($_POST['payment_method']) ? trim($_POST['payment_method']) : '';

// Validation des données
if (empty($customerName) || empty($customerEmail) || empty($customerPhone) || empty($address)) {
    $_SESSION['error'] = "Veuillez remplir tous les champs obligatoires.";
    header("Location: cart.php");
    exit();
}

if (empty($paymentMethod)) {
    $_SESSION['error'] = "Veuillez sélectionner un mode de paiement.";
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
        VALUES (?, ?, ?, 'pending', 'pending', ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([
        $userId, 
        $totalAmount,
        'paycard_' . $paymentMethod,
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
    
    // Préparer les données pour PayCard
    $reference = 'YAN_' . $orderId . '_' . time();
    
    // Construire le payload pour l'API PayCard
    $paymentData = [
        'amount' => (int)$totalAmount,
        'currency' => 'GNF', // Franc Guinéen (ou XOF pour CFA)
        'reference' => $reference,
        'description' => 'Commande #' . $orderId . ' - YANIXX STORE',
        'customer' => [
            'name' => $customerName,
            'email' => $customerEmail,
            'phone' => $customerPhone
        ],
        'payment_method' => $paymentMethod,
        'callback_url' => PAYCARD_CALLBACK_URL . '?order_id=' . $orderId,
        'cancel_url' => PAYCARD_CANCEL_URL,
        'auto_redirect' => PAYCARD_AUTO_REDIRECT,
        'redirect_with_get' => PAYCARD_REDIRECT_WITH_GET,
        'metadata' => [
            'order_id' => $orderId,
            'user_id' => $userId,
            'customer_city' => $customerCity,
            'address' => $address
        ]
    ];
    
    // Log pour débogage
    error_log("PayCard Request: " . json_encode($paymentData));
    
    // Envoyer la requête à PayCard via cURL
    $ch = curl_init(PAYCARD_PAYMENT_ENDPOINT);
    
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($paymentData),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . PAYCARD_API_KEY
        ],
        CURLOPT_TIMEOUT => PAYCARD_TIMEOUT,
        CURLOPT_SSL_VERIFYPEER => true
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    // Log de la réponse
    error_log("PayCard Response Code: " . $httpCode);
    error_log("PayCard Response: " . $response);
    
    if ($curlError) {
        error_log("PayCard cURL Error: " . $curlError);
        throw new Exception("Erreur de connexion à PayCard: " . $curlError);
    }
    
    $result = json_decode($response, true);
    
    // Vérifier la réponse de PayCard
    if ($httpCode === 200 || $httpCode === 201) {
        if (isset($result['success']) && $result['success'] === true) {
            // Succès - Récupérer l'URL de paiement
            $paymentUrl = $result['data']['payment_url'] ?? $result['payment_url'] ?? null;
            $paymentToken = $result['data']['token'] ?? $result['token'] ?? $reference;
            
            if (!$paymentUrl) {
                throw new Exception("URL de paiement non reçue de PayCard");
            }
            
            // Mettre à jour la commande avec le token
            $stmt = $pdo->prepare("
                UPDATE orders 
                SET payment_token = ? 
                WHERE order_id = ?
            ");
            $stmt->execute([$paymentToken, $orderId]);
            
            // Sauvegarder l'ID de commande dans la session
            $_SESSION['pending_order_id'] = $orderId;
            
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
                    <p>Montant total: " . number_format($totalAmount, 0, ',', ' ') . " GNF</p>
                    <p>Mode de paiement: " . htmlspecialchars($paymentMethod) . "</p>
                    <p>Vous allez être redirigé vers la page de paiement PayCard.</p>
                    <p>Merci de votre confiance !</p>
                    <p>L'équipe YANIXX STORE</p>
                ";
                sendEmail($customerEmail, $customerName, $emailSubject, $emailMessage);
            }
            
            // Rediriger vers la page de paiement PayCard
            header("Location: " . $paymentUrl);
            exit();
            
        } else {
            // Erreur dans la réponse
            $errorMessage = $result['message'] ?? $result['error'] ?? 'Erreur inconnue';
            throw new Exception($errorMessage);
        }
    } else {
        // Code HTTP d'erreur
        $errorMessage = $result['message'] ?? $result['error'] ?? 'Erreur HTTP ' . $httpCode;
        throw new Exception($errorMessage);
    }
    
} catch (Exception $e) {
    error_log("PayCard Payment Error: " . $e->getMessage());
    
    // Supprimer la commande en cas d'erreur
    if (isset($orderId)) {
        $stmt = $pdo->prepare("DELETE FROM orders WHERE order_id = ?");
        $stmt->execute([$orderId]);
        
        $stmt = $pdo->prepare("DELETE FROM order_items WHERE order_id = ?");
        $stmt->execute([$orderId]);
    }
    
    $_SESSION['error'] = "Erreur de paiement: " . $e->getMessage();
    header("Location: cart.php");
    exit();
}
