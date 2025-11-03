<?php
session_start();
require_once 'config.php';
require_once 'sendmail.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit();
}

$email = trim($_POST['email'] ?? '');

if (empty($email)) {
    $_SESSION['error'] = 'Veuillez entrer votre email.';
    header('Location: forgot_password.php');
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT user_id, username FROM users WHERE email = ? AND is_active = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $_SESSION['error'] = 'Aucun compte trouvé avec cette adresse email.';
        header('Location: forgot_password.php');
        exit();
    }

    // Supprimer anciens OTP
    $pdo->prepare("DELETE FROM password_resets WHERE email = ? AND used = 0")->execute([$email]);

    // Générer OTP
    $otp = str_pad(random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    $expires_at = date('Y-m-d H:i:s', strtotime('+15 minutes'));

    // Insérer OTP
    $stmt = $pdo->prepare("INSERT INTO password_resets (email, otp_code, expires_at) VALUES (?, ?, ?)");
    $stmt->execute([$email, $otp, $expires_at]);

    // Envoyer email
    $body = "
    <!DOCTYPE html>
    <html>
    <head><meta charset='UTF-8'>
        <style>
            body { font-family: Arial; background: #f5f5f5; padding: 20px; }
            .container { max-width: 600px; margin: auto; background: white; padding: 30px; border-radius: 10px; }
            .otp { font-size: 32px; font-weight: bold; color: #e7ab3c; text-align: center; letter-spacing: 5px; margin: 30px 0; }
        </style>
    </head>
    <body>
        <div class='container'>
            <h2 style='color:#e7ab3c;text-align:center;'>YANIXX STORE</h2>
            <p>Bonjour <strong>{$user['username']}</strong>,</p>
            <p>Voici votre code de vérification :</p>
            <div class='otp'>$otp</div>
            <p><strong style='color:red;'>Expire dans 15 minutes</strong></p>
            <p>Cordialement,<br>L'équipe YANIXX STORE</p>
        </div>
    </body>
    </html>
    ";

    $result = sendMail($email, $user['username'], 'Code de récupération - YANIXX STORE', $body);

    if ($result['success']) {
        $_SESSION['success'] = 'Code envoyé ! Vérifiez vos emails.';
        $_SESSION['reset_email'] = $email;
        header('Location: verify_otp.php');
    } else {
        $_SESSION['error'] = 'Échec envoi : ' . $result['error'];
        header('Location: forgot_password.php');
    }
    exit();

} catch (PDOException $e) {
    error_log('Erreur DB: ' . $e->getMessage());
    $_SESSION['error'] = 'Erreur base de données. Réessayez.';
    header('Location: forgot_password.php');
    exit();
} catch (Exception $e) {
    error_log('Erreur: ' . $e->getMessage());
    $_SESSION['error'] = 'Erreur système. Réessayez.';
    header('Location: forgot_password.php');
    exit();
}
?>