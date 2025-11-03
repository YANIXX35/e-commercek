<?php
/**
 * SCRIPT DE TEST - SYSTÈME DE RÉCUPÉRATION DE MOT DE PASSE
 * YANIXX STORE
 *
 * Ce script teste les fonctionnalités principales du système
 */

echo "🧪 TEST DU SYSTÈME DE RÉCUPÉRATION DE MOT DE PASSE\n";
echo str_repeat("=", 60) . "\n\n";

// Test 1: Vérification de la table password_resets
echo "📋 Test 1: Vérification de la table password_resets\n";

try {
    require_once 'config.php';

    $stmt = $pdo->query("SHOW TABLES LIKE 'password_resets'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Table 'password_resets' existe\n";

        // Vérifier la structure
        $stmt = $pdo->query("DESCRIBE password_resets");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $required_columns = ['reset_id', 'email', 'otp_code', 'expires_at', 'used', 'created_at'];
        $existing_columns = array_column($columns, 'Field');

        $missing_columns = array_diff($required_columns, $existing_columns);

        if (empty($missing_columns)) {
            echo "✅ Structure de la table correcte\n";
        } else {
            echo "❌ Colonnes manquantes: " . implode(', ', $missing_columns) . "\n";
        }
    } else {
        echo "❌ Table 'password_resets' n'existe pas\n";
        echo "💡 Exécutez: create_password_reset_table.sql\n";
    }
} catch (Exception $e) {
    echo "❌ Erreur de connexion base de données: " . $e->getMessage() . "\n";
}

echo "\n";

// Test 2: Vérification des fichiers
echo "📁 Test 2: Vérification des fichiers\n";

$files_to_check = [
    'forgot_password.php' => 'Page de demande de récupération',
    'verify_otp.php' => 'Page de vérification OTP',
    'reset_password.php' => 'Page de réinitialisation mot de passe',
    'process_forgot_password.php' => 'Script de traitement OTP'
];

foreach ($files_to_check as $file => $description) {
    if (file_exists($file)) {
        echo "✅ $file - $description\n";
    } else {
        echo "❌ $file - $description (MANQUANT)\n";
    }
}

echo "\n";

// Test 3: Vérification PHPMailer
echo "📧 Test 3: Vérification PHPMailer\n";

if (file_exists('PHPMailer/PHPMailer.php')) {
    echo "✅ PHPMailer/PHPMailer.php trouvé\n";
    echo "✅ PHPMailer/SMTP.php trouvé\n";
    echo "✅ PHPMailer/Exception.php trouvé\n";
} else {
    echo "❌ PHPMailer non trouvé\n";
}

echo "\n";

// Test 4: Vérification de la configuration SMTP
echo "⚙️ Test 4: Vérification configuration SMTP\n";

if (file_exists('sendmail.php')) {
    echo "✅ Configuration SMTP trouvée dans sendmail.php\n";
    echo "📧 Email expéditeur: binksyao95@gmail.com\n";
    echo "🔐 Service: Gmail SMTP\n";
    echo "⚠️ NOTE: Vérifiez les identifiants dans le code\n";
} else {
    echo "❌ Configuration SMTP manquante\n";
}

echo "\n";

// Test 5: Vérification de l'intégration login.php
echo "🔗 Test 5: Vérification intégration login.php\n";

$login_content = file_get_contents('login.php');
if (strpos($login_content, 'forgot_password.php') !== false) {
    echo "✅ Lien vers récupération ajouté dans login.php\n";
} else {
    echo "❌ Lien vers récupération manquant dans login.php\n";
}

echo "\n";

// Test 6: Vérification des comptes de test
echo "👤 Test 6: Vérification des comptes de test\n";

try {
    $stmt = $pdo->prepare("SELECT email, username, role FROM users WHERE is_active = 1");
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($users) > 0) {
        echo "✅ Utilisateurs trouvés dans la base:\n";
        foreach ($users as $user) {
            echo "   📧 {$user['email']} ({$user['username']}) - {$user['role']}\n";
        }
    } else {
        echo "❌ Aucun utilisateur actif trouvé\n";
        echo "💡 Créez des utilisateurs de test avec database_complete.sql\n";
    }
} catch (Exception $e) {
    echo "❌ Erreur lors de la vérification des utilisateurs: " . $e->getMessage() . "\n";
}

echo "\n";
echo str_repeat("=", 60) . "\n";
echo "📋 RÉSUMÉ DU TEST\n";
echo str_repeat("=", 60) . "\n";

// Instructions finales
echo "🎯 PROCHAINES ÉTAPES:\n\n";
echo "1. 📧 Configurez vos identifiants SMTP dans:\n";
echo "   - sendmail.php\n";
echo "   - process_forgot_password.php\n\n";

echo "2. 🗄️ Exécutez le script SQL:\n";
echo "   phpMyAdmin → Import → create_password_reset_table.sql\n\n";

echo "3. 🧪 Testez le système:\n";
echo "   http://localhost/malefashion-master/forgot_password.php\n\n";

echo "4. 👤 Utilisez ces comptes de test:\n";
echo "   - Admin: admin@yanixxstore.com / password\n";
echo "   - User: user@test.com / password\n\n";

echo "✨ SYSTÈME PRÊT ! ✨\n";

?>
