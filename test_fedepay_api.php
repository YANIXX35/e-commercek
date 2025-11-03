<?php
// Test simple des clés API Fedepay
require_once 'fedepay_simple_config.php';

echo "<h1>Test des clés API Fedepay</h1>";

// Récupérer les clés
$publicKey = FedepayConfigSimple::getPublicKey();
$secretKey = FedepayConfigSimple::getSecretKey();
$apiUrl = FedepayConfigSimple::getApiUrl();
$baseUrl = FedepayConfigSimple::getBaseUrl();

echo "<h2>Configuration actuelle :</h2>";
echo "<p><strong>Clé publique :</strong> " . substr($publicKey, 0, 20) . "...</p>";
echo "<p><strong>Clé secrète :</strong> " . substr($secretKey, 0, 20) . "...</p>";
echo "<p><strong>URL API :</strong> $apiUrl</p>";
echo "<p><strong>URL Base :</strong> $baseUrl</p>";
echo "<p><strong>Environnement :</strong> " . FedepayConfigSimple::getEnvironment() . "</p>";

// Test 1: Authentification basique
echo "<h2>Test 1: Authentification basique</h2>";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $apiUrl . '/me');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $publicKey
]);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "<p><strong>Code HTTP :</strong> $httpCode</p>";
if ($httpCode == 200) {
    echo "<p style='color: green;'>✅ Authentification réussie</p>";
    $result = json_decode($response, true);
    if (isset($result['name'])) {
        echo "<p><strong>Nom du compte :</strong> " . $result['name'] . "</p>";
    }
} else {
    echo "<p style='color: red;'>❌ Échec d'authentification</p>";
    echo "<p><strong>Réponse :</strong></p>";
    echo "<pre>" . htmlspecialchars($response) . "</pre>";
}

// Test 2: Création de transaction
echo "<h2>Test 2: Création de transaction de test</h2>";

$testData = [
    'amount' => 100,
    'currency' => ['iso' => 'XOF'],
    'description' => 'Test YANIXX STORE',
    'customer' => [
        'firstname' => 'Test',
        'lastname' => 'User',
        'email' => 'test@example.com',
        'phone_number' => [
            'number' => '0100000000',
            'country' => 'CI'
        ]
    ],
    'callback_url' => 'http://localhost/malefashion-master/fedepay_callback_simple.php',
    'return_url' => 'http://localhost/malefashion-master/fedepay_return.php',
    'transaction_id' => 'TEST_' . time(),
    'payment_methods' => ['card'],
    'mode' => FedepayConfigSimple::getEnvironment()
];

echo "<p><strong>Données envoyées :</strong></p>";
echo "<pre>" . json_encode($testData, JSON_PRETTY_PRINT) . "</pre>";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $apiUrl . '/transactions');
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($testData));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $publicKey
]);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "<p><strong>Code HTTP :</strong> $httpCode</p>";

if ($httpCode == 201) {
    echo "<p style='color: green;'>✅ Transaction créée avec succès</p>";
    $result = json_decode($response, true);
    if (isset($result['url'])) {
        echo "<p><strong>Lien de paiement :</strong> <a href='" . $result['url'] . "' target='_blank'>Tester le paiement</a></p>";
    }
    echo "<p><strong>Réponse complète :</strong></p>";
    echo "<pre>" . json_encode($result, JSON_PRETTY_PRINT) . "</pre>";
} else {
    echo "<p style='color: red;'>❌ Échec de création de transaction</p>";
    echo "<p><strong>Réponse d'erreur :</strong></p>";
    echo "<pre>" . htmlspecialchars($response) . "</pre>";

    // Suggestions
    echo "<h3>Suggestions pour corriger :</h3>";
    echo "<ul>";
    if ($httpCode == 401) {
        echo "<li>Vérifiez que vos clés API sont correctes</li>";
        echo "<li>Assurez-vous d'utiliser l'environnement sandbox</li>";
        echo "<li>Contactez Fedepay pour vérifier vos clés</li>";
    }
    if ($httpCode == 422) {
        echo "<li>Vérifiez le format des données JSON</li>";
        echo "<li>Assurez-vous que tous les champs requis sont présents</li>";
    }
    echo "<li>Vérifiez les logs PHP pour plus de détails</li>";
    echo "<li>Testez avec de vraies clés API Fedepay</li>";
    echo "</ul>";
}

echo "<hr>";
echo "<h2>Actions recommandées :</h2>";
echo "<ol>";
echo "<li>Si les tests échouent, vérifiez vos clés API dans le fichier .env</li>";
echo "<li>Assurez-vous d'utiliser des clés sandbox pour les tests</li>";
echo "<li>Contactez le support Fedepay si nécessaire</li>";
echo "<li>Pour la production, changez FEDEPAY_ENVIRONMENT=live</li>";
echo "</ol>";
?>
