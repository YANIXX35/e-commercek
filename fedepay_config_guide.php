<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuration Fedepay - YANIXX STORE</title>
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
        .config-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            max-width: 800px;
            width: 100%;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            text-align: center;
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
        .config-section {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 30px;
            margin: 20px 0;
            text-align: left;
        }
        .config-section h3 {
            color: #333;
            margin-bottom: 20px;
            border-bottom: 2px solid #FF6B35;
            padding-bottom: 10px;
        }
        .code-block {
            background: #2d3748;
            color: #e2e8f0;
            padding: 20px;
            border-radius: 10px;
            font-family: 'Courier New', monospace;
            margin: 15px 0;
            overflow-x: auto;
        }
        .warning {
            background: #fef3c7;
            color: #92400e;
            padding: 15px;
            border-radius: 10px;
            border-left: 4px solid #f59e0b;
            margin: 20px 0;
        }
        .success {
            background: #d1fae5;
            color: #065f46;
            padding: 15px;
            border-radius: 10px;
            border-left: 4px solid #10b981;
            margin: 20px 0;
        }
        .error {
            background: #fee2e2;
            color: #dc2626;
            padding: 15px;
            border-radius: 10px;
            border-left: 4px solid #ef4444;
            margin: 20px 0;
        }
        .btn-test {
            background: linear-gradient(135deg, #FF6B35 0%, #F7931E 100%);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 10px;
            transition: transform 0.3s;
        }
        .btn-test:hover {
            transform: translateY(-2px);
        }
        .btn-secondary {
            background: #6b7280;
        }
    </style>
</head>
<body>
    <div class="config-container">
        <div class="fedepay-logo">
            FEDEPAY CONFIG
        </div>

        <h1 style="color: #333; margin-bottom: 10px;">Configuration Fedepay</h1>
        <p style="color: #666; margin-bottom: 30px;">Guide complet pour intégrer Fedepay dans votre boutique</p>

        <div class="warning">
            <h4><i class="fa fa-exclamation-triangle"></i> Configuration requise</h4>
            <p>Avant de pouvoir accepter les paiements Fedepay, vous devez :</p>
            <ol style="margin-top: 10px;">
                <li>Créer un compte sur <a href="https://fedapay.com" target="_blank">fedapay.com</a></li>
                <li>Obtenir vos clés API (sandbox pour les tests, live pour la production)</li>
                <li>Configurer ces clés dans le fichier .env</li>
            </ol>
        </div>

        <div class="config-section">
            <h3><i class="fa fa-key"></i> Étape 1: Configuration des clés API</h3>

            <p>Modifiez le fichier <strong>.env</strong> à la racine de votre projet :</p>

            <div class="code-block">
# Configuration Fedepay<br>
FEDEPAY_PUBLIC_KEY=pk_sandbox_VOTRE_CLE_PUBLIQUE<br>
FEDEPAY_SECRET_KEY=sk_sandbox_VOTRE_CLE_SECRETE<br>
<br>
# Environnement (sandbox ou live)<br>
FEDEPAY_ENVIRONMENT=sandbox
            </div>

            <p><strong>Comment obtenir vos clés :</strong></p>
            <ol>
                <li>Allez sur <a href="https://fedapay.com/developers" target="_blank">fedapay.com/developers</a></li>
                <li>Connectez-vous à votre compte</li>
                <li>Allez dans "API Keys"</li>
                <li>Copiez vos clés sandbox (pour les tests)</li>
            </ol>
        </div>

        <div class="config-section">
            <h3><i class="fa fa-flask"></i> Étape 2: Test de l'intégration</h3>

            <p>Testez votre configuration avec ces pages :</p>

            <a href="test_fedepay_api.php" class="btn-test" target="_blank">
                <i class="fa fa-cogs"></i> Tester l'API Fedepay
            </a>

            <a href="fedepay_test.php" class="btn-test" target="_blank">
                <i class="fa fa-search"></i> Diagnostic complet
            </a>

            <p style="margin-top: 20px;"><strong>Résultats attendus :</strong></p>
            <ul>
                <li>✅ Authentification réussie</li>
                <li>✅ Création de transaction réussie</li>
                <li>✅ Lien de paiement généré</li>
            </ul>
        </div>

        <div class="config-section">
            <h3><i class="fa fa-shopping-cart"></i> Étape 3: Test du paiement complet</h3>

            <p>Une fois la configuration terminée :</p>

            <ol>
                <li>Ajoutez des produits à votre panier</li>
                <li>Connectez-vous à votre compte</li>
                <li>Allez sur le panier (/cart.php)</li>
                <li>Sélectionnez "Fedepay" comme moyen de paiement</li>
                <li>Remplissez les informations de livraison</li>
                <li>Cliquez sur "Confirmer le paiement"</li>
                <li>Choisissez votre moyen de paiement (MTN/Moov/Orange/Carte)</li>
                <li>Cliquez sur "Procéder au paiement"</li>
            </ol>

            <div class="warning">
                <strong>Note :</strong> Pour les tests, utilisez des numéros de téléphone de test fournis par Fedepay.
            </div>
        </div>

        <div class="config-section">
            <h3><i class="fa fa-rocket"></i> Étape 4: Mise en production</h3>

            <p>Quand vous êtes prêt à accepter de vrais paiements :</p>

            <div class="code-block">
# Changez l'environnement en production<br>
FEDEPAY_ENVIRONMENT=live<br>
<br>
# Remplacez les clés sandbox par les clés live<br>
FEDEPAY_PUBLIC_KEY=pk_live_VOTRE_CLE_PUBLIQUE_LIVE<br>
FEDEPAY_SECRET_KEY=sk_live_VOTRE_CLE_SECRETE_LIVE
            </div>

            <div class="error">
                <strong>⚠️ Important :</strong> Testez toujours en sandbox avant de passer en production !
            </div>
        </div>

        <div style="text-align: center; margin-top: 40px;">
            <a href="test_fedepay_api.php" class="btn-test">
                <i class="fa fa-play"></i> Commencer les tests
            </a>

            <a href="cart.php" class="btn-test btn-secondary">
                <i class="fa fa-arrow-left"></i> Retour au panier
            </a>
        </div>

        <div class="config-section" style="margin-top: 40px;">
            <h3><i class="fa fa-question-circle"></i> Besoin d'aide ?</h3>

            <p>Si vous rencontrez des problèmes :</p>
            <ul>
                <li>Vérifiez que vos clés API sont correctes</li>
                <li>Consultez les logs PHP (C:/xampp/apache/logs/error.log)</li>
                <li>Contactez le support Fedepay</li>
                <li>Vérifiez la documentation officielle</li>
            </ul>

            <p><strong>Liens utiles :</strong></p>
            <ul>
                <li><a href="https://fedapay.com/developers" target="_blank">Documentation développeur Fedepay</a></li>
                <li><a href="https://fedapay.com/support" target="_blank">Support Fedepay</a></li>
            </ul>
        </div>
    </div>
</body>
</html>
