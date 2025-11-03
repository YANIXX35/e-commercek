<?php
/**
 * Routeur de Paiement - YANIXX STORE
 * Redirige vers le bon processeur selon le mode de paiement choisi
 */

session_start();
require_once 'config.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=cart.php");
    exit();
}

// Vérifier si c'est une requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['process_payment'])) {
    header("Location: cart.php");
    exit();
}

// Récupérer le mode de paiement
$paymentMethod = isset($_POST['payment_method']) ? trim($_POST['payment_method']) : '';

// Log pour débogage
error_log("Payment Router - Method: " . $paymentMethod);
error_log("Payment Router - POST Data: " . print_r($_POST, true));

// Router vers le bon processeur selon le mode de paiement
switch ($paymentMethod) {
    case 'paiementpro':
        // PaiementPro CI (Automatique)
        require_once 'paiementpro_payment.php';
        break;
        
    case 'mobilemoney':
        // Mobile Money Manuel
        require_once 'mobilemoney_payment.php';
        break;
        
    case 'cash':
        // Paiement en espèces (à la livraison)
        require_once 'cash_payment.php';
        break;
        
    default:
        // Mode de paiement non reconnu
        $_SESSION['error'] = "Mode de paiement non valide. Veuillez sélectionner un mode de paiement.";
        header("Location: cart.php");
        exit();
}
?>
