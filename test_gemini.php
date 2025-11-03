<?php
/**
 * Fichier de test pour vérifier que l'API Gemini fonctionne
 * Accède à ce fichier dans ton navigateur: http://localhost/test_gemini.php
 */

$api_key = "AIzaSyD4OeYDi4LV49duqwAaLI93yODX2ojYnFw";

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Test API Gemini</title>";
echo "<style>body{font-family:Arial,sans-serif;max-width:900px;margin:40px auto;padding:20px;background:#f5f5f5;}";
echo "h1{color:#1e3a8a;border-bottom:3px solid #3b82f6;padding-bottom:10px;}";
echo "h2{color:#333;margin-top:30px;}pre{background:#fff;padding:15px;border-radius:8px;overflow:auto;border-left:4px solid #3b82f6;}";
echo ".success{color:#059669;font-weight:bold;}.error{color:#dc2626;font-weight:bold;}.warning{color:#f59e0b;font-weight:bold;}";
echo ".badge{display:inline-block;padding:5px 10px;border-radius:5px;margin:5px 0;}</style></head><body>";

echo "<h1>🔍 Test de l'API Gemini</h1>";
echo "<hr>";

// Test 1: Vérifier la clé API
echo "<h2>1️⃣ Clé API</h2>";
echo "<div class='badge' style='background:#e0e7ff;'>Clé: " . substr($api_key, 0, 20) . "..." . substr($api_key, -5) . "</div><br>";
echo "<div class='badge' style='background:#dbeafe;'>Longueur: " . strlen($api_key) . " caractères</div>";

// Test 2: Liste des modèles disponibles
echo "<h2>2️⃣ Modèles disponibles</h2>";
$modelsUrl = "https://generativelanguage.googleapis.com/v1beta/models?key=" . $api_key;
$ch = curl_init($modelsUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$modelsResponse = curl_exec($ch);
curl_close($ch);

$models = json_decode($modelsResponse, true);
if (isset($models['models'])) {
    echo "<p class='success'>✅ Connexion API réussie !</p>";
    echo "<p>Modèles supportant generateContent :</p><ul>";
    foreach ($models['models'] as $model) {
        if (in_array('generateContent', $model['supportedGenerationMethods'] ?? [])) {
            echo "<li><strong>" . $model['name'] . "</strong></li>";
        }
    }
    echo "</ul>";
} else {
    echo "<p class='error'>❌ Impossible de récupérer la liste des modèles</p>";
}

// Test 3: Tester avec gemini-2.5-flash
echo "<h2>3️⃣ Test avec gemini-2.5-flash</h2>";

$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . $api_key;

$data = [
    "contents" => [
        [
            "parts" => [
                ["text" => "Dis bonjour et présente-toi en tant qu'assistant de YANIXX STORE en une phrase."]
            ]
        ]
    ],
    "generationConfig" => [
        "temperature" => 0.7,
        "maxOutputTokens" => 200
    ]
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);

echo "<p><strong>Code HTTP:</strong> <span class='badge' style='background:" . ($httpCode == 200 ? "#d1fae5" : "#fee2e2") . ";'>" . $httpCode . "</span></p>";

if ($curlError) {
    echo "<p class='error'>❌ Erreur cURL: " . $curlError . "</p>";
}

curl_close($ch);

// Test 4: Analyser la réponse
echo "<h2>4️⃣ Analyse de la réponse</h2>";
$result = json_decode($response, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo "<p class='error'>❌ Erreur de parsing JSON: " . json_last_error_msg() . "</p>";
} else {
    echo "<p class='success'>✅ JSON valide</p>";
    
    if (isset($result['error'])) {
        echo "<p class='error'>❌ Erreur API:</p>";
        echo "<pre style='background:#fee2e2;border-left-color:#dc2626;'>";
        echo "Code: " . $result['error']['code'] . "\n";
        echo "Message: " . $result['error']['message'] . "\n";
        echo "Status: " . $result['error']['status'];
        echo "</pre>";
    } elseif (isset($result["candidates"][0]["content"]["parts"][0]["text"])) {
        echo "<p class='success'>✅ Réponse extraite avec succès !</p>";
        echo "<div style='background:#d1fae5;padding:20px;border-radius:8px;margin-top:10px;border-left:4px solid #059669;'>";
        echo "<strong>🤖 Gemini répond :</strong><br><br>";
        echo nl2br(htmlspecialchars($result["candidates"][0]["content"]["parts"][0]["text"]));
        echo "</div>";
    } else {
        echo "<p class='warning'>⚠️ Structure de réponse inattendue</p>";
        echo "<pre style='background:#fef3c7;border-left-color:#f59e0b;'>";
        print_r($result);
        echo "</pre>";
    }
}

echo "<h3>📄 Réponse brute complète :</h3>";
echo "<pre style='max-height:300px;'>";
echo htmlspecialchars($response);
echo "</pre>";

// Test 5: Extensions PHP
echo "<h2>5️⃣ Extensions PHP requises</h2>";
$extensions = ['curl', 'json', 'openssl'];
foreach ($extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "<p class='success'>✅ " . $ext . " : Installée</p>";
    } else {
        echo "<p class='error'>❌ " . $ext . " : Non installée</p>";
    }
}

echo "<hr>";
echo "<div style='background:#dbeafe;padding:20px;border-radius:8px;margin-top:30px;'>";
echo "<strong>📊 Résumé du diagnostic :</strong><br><br>";
if ($httpCode == 200 && isset($result["candidates"][0]["content"]["parts"][0]["text"])) {
    echo "<p class='success' style='font-size:18px;'>✅ TOUT FONCTIONNE ! L'API Gemini est opérationnelle.</p>";
    echo "<p>Tu peux maintenant utiliser le chatbot sur ton site.</p>";
} else {
    echo "<p class='error' style='font-size:18px;'>❌ Il y a un problème.</p>";
    echo "<p>Vérifie les erreurs ci-dessus pour identifier le problème.</p>";
}
echo "</div>";

echo "</body></html>";
?>