<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['reset_email'])) {
    header('Location: forgot_password.php');
    exit();
}

$email = $_SESSION['reset_email'];
$error = $_SESSION['error'] ?? '';
unset($_SESSION['error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = trim($_POST['otp'] ?? '');

    if (strlen($otp) !== 6 || !ctype_digit($otp)) {
        $error = 'Code invalide (6 chiffres requis).';
    } else {
        try {
            $stmt = $pdo->prepare("
                SELECT id FROM password_resets 
                WHERE email = ? AND otp_code = ? AND used = 0 AND expires_at > NOW()
                ORDER BY created_at DESC LIMIT 1
            ");
            $stmt->execute([$email, $otp]);
            $reset = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($reset) {
                $pdo->prepare("UPDATE password_resets SET used = 1 WHERE id = ?")
                    ->execute([$reset['id']]);

                $_SESSION['reset_verified'] = true;
                header('Location: reset_password.php');
                exit();
            } else {
                $error = 'Code incorrect ou expiré.';
            }
        } catch (PDOException $e) {
            error_log('DB Error: ' . $e->getMessage());
            $error = 'Erreur base de données.';
        } catch (Exception $e) {
            error_log('Error: ' . $e->getMessage());
            $error = 'Erreur système.';
        }
    }
    $_SESSION['error'] = $error;
    header('Location: verify_otp.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification OTP</title>
    <style>
        body { font-family: Arial; background: linear-gradient(135deg, #667eea, #764ba2); display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .box { background: white; padding: 40px; border-radius: 15px; width: 400px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
        h2 { color: #333; margin-bottom: 10px; }
        .email { background: #f0f0f0; padding: 10px; border-radius: 8px; margin: 15px 0; font-weight: bold; }
        input { width: 100%; padding: 15px; font-size: 20px; text-align: center; letter-spacing: 8px; border: 2px solid #ddd; border-radius: 8px; margin: 15px 0; }
        .btn { background: #e7ab3c; color: white; padding: 15px; border: none; width: 100%; font-weight: bold; border-radius: 8px; cursor: pointer; }
        .error { color: #d9534f; margin: 10px 0; font-weight: bold; }
        a { color: #e7ab3c; text-decoration: none; font-size: 14px; }
        .timer { margin-top: 20px; font-size: 14px; color: #666; }
    </style>
</head>
<body>
    <div class="box">
        <h2>Code de vérification</h2>
        <div class="email"><?php echo htmlspecialchars($email); ?></div>
        <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <form method="post">
            <input type="text" name="otp" maxlength="6" placeholder="123456" required pattern="[0-9]{6}" autofocus>
            <button type="submit" class="btn">Vérifier</button>
        </form>
        <p><a href="forgot_password.php">Renvoyer le code</a></p>
        <div class="timer">Le code expire dans 15 minutes</div>
    </div>

    <script>
        // Auto-move entre chiffres
        document.querySelector('input').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
            if (this.value.length === 6) this.blur();
        });
    </script>
</body>
</html>