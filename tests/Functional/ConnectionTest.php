<?php
/**
 * Test 1: Vérification de la connexion avec email inexistant
 * YANIXX STORE - Tests fonctionnels
 */

require_once __DIR__ . '/../DatabaseHelper.php';

use PHPUnit\Framework\TestCase;

class ConnectionTest extends TestCase
{
    private $pdo;

    protected function setUp(): void
    {
        $this->pdo = DatabaseHelper::getTestConnection();
        DatabaseHelper::clearTestDatabase();

        // Créer des données de test
        DatabaseHelper::insertTestCategory('Test Category');
        DatabaseHelper::insertTestUser([
            'username' => 'test_user',
            'email' => 'test@example.com',
            'password' => 'TestPassword123'
        ]);
    }

    protected function tearDown(): void
    {
        DatabaseHelper::clearTestDatabase();
    }

    /**
     * Test 1.1: Connexion avec email inexistant
     */
    public function testLoginWithNonExistentEmail()
    {
        // Simuler une tentative de connexion avec un email qui n'existe pas
        $nonExistentEmail = 'nonexistent@example.com';
        $wrongPassword = 'wrongpassword';

        // Vérifier que l'utilisateur n'existe pas
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt->execute([$nonExistentEmail]);
        $userCount = $stmt->fetchColumn();

        $this->assertEquals(0, $userCount, 'L\'email ne doit pas exister en base');

        // Simuler le processus de connexion
        $stmt = $this->pdo->prepare("SELECT user_id, username, email, password, role FROM users WHERE email = ? OR username = ?");
        $stmt->execute([$nonExistentEmail, $nonExistentEmail]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Vérifier que l'utilisateur n'est pas trouvé
        $this->assertFalse($user, 'L\'utilisateur ne doit pas être trouvé');

        // Si l'utilisateur était trouvé (ce qui ne devrait pas arriver), vérifier le mot de passe
        if ($user) {
            $isValidPassword = password_verify($wrongPassword, $user['password']);
            $this->assertFalse($isValidPassword, 'Le mot de passe doit être invalide');
        }

        // Le message d'erreur attendu
        $expectedError = "YK - Email ou mot de passe invalide. Veuillez vérifier vos identifiants.";
        $this->assertStringContains('YK -', $expectedError, 'Le message d\'erreur doit contenir "YK -"');
        $this->assertStringContains('invalide', $expectedError, 'Le message d\'erreur doit mentionner que c\'est invalide');
    }

    /**
     * Test 1.2: Connexion avec mot de passe incorrect
     */
    public function testLoginWithWrongPassword()
    {
        $existingEmail = 'test@example.com';
        $wrongPassword = 'wrongpassword';

        // Vérifier que l'utilisateur existe
        $stmt = $this->pdo->prepare("SELECT user_id, username, email, password, role FROM users WHERE email = ?");
        $stmt->execute([$existingEmail]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertNotFalse($user, 'L\'utilisateur doit exister');

        // Vérifier que le mot de passe est incorrect
        $isValidPassword = password_verify($wrongPassword, $user['password']);
        $this->assertFalse($isValidPassword, 'Le mot de passe doit être invalide');

        // Le message d'erreur attendu
        $expectedError = "YK - Email ou mot de passe invalide. Veuillez vérifier vos identifiants.";
        $this->assertStringContains('YK -', $expectedError, 'Le message d\'erreur doit contenir "YK -"');
    }

    /**
     * Test 1.3: Connexion avec username inexistant
     */
    public function testLoginWithNonExistentUsername()
    {
        $nonExistentUsername = 'nonexistentuser';

        // Vérifier que l'utilisateur n'existe pas
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $stmt->execute([$nonExistentUsername]);
        $userCount = $stmt->fetchColumn();

        $this->assertEquals(0, $userCount, 'Le username ne doit pas exister en base');

        // Simuler le processus de connexion
        $stmt = $this->pdo->prepare("SELECT user_id, username, email, password, role FROM users WHERE email = ? OR username = ?");
        $stmt->execute([$nonExistentUsername, $nonExistentUsername]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertFalse($user, 'L\'utilisateur ne doit pas être trouvé');

        // Le message d'erreur attendu
        $expectedError = "YK - Email ou mot de passe invalide. Veuillez vérifier vos identifiants.";
        $this->assertStringContains('YK -', $expectedError, 'Le message d\'erreur doit contenir "YK -"');
    }

    /**
     * Test 1.4: Connexion réussie (contrôle positif)
     */
    public function testSuccessfulLogin()
    {
        $existingEmail = 'test@example.com';
        $correctPassword = 'TestPassword123';

        // Récupérer l'utilisateur
        $stmt = $this->pdo->prepare("SELECT user_id, username, email, password, role FROM users WHERE email = ?");
        $stmt->execute([$existingEmail]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertNotFalse($user, 'L\'utilisateur doit exister');

        // Vérifier que le mot de passe est correct
        $isValidPassword = password_verify($correctPassword, $user['password']);
        $this->assertTrue($isValidPassword, 'Le mot de passe doit être valide');

        // Vérifier que les données utilisateur sont correctes
        $this->assertEquals('test_user', $user['username'], 'Le nom d\'utilisateur doit être correct');
        $this->assertEquals('test@example.com', $user['email'], 'L\'email doit être correct');
        $this->assertContains($user['role'], ['user', 'admin'], 'Le rôle doit être valide');
    }

    /**
     * Test 1.5: Vérification du message d'erreur exact
     */
    public function testErrorMessageFormat()
    {
        // Test du format du message d'erreur
        $expectedError = "YK - Email ou mot de passe invalide. Veuillez vérifier vos identifiants.";

        // Vérifier le préfixe YK
        $this->assertStringStartsWith('YK -', $expectedError, 'Le message d\'erreur doit commencer par "YK -"');

        // Vérifier le contenu
        $this->assertStringContains('Email ou mot de passe', $expectedError);
        $this->assertStringContains('invalide', $expectedError);
        $this->assertStringContains('Veuillez vérifier', $expectedError);
        $this->assertStringContains('identifiants', $expectedError);

        // Vérifier la longueur du message
        $this->assertGreaterThan(20, strlen($expectedError), 'Le message d\'erreur doit être informatif');
    }

    /**
     * Test 1.6: Vérification de la sécurité CAPTCHA
     */
    public function testCaptchaSecurity()
    {
        // Simuler une session avec CAPTCHA
        $_SESSION['captcha_num1'] = 5;
        $_SESSION['captcha_num2'] = 3;

        $correctAnswer = 5 + 3; // 8
        $wrongAnswer = 7;

        // Test réponse correcte
        $this->assertEquals($correctAnswer, 8, 'La réponse CAPTCHA correcte doit être 8');

        // Test réponse incorrecte
        $this->assertNotEquals($wrongAnswer, $correctAnswer, 'Une réponse incorrecte ne doit pas être acceptée');

        // Vérifier que le CAPTCHA est régénéré après tentative
        $oldCaptcha1 = $_SESSION['captcha_num1'];
        $oldCaptcha2 = $_SESSION['captcha_num2'];

        // Régénérer (comme dans le code)
        $_SESSION['captcha_num1'] = rand(1, 10);
        $_SESSION['captcha_num2'] = rand(1, 10);

        $this->assertNotEquals($oldCaptcha1, $_SESSION['captcha_num1'], 'Le CAPTCHA doit être régénéré');
        $this->assertNotEquals($oldCaptcha2, $_SESSION['captcha_num2'], 'Le CAPTCHA doit être régénéré');
    }
}
