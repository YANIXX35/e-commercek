<?php
session_start();

// Clear all session data
$_SESSION = [];
session_destroy();

// Redirect to login page with a success message
header("Location: login.php?message=" . urlencode("Vous avez été déconnecté avec succès"));
exit;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Déconnexion - Male-Fashion</title>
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
        .message-section {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #f5f5f5;
            padding: 20px;
        }
        .message-box {
            background: #fff;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 600px;
            text-align: center;
        }
        .message-box h2 {
            margin-bottom: 20px;
            color: #333;
        }
        .message-box p {
            color: green;
            font-size: 16px;
            margin-bottom: 20px;
        }
        .message-box a {
            display: inline-block;
            padding: 10px 20px;
            background-color: #e7ab3c;
            color: #fff;
            border-radius: 5px;
            text-decoration: none;
        }
        .message-box a:hover {
            background-color: #d99a2e;
        }
    </style>
</head>
<body>
    <div class="message-section">
        <div class="message-box">
            <h2>Déconnexion</h2>
            <p>Vous avez été déconnecté avec succès.</p>
            <a href="login.php">Retour à la connexion</a>
        </div>
    </div>
</body>
</html>