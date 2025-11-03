<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paiement Fedepay - YANIXX STORE</title>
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
        .fedepay-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            max-width: 600px;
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
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        .payment-method {
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        .payment-method:hover {
            border-color: #FF6B35;
            transform: translateY(-2px);
        }
        .payment-method.selected {
            border-color: #FF6B35;
            background: #fef3c7;
        }
        .payment-method input[type="radio"] {
            display: none;
        }
        .payment-method img {
            width: 50px;
            height: 50px;
            margin-bottom: 10px;
        }
        .btn-pay {
            background: linear-gradient(135deg, #FF6B35 0%, #F7931E 100%);
            color: white;
            padding: 15px 40px;
            border: none;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            margin-top: 30px;
            transition: transform 0.3s;
        }
        .btn-pay:hover {
            transform: translateY(-2px);
        }
        .btn-pay:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }
        .error-message {
            background: #fee2e2;
            color: #dc2626;
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            border-left: 4px solid #dc2626;
        }
        .order-summary {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            text-align: left;
        }
    </style>
</head>
<body>
    <div class="fedepay-container">
        <div class="fedepay-logo">
            FEDEPAY
        </div>

        <h1 style="color: #333; margin-bottom: 10px;">Paiement sécurisé</h1>
        <p style="color: #666; margin-bottom: 30px;">Choisissez votre méthode de paiement préférée</p>

        <?php
        session_start();
        require_once 'config.php';

        // Vérifier si les données sont envoyées via POST (depuis cart.php)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Sauvegarder les données dans la session pour les utiliser plus tard
            $_SESSION['fedepay_data'] = [
                'total_amount' => $_POST['total_amount'],
                'customer_name' => $_POST['customer_name'],
                'customer_email' => $_POST['customer_email'],
                'customer_phone' => $_POST['customer_phone'],
                'customer_city' => $_POST['customer_city'],
                'address' => $_POST['address']
            ];
        }

        // Afficher les erreurs si présentes
        if (isset($_GET['error'])) {
            echo '<div class="error-message">';
            echo '<i class="fa fa-exclamation-triangle"></i> ';
            echo htmlspecialchars($_GET['error']);
            echo '</div>';
        }

        // Récupérer les données
        $fedepayData = $_SESSION['fedepay_data'] ?? [];

        if (empty($fedepayData)) {
            echo '<div class="error-message">';
            echo '<i class="fa fa-exclamation-triangle"></i> ';
            echo 'Données de commande manquantes. Veuillez retourner au panier.';
            echo '</div>';
            echo '<a href="cart.php" style="background: #6b7280; color: white; padding: 12px 30px; border-radius: 8px; text-decoration: none; display: inline-block; margin-top: 20px;">';
            echo '<i class="fa fa-arrow-left"></i> Retour au panier</a>';
            exit();
        }

        $amount = floatval($fedepayData['total_amount']);
        $customerName = $fedepayData['customer_name'];
        $customerEmail = $fedepayData['customer_email'];
        $customerPhone = $fedepayData['customer_phone'];
        $customerCity = $fedepayData['customer_city'];
        $address = $fedepayData['address'];
        ?>

        <div class="order-summary">
            <h4 style="margin-bottom: 15px; color: #333;">Récapitulatif de commande</h4>
            <p><strong>Montant à payer:</strong> <span style="color: #FF6B35; font-size: 24px; font-weight: 700;"><?php echo number_format($amount, 0, ',', ' '); ?> CFA</span></p>
            <p><strong>Client:</strong> <?php echo htmlspecialchars($customerName); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($customerEmail); ?></p>
            <p><strong>Téléphone:</strong> <?php echo htmlspecialchars($customerPhone); ?></p>
        </div>

        <form method="post" action="fedepay_payment_final.php" id="paymentForm">
            <input type="hidden" name="payment_method" value="fedepay">
            <input type="hidden" name="total_amount" value="<?php echo $amount; ?>">
            <input type="hidden" name="customer_name" value="<?php echo htmlspecialchars($customerName); ?>">
            <input type="hidden" name="customer_email" value="<?php echo htmlspecialchars($customerEmail); ?>">
            <input type="hidden" name="customer_phone" value="<?php echo htmlspecialchars($customerPhone); ?>">
            <input type="hidden" name="customer_city" value="<?php echo htmlspecialchars($customerCity); ?>">
            <input type="hidden" name="address" value="<?php echo htmlspecialchars($address); ?>">

            <h5 style="margin-bottom: 20px; color: #333;">Choisissez votre méthode de paiement</h5>

            <div class="payment-methods">
                <label class="payment-method" for="mtn_ci">
                    <input type="radio" name="selected_payment_method" value="mtn_ci" id="mtn_ci" required>
                    <div style="width: 50px; height: 50px; background: #ffcc00; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px; font-weight: 900; color: #000;">MTN</div>
                    <div>MTN Mobile Money</div>
                </label>

                <label class="payment-method" for="moov_ci">
                    <input type="radio" name="selected_payment_method" value="moov_ci" id="moov_ci" required>
                    <div style="width: 50px; height: 50px; background: #0066cc; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px; font-weight: 900; color: white;">MOOV</div>
                    <div>Moov Money</div>
                </label>

                <label class="payment-method" for="orange_ci">
                    <input type="radio" name="selected_payment_method" value="orange_ci" id="orange_ci" required>
                    <div style="width: 50px; height: 50px; background: #ff6600; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px; font-weight: 900; color: white;">ORA</div>
                    <div>Orange Money</div>
                </label>

                <label class="payment-method" for="card">
                    <input type="radio" name="selected_payment_method" value="card" id="card" required>
                    <i class="fa fa-credit-card" style="font-size: 40px; color: #1e3a8a; margin-bottom: 10px;"></i>
                    <div>Carte bancaire</div>
                </label>
            </div>

            <button type="submit" class="btn-pay" id="payButton">
                <i class="fa fa-lock"></i> Procéder au paiement
            </button>
        </form>
    </div>

    <script>
        // Gestion de la sélection visuelle des méthodes de paiement
        document.querySelectorAll('input[name="selected_payment_method"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                // Désélectionner toutes les méthodes
                document.querySelectorAll('.payment-method').forEach(function(method) {
                    method.classList.remove('selected');
                });

                // Sélectionner la méthode choisie
                if (this.checked) {
                    this.closest('.payment-method').classList.add('selected');
                }
            });
        });

        // Validation avant soumission
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            var selectedPayment = document.querySelector('input[name="selected_payment_method"]:checked');

            if (!selectedPayment) {
                e.preventDefault();
                alert('Veuillez sélectionner une méthode de paiement');
                return false;
            }

            // Désactiver le bouton pour éviter les doubles soumissions
            document.getElementById('payButton').disabled = true;
            document.getElementById('payButton').innerHTML = '<i class="fa fa-spinner fa-spin"></i> Traitement...';
        });
    </script>
</body>
</html>
