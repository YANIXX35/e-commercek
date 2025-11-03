<?php
header('Content-Type: application/json');

// Clé API Gemini
$api_key = "AIzaSyD4OeYDi4LV49duqwAaLI93yODX2ojYnFw";

function askGemini($message) {
    global $api_key;

    // ✅ Utilisation de gemini-2.0-flash (stable, sans thinking mode)
    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=" . $api_key;

    // Contexte spécifique pour YANIXX STORE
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
            "maxOutputTokens" => 2048,  // ✅ Augmenté de 500 à 2048
            "topP" => 0.8,
            "topK" => 40
        ],
        "safetySettings" => [
            [
                "category" => "HARM_CATEGORY_HARASSMENT",
                "threshold" => "BLOCK_MEDIUM_AND_ABOVE"
            ],
            [
                "category" => "HARM_CATEGORY_HATE_SPEECH",
                "threshold" => "BLOCK_MEDIUM_AND_ABOVE"
            ],
            [
                "category" => "HARM_CATEGORY_SEXUALLY_EXPLICIT",
                "threshold" => "BLOCK_MEDIUM_AND_ABOVE"
            ],
            [
                "category" => "HARM_CATEGORY_DANGEROUS_CONTENT",
                "threshold" => "BLOCK_MEDIUM_AND_ABOVE"
            ]
        ]
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json"
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if (curl_errno($ch)) {
        $error = curl_error($ch);
        curl_close($ch);
        return [
            'success' => false,
            'error' => "Erreur de connexion: " . $error
        ];
    }

    curl_close($ch);

    $result = json_decode($response, true);

    // Vérifier si la réponse contient une erreur
    if (isset($result['error'])) {
        return [
            'success' => false,
            'error' => "Erreur API (" . $result['error']['code'] . "): " . $result['error']['message']
        ];
    }

    // Extraire la réponse
    if (isset($result["candidates"][0]["content"]["parts"][0]["text"])) {
        return [
            'success' => true,
            'reply' => $result["candidates"][0]["content"]["parts"][0]["text"]
        ];
    } else {
        return [
            'success' => false,
            'error' => "Réponse invalide de l'API. Code HTTP: " . $httpCode,
            'debug' => $result
        ];
    }
}

// Traiter la requête POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST["message"])) {
    $userMessage = trim($_POST["message"]);
    
    if (empty($userMessage)) {
        echo json_encode([
            'success' => false,
            'error' => 'Message vide'
        ]);
        exit;
    }

    $response = askGemini($userMessage);
    echo json_encode($response);
    exit;
}

// Si accès direct sans POST
echo json_encode([
    'success' => false,
    'error' => 'Méthode non autorisée'
]);
?>