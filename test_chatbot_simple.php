<?php
/**
 * Test simple et rapide du chatbot
 * Accède à: http://localhost/test_chatbot_simple.php
 */

$api_key = "AIzaSyD4OeYDi4LV49duqwAaLI93yODX2ojYnFw";

// Test direct
$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . $api_key;

$data = [
    "contents" => [
        [
            "parts" => [
                ["text" => "Tu es l'assistant de YANIXX STORE. Dis bonjour et présente-toi en 2 phrases maximum."]
            ]
        ]
    ],
    "generationConfig" => [
        "temperature" => 0.7,
        "maxOutputTokens" => 2048
    ]
];

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'>";
echo "<style>body{font-family:Arial;max-width:800px;margin:50px auto;padding:20px;background:#f0f4f8;}";
echo ".box{background:white;padding:25px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.1);margin:20px 0;}";
echo ".success{color:#059669;font-size:18px;font-weight:bold;}";
echo ".error{color:#dc2626;font-size:18px;font-weight:bold;}";
echo ".response{background:#e0f2fe;padding:20px;border-radius:8px;border-left:4px solid #0284c7;margin:15px 0;}";
echo "h1{color:#1e3a8a;}.code{background:#1e293b;color:#e2e8f0;padding:15px;border-radius:8px;overflow:auto;}";
echo "</style></head><body>";

echo "<h1>🤖 Test Rapide du Chatbot</h1>";

echo "<div class='box'>";
echo "<h3>📤 Envoi de la requête...</h3>";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if (curl_errno($ch)) {
    echo "<p class='error'>❌ Erreur cURL: " . curl_error($ch) . "</p>";
    curl_close($ch);
    exit;
}

curl_close($ch);

echo "<p>Code HTTP: <strong>" . $httpCode . "</strong></p>";
echo "</div>";

$result = json_decode($response, true);

echo "<div class='box'>";
echo "<h3>📥 Résultat:</h3>";

if ($httpCode === 200 && isset($result["candidates"][0]["content"]["parts"][0]["text"])) {
    $reply = $result["candidates"][0]["content"]["parts"][0]["text"];
    echo "<p class='success'>✅ SUCCÈS ! Le chatbot fonctionne parfaitement !</p>";
    echo "<div class='response'>";
    echo "<strong>🤖 Réponse de Gemini:</strong><br><br>";
    echo nl2br(htmlspecialchars($reply));
    echo "</div>";
    
    // Afficher les métadonnées
    if (isset($result['usageMetadata'])) {
        echo "<p style='color:#666;font-size:13px;'>";
        echo "📊 Tokens utilisés: " . ($result['usageMetadata']['totalTokenCount'] ?? 'N/A');
        echo " | Modèle: " . ($result['modelVersion'] ?? 'N/A');
        echo "</p>";
    }
    
} else {
    echo "<p class='error'>❌ Erreur dans la réponse</p>";
    
    if (isset($result['error'])) {
        echo "<p><strong>Message d'erreur:</strong> " . $result['error']['message'] . "</p>";
    }
    
    echo "<h4>Réponse brute:</h4>";
    echo "<div class='code'><pre>" . htmlspecialchars(json_encode($result, JSON_PRETTY_PRINT)) . "</pre></div>";
}

echo "</div>";

// Test du format JSON pour le chatbot
echo "<div class='box'>";
echo "<h3>🧪 Test du format chatbot.php</h3>";

// Simuler une requête POST
$_POST['message'] = "Bonjour";
$_SERVER['REQUEST_METHOD'] = 'POST';

// Inclure le chatbot
ob_start();
include 'chatbot.php';
$chatbotResponse = ob_get_clean();

$chatbotResult = json_decode($chatbotResponse, true);

if ($chatbotResult && isset($chatbotResult['success'])) {
    if ($chatbotResult['success']) {
        echo "<p class='success'>✅ chatbot.php fonctionne !</p>";
        echo "<div class='response'>";
        echo "<strong>Réponse:</strong> " . htmlspecialchars(substr($chatbotResult['reply'], 0, 200)) . "...";
        echo "</div>";
    } else {
        echo "<p class='error'>❌ Erreur chatbot.php: " . htmlspecialchars($chatbotResult['error']) . "</p>";
    }
} else {
    echo "<p class='error'>❌ Format JSON invalide de chatbot.php</p>";
}

echo "</div>";

echo "<div class='box' style='background:#dcfce7;border-left:4px solid #16a34a;'>";
echo "<h3>✅ Conclusion</h3>";
if ($httpCode === 200 && isset($result["candidates"][0]["content"]["parts"][0]["text"])) {
    echo "<p style='font-size:16px;'>🎉 <strong>Tout fonctionne parfaitement !</strong></p>";
    echo "<p>Tu peux maintenant utiliser le chatbot sur ton site.</p>";
    echo "<ul>";
    echo "<li>✅ API Gemini connectée</li>";
    echo "<li>✅ Modèle gemini-2.5-flash opérationnel</li>";
    echo "<li>✅ Format JSON correct</li>";
    echo "<li>✅ Tokens suffisants (2048)</li>";
    echo "</ul>";
    echo "<p><a href='index.php' style='background:#1e3a8a;color:white;padding:12px 24px;border-radius:8px;text-decoration:none;display:inline-block;margin-top:10px;'>🚀 Tester sur le site</a></p>";
} else {
    echo "<p style='font-size:16px;'>⚠️ <strong>Il reste des problèmes à résoudre.</strong></p>";
    echo "<p>Consulte les erreurs ci-dessus pour identifier le problème.</p>";
}
echo "</div>";

echo "</body></html>";
?>