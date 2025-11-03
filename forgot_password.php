<?php
session_start();
require_once 'config.php';

// Messages d'erreur et de succès
$error = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';

// Nettoyer les messages de session
unset($_SESSION['error'], $_SESSION['success']);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mot de passe oublié - YANIXX STORE</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <link rel="stylesheet" href="css/elegant-icons.css">
    <link rel="stylesheet" href="css/magnific-popup.css">
    <link rel="stylesheet" href="css/nice-select.css">
    <link rel="stylesheet" href="css/owl.carousel.min.css">
    <link rel="stylesheet" href="css/slicknav.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .forgot-section {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
        }
        .forgot-box {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 450px;
        }
        .forgot-box h2 {
            color: #333;
            margin-bottom: 10px;
            text-align: center;
        }
        .forgot-box p {
            color: #666;
            text-align: center;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
        }
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #e7ab3c;
            outline: none;
            box-shadow: 0 0 0 3px rgba(231, 171, 60, 0.1);
        }
        .btn-primary {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #e7ab3c 0%, #d99a2e 100%);
            border: none;
            border-radius: 8px;
            color: white;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(231, 171, 60, 0.4);
        }
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: none;
        }
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #e7ab3c;
            text-decoration: none;
            font-weight: 600;
        }
        .back-link:hover {
            color: #d99a2e;
        }
        .icon {
            text-align: center;
            font-size: 48px;
            color: #e7ab3c;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="forgot-section">
        <div class="forgot-box">
            <div class="icon">
                <i class="fa fa-key"></i>
            </div>

            <h2>Mot de passe oublié ?</h2>
            <p>Entrez votre adresse email pour recevoir un code de vérification</p>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fa fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fa fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form method="post" action="process_forgot_password.php">
                <div class="form-group">
                    <label for="email">Adresse Email</label>
                    <input type="email" name="email" id="email" class="form-control" required
                           placeholder="votre.email@exemple.com">
                </div>

                <button type="submit" class="btn-primary">
                    <i class="fa fa-paper-plane"></i> Envoyer le code de vérification
                </button>
            </form>

            <div style="text-align: center;">
                <a href="login.php" class="back-link">
                    <i class="fa fa-arrow-left"></i> Retour à la connexion
                </a>
            </div>
        </div>
    </div>

    <script>
        // Auto-focus sur le champ email
        document.getElementById('email').focus();

        // Validation email en temps réel
        document.getElementById('email').addEventListener('input', function(e) {
            const email = e.target.value;
            if (email && !email.includes('@')) {
                e.target.style.borderColor = '#dc3545';
            } else {
                e.target.style.borderColor = '#e1e5e9';
            }
        });
    </script>
</body>
</html>
