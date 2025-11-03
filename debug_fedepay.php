<?php
// Page de débogage pour fedepay_interface.php
session_start();
require_once 'config.php';

// Vérifier si on vient du panier avec des données POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sauvegarder les données en session
    $_SESSION['fedepay_data'] = [
        'total_amount' => $_POST['total_amount'],
        'customer_name' => $_POST['customer_name'],
        'customer_email' => $_POST['customer_email'],
        'customer_phone' => $_POST['customer_phone'],
        'customer_city' => $_POST['customer_city'],
        'address' => $_POST['address']
    ];
}

echo "<h1>DÉBOGAGE - Interface Fedepay</h1>";
echo "<h2>Données SESSION:</h2>";
echo "<pre>";
print_r($_SESSION['fedepay_data'] ?? 'AUCUNE DONNÉE');
echo "</pre>";

echo "<h2>Données POST reçues:</h2>";
echo "<pre>";
print_r($_POST);
echo "</pre>";

echo "<h2>Données GET:</h2>";
echo "<pre>";
print_r($_GET);
echo "</pre>";

// Simuler le comportement de sélection de paiement
echo "<h2>Test de sélection de paiement:</h2>";
echo "<button onclick=\"selectPayment('mtn_ci')\">Sélectionner MTN</button>";
echo "<button onclick=\"selectPayment('card')\">Sélectionner Carte</button>";
echo "<div id='selectedInfo'>Aucune méthode sélectionnée</div>";

// Formulaire de test
echo "<h2>Formulaire de test:</h2>";
echo "<form method='post' action='fedepay_payment_final.php'>";
echo "<input type='hidden' name='payment_method' value='fedepay'>";
echo "<input type='hidden' name='selected_payment_method' id='testSelectedMethod' value=''>";
echo "<input type='hidden' name='total_amount' value='100'>";
echo "<input type='hidden' name='customer_name' value='Test User'>";
echo "<input type='hidden' name='customer_email' value='test@example.com'>";
echo "<input type='hidden' name='customer_phone' value='0100000000'>";
echo "<input type='hidden' name='customer_city' value='Test City'>";
echo "<input type='hidden' name='address' value='Test Address'>";
echo "<button type='submit'>Tester le paiement</button>";
echo "</form>";

echo "<script>
function selectPayment(method) {
    document.getElementById('testSelectedMethod').value = method;
    document.getElementById('selectedInfo').innerHTML = 'Méthode sélectionnée: ' + method;
    console.log('Méthode sélectionnée:', method);
}
</script>";
?>
