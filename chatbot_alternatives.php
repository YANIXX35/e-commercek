<?php
/**
 * CHATBOT AVEC FALLBACK AUTOMATIQUE
 * Essaye plusieurs modèles si l'un échoue
 */

header('Content-Type: application/json');
$api_key = "AIzaSyD4OeYDi4LV49duqwAaLI93yODX2ojYnFw";

function askGemini($message, $model = null) {
    global $api_key;

    // Liste des modèles à essayer (du plus performant au plus stable)
    $availableModels = [
        "gemini-2.5-flash",              // ✅ Rapide et nouveau
        "gemini-2.5-pro",                // ✅ Plus puissant
        "gemini-2.0-flash",              // ✅ Stable
        "gemini-flash-latest",           // ✅ Toujours à jour
        "gemini-pro-latest",             // ✅ Fallback ultime
    ];

    // Si aucun modèle spécifié, utilise le premier
    if (!$model) {
        $model = $availableModels[0];
    }

    $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . $api_key;

    $context = "Tu es un assistant virtuel pour YANIXX STORE, une boutique de mode en ligne. Tu dois être amical, professionnel et aider les clients avec leurs questions sur les produits, les commandes, les livraisons, etc. Réponds de manière concise et claire en français.";
    
    $fullMessage = $context . "\n\nClient: " . $message;

    $data = [
        "contents" => [
            [
                "parts" => [
                    ["text" => $fullMessage]
                ]
            ]
        ],
        "generationConfig" => [
            "temperature" => 0.7,
            "maxOutputTokens" => 500,
            "topP" => 0.8,
            "topK" => 40
        ],
        "safetySettings" => [
            ["category" => "HARM_CATEGORY_HARASSMENT", "threshold" => "BLOCK_MEDIUM_AND_ABOVE"],
            ["category" => "HARM_CATEGORY_HATE_SPEECH", "threshold" => "BLOCK_MEDIUM_AND_ABOVE"],
            ["category" => "HARM_CATEGORY_SEXUALLY_EXPLICIT", "threshold" => "BLOCK_MEDIUM_AND_ABOVE"],
            ["category" => "HARM_CATEGORY_DANGEROUS_CONTENT", "threshold" => "BLOCK_MEDIUM_AND_ABOVE"]
        ]
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if (curl_errno($ch)) {
        curl_close($ch);
        return ['success' => false, 'error' => curl_error($ch), 'model' => $model];
    }

    curl_close($ch);
    $result = json_decode($response, true);

    if (isset($result['error'])) {
        return ['success' => false, 'error' => $result['error']['message'], 'model' => $model, 'code' => $result['error']['code']];
    }

    if (isset($result["candidates"][0]["content"]["parts"][0]["text"])) {
        return [
            'success' => true, 
            'reply' => $result["candidates"][0]["content"]["parts"][0]["text"], 
            'model' => $model
        ];
    }

    return ['success' => false, 'error' => "Réponse invalide", 'model' => $model];
}

// Fonction avec fallback automatique
function askGeminiWithFallback($message) {
    $models = [
        "gemini-2.5-flash",
        "gemini-2.5-pro",
        "gemini-2.0-flash",
        "gemini-flash-latest",
        "gemini-pro-latest"
    ];
    
    $errors = [];
    
    foreach ($models as $model) {
        $response = askGemini($message, $model);
        
        if ($response['success']) {
            return $response;
        }
        
        // Enregistrer l'erreur pour debug
        $errors[] = $model . ": " . ($response['error'] ?? 'Inconnu');
    }

    // Si tous les modèles échouent
    return [
        'success' => false, 
        'error' => 'Tous les modèles ont échoué',
        'details' => $errors
    ];
}

// Traiter la requête POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST["message"])) {
    $userMessage = trim($_POST["message"]);
    
    if (empty($userMessage)) {
        echo json_encode(['success' => false, 'error' => 'Message vide']);
        exit;
    }

    $response = askGeminiWithFallback($userMessage);
    echo json_encode($response);
    exit;
}

// Si accès direct sans POST
echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']);
?>