<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Fedepay - YANIXX STORE</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <style>
        body {
            font-family: 'Nunito Sans', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .test-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            max-width: 800px;
            width: 100%;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            text-align: left;
        }
        .fedepay-logo {
            width: 150px;
            height: 60px;
            background: linear-gradient(135deg, #FF6B35 0%, #F7931E 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            color: white;
            font-weight: 900;
            font-size: 24px;
        }
        .result-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
            border-left: 4px solid #FF6B35;
        }
        .success { border-left-color: #10b981; background: #d1fae5; }
        .error { border-left-color: #ef4444; background: #fee2e2; }
        .code {
            font-family: 'Courier New', monospace;
            background: #f1f5f9;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <div class="test-container">
        <div class="fedepay-logo">
            FEDEPAY TEST
        </div>

        <h1 style="color: #333; margin-bottom: 10px;">Test de l'intégration Fedepay</h1>
        <p style="color: #666; margin-bottom: 30px;">Diagnostic complet de l'API Fedepay</p>

        <?php
        require_once 'fedepay_simple_config.php';

        echo "<h3>1. Configuration des clés API</h3>";
        echo "<div class='result-box'>";
        echo "<p><strong>Clé publique:</strong> " . substr(FedepayConfigSimple::getPublicKey(), 0, 20) . "...</p>";
        echo "<p><strong>Environnement:</strong> " . FedepayConfigSimple::getEnvironment() . "</p>";
        echo "<p><strong>URL API:</strong> " . FedepayConfigSimple::getApiUrl() . "</p>";
        echo "</div>";

        echo "<h3>2. Test d'authentification</h3>";

        $publicKey = FedepayConfigSimple::getPublicKey();
        $apiUrl = FedepayConfigSimple::getApiUrl();

        // Test d'authentification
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

        if ($httpCode == 200) {
            echo "<div class='result-box success'>";
            echo "<h4>✅ Authentification réussie</h4>";
            $result = json_decode($response, true);
            if (isset($result['name'])) {
                echo "<p><strong>Nom du compte:</strong> " . $result['name'] . "</p>";
            }
            echo "</div>";
        } else {
            echo "<div class='result-box error'>";
            echo "<h4>❌ Erreur d'authentification (HTTP $httpCode)</h4>";
            echo "<p><strong>Réponse:</strong></p>";
            echo "<div class='code'>" . htmlspecialchars($response) . "</div>";
            echo "</div>";
        }

        echo "<h3>3. Test de création de transaction</h3>";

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
            'callback_url' => 'http://' . $_SERVER['HTTP_HOST'] . '/malefashion-master/fedepay_callback_simple.php',
            'return_url' => 'http://' . $_SERVER['HTTP_HOST'] . '/malefashion-master/fedepay_return.php',
            'transaction_id' => 'TEST_' . time(),
            'payment_methods' => ['card'],
            'mode' => 'sandbox'
        ];

        echo "<p><strong>Données envoyées:</strong></p>";
        echo "<div class='code'>" . json_encode($testData, JSON_PRETTY_PRINT) . "</div>";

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

        if ($httpCode == 201) {
            echo "<div class='result-box success'>";
            echo "<h4>✅ Transaction créée avec succès</h4>";
            $result = json_decode($response, true);
            if (isset($result['url'])) {
                echo "<p><strong>Lien de paiement:</strong> <a href='" . $result['url'] . "' target='_blank' style='color: #FF6B35;'>Tester le paiement</a></p>";
            }
            echo "<p><strong>Réponse complète:</strong></p>";
            echo "<div class='code'>" . json_encode($result, JSON_PRETTY_PRINT) . "</div>";
            echo "</div>";
        } else {
            echo "<div class='result-box error'>";
            echo "<h4>❌ Échec de création de transaction (HTTP $httpCode)</h4>";
            echo "<p><strong>Réponse d'erreur:</strong></p>";
            echo "<div class='code'>" . htmlspecialchars($response) . "</div>";

            // Suggestions de correction
            echo "<h5>Suggestions de correction:</h5>";
            echo "<ul>";
            if ($httpCode == 401) {
                echo "<li>Vérifiez que vos clés API sont correctes</li>";
                echo "<li>Assurez-vous d'utiliser l'environnement sandbox</li>";
            }
            if ($httpCode == 422) {
                echo "<li>Vérifiez le format des données JSON</li>";
                echo "<li>Assurez-vous que tous les champs requis sont présents</li>";
            }
            echo "<li>Contactez le support Fedepay si le problème persiste</li>";
            echo "</ul>";
            echo "</div>";
        }

        echo "<hr>";
        echo "<h3>4. Actions recommandées</h3>";
        echo "<div class='result-box'>";
        echo "<ul>";
        echo "<li><strong>Pour l'environnement de production:</strong> Changez <code>FEDEPAY_ENVIRONMENT=live</code> dans le fichier .env</li>";
        echo "<li><strong>Pour les vraies clés API:</strong> Remplacez les clés sandbox par vos clés de production</li>";
        echo "<li><strong>Pour déboguer:</strong> Vérifiez les logs PHP pour plus de détails</li>";
        echo "<li><strong>Pour tester:</strong> Utilisez le lien de paiement généré ci-dessus</li>";
        echo "</ul>";
        echo "</div>";
        ?>

        <div style="text-align: center; margin-top: 30px;">
            <a href="cart.php" class="btn-pay" style="background: #6b7280; text-decoration: none; display: inline-block;">
                <i class="fa fa-arrow-left"></i> Retour au panier
            </a>
        </div>
    </div>
</body>
</html>
