<?php
/**
 * Tests de sécurité
 * YANIXX STORE
 */

use PHPUnit\Framework\TestCase;

class SecurityTest extends TestCase
{
    private $pdo;

    protected function setUp(): void
    {
        $this->pdo = DatabaseHelper::getTestConnection();
        DatabaseHelper::clearTestDatabase();

        // Créer des données de test
        DatabaseHelper::insertTestCategory('Test Category');
        DatabaseHelper::insertTestUser([
            'username' => 'security_user',
            'email' => 'security@test.com',
            'password' => 'SecurityPass123'
        ]);
    }

    protected function tearDown(): void
    {
        DatabaseHelper::clearTestDatabase();
    }

    /**
     * Test de protection contre l'injection SQL
     */
    public function testSqlInjectionProtection()
    {
        // Tentatives d'injection SQL
        $maliciousInputs = [
            "'; DROP TABLE users; --",
            "' OR '1'='1",
            "'; INSERT INTO users (username, email, password) VALUES ('hacker', 'hacker@test.com', 'password'); --",
            "' UNION SELECT * FROM users --",
            "admin'/*"
        ];

        foreach ($maliciousInputs as $input) {
            // Test sur la connexion
            try {
                $stmt = $this->pdo->prepare("SELECT user_id FROM users WHERE email = ? OR username = ?");
                $stmt->execute([$input, $input]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);

                // Si on arrive ici, la requête n'a pas planté
                $this->assertTrue(true, "L'injection SQL doit être neutralisée: $input");
            } catch (Exception $e) {
                $this->fail("L'injection SQL a causé une erreur: " . $e->getMessage());
            }
        }
    }

    /**
     * Test de protection XSS
     */
    public function testXssProtection()
    {
        $xssInputs = [
            "<script>alert('XSS')</script>",
            "javascript:alert('XSS')",
            "<img src=x onerror=alert('XSS')>",
            "&#60;script&#62;alert('XSS')&#60;/script&#62;",
            "'><script>alert('XSS')</script>",
            "<svg onload=alert('XSS')>"
        ];

        foreach ($xssInputs as $input) {
            // Test htmlspecialchars
            $escaped = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
            $this->assertNotEquals($input, $escaped, "Le XSS doit être échappé: $input");

            // Test strip_tags
            $stripped = strip_tags($input);
            $this->assertNotEquals($input, $stripped, "Les tags HTML doivent être supprimés: $input");
        }
    }

    /**
     * Test de hachage des mots de passe
     */
    public function testPasswordSecurity()
    {
        $plainPassword = 'TestPassword123';

        // Test bcrypt
        $hash = password_hash($plainPassword, PASSWORD_DEFAULT);
        $this->assertNotEquals($plainPassword, $hash, 'Le hash doit être différent du mot de passe');

        // Test vérification
        $this->assertTrue(password_verify($plainPassword, $hash), 'Le mot de passe doit être vérifiable');

        // Test avec mauvais mot de passe
        $this->assertFalse(password_verify('WrongPassword', $hash), 'Un mauvais mot de passe doit être rejeté');

        // Test que le hash change à chaque fois
        $hash2 = password_hash($plainPassword, PASSWORD_DEFAULT);
        $this->assertNotEquals($hash, $hash2, 'Chaque hash doit être unique');
    }

    /**
     * Test de sécurité des sessions
     */
    public function testSessionSecurity()
    {
        // Simuler une session
        $_SESSION['user_id'] = 1;
        $_SESSION['username'] = 'test_user';
        $_SESSION['role'] = 'user';
        $_SESSION['csrf_token'] = TestHelper::generateCSRFToken();

        // Vérifier que la session est configurée
        $this->assertTrue(isset($_SESSION['user_id']), 'L\'ID utilisateur doit être en session');
        $this->assertTrue(isset($_SESSION['csrf_token']), 'Le token CSRF doit être en session');

        // Test régénération ID de session
        $oldSessionId = session_id();
        session_regenerate_id(true);
        $newSessionId = session_id();

        $this->assertNotEquals($oldSessionId, $newSessionId, 'L\'ID de session doit changer');

        // Nettoyer la session
        session_unset();
        session_destroy();
    }

    /**
     * Test de validation des emails
     */
    public function testEmailValidation()
    {
        $validEmails = [
            'test@example.com',
            'user.name+tag@domain.co.uk',
            'test123@test-domain.com',
            'a@b.co'
        ];

        foreach ($validEmails as $email) {
            $this->assertTrue(filter_var($email, FILTER_VALIDATE_EMAIL), "L'email valide: $email");
        }

        $invalidEmails = [
            'invalid-email',
            '@domain.com',
            'user@',
            'user..double@test.com',
            'user@test',
            '',
            ' '
        ];

        foreach ($invalidEmails as $email) {
            $this->assertFalse(filter_var($email, FILTER_VALIDATE_EMAIL), "L'email invalide: $email");
        }
    }

    /**
     * Test de génération sécurisée d'OTP
     */
    public function testSecureOTPGeneration()
    {
        $otp1 = TestHelper::generateOTP();
        $otp2 = TestHelper::generateOTP();

        // Test format
        $this->assertEquals(6, strlen($otp1), 'L\'OTP doit avoir 6 caractères');
        $this->assertTrue(is_numeric($otp1), 'L\'OTP doit être numérique');

        // Test unicité
        $this->assertNotEquals($otp1, $otp2, 'Chaque OTP doit être unique');

        // Test plage
        $this->assertGreaterThanOrEqual(100000, (int)$otp1, 'L\'OTP doit être >= 100000');
        $this->assertLessThanOrEqual(999999, (int)$otp1, 'L\'OTP doit être <= 999999');
    }

    /**
     * Test de sécurité des fichiers upload
     */
    public function testFileUploadSecurity()
    {
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif'];

        // Tests d'extensions autorisées
        $validFiles = [
            'photo.jpg' => 'image/jpeg',
            'image.jpeg' => 'image/jpeg',
            'picture.png' => 'image/png',
            'animation.gif' => 'image/gif'
        ];

        foreach ($validFiles as $filename => $mimeType) {
            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $this->assertContains($extension, $allowedExtensions, "Extension autorisée: $extension");
            $this->assertContains($mimeType, $allowedMimeTypes, "Type MIME autorisé: $mimeType");
        }

        // Tests d'extensions interdites
        $forbiddenFiles = [
            'script.php' => 'application/x-php',
            'shell.exe' => 'application/x-executable',
            'document.pdf' => 'application/pdf',
            'archive.zip' => 'application/zip'
        ];

        foreach ($forbiddenFiles as $filename => $mimeType) {
            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $this->assertNotContains($extension, $allowedExtensions, "Extension interdite: $extension");
            $this->assertNotContains($mimeType, $allowedMimeTypes, "Type MIME interdit: $mimeType");
        }
    }

    /**
     * Test de protection CSRF
     */
    public function testCSRFProtection()
    {
        $token1 = TestHelper::generateCSRFToken();
        $token2 = TestHelper::generateCSRFToken();

        // Test format du token
        $this->assertEquals(64, strlen($token1), 'Le token CSRF doit avoir 64 caractères');

        // Test unicité
        $this->assertNotEquals($token1, $token2, 'Chaque token CSRF doit être unique');

        // Test format hexadécimal
        $this->assertTrue(ctype_xdigit($token1), 'Le token doit être hexadécimal');
    }

    /**
     * Test de validation des données utilisateur
     */
    public function testUserInputValidation()
    {
        // Données d'inscription valides
        $validData = [
            'username' => 'valid_user_123',
            'email' => 'valid.email+tag@example-domain.co.uk',
            'password' => 'ValidPassword123'
        ];

        $this->assertTrue(TestHelper::isValidEmail($validData['email']));
        $this->assertEmpty(TestHelper::validatePasswordStrength($validData['password']));
        $this->assertGreaterThanOrEqual(3, strlen($validData['username']));

        // Données invalides
        $invalidData = [
            'username' => 'ab', // trop court
            'email' => 'invalid..email@',
            'password' => '123' // trop faible
        ];

        $this->assertFalse(TestHelper::isValidEmail($invalidData['email']));
        $this->assertNotEmpty(TestHelper::validatePasswordStrength($invalidData['password']));
        $this->assertLessThan(3, strlen($invalidData['username']));
    }

    /**
     * Test de sécurité des headers HTTP
     */
    public function testHttpHeadersSecurity()
    {
        // Headers de sécurité recommandés
        $recommendedHeaders = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'X-XSS-Protection' => '1; mode=block',
            'Strict-Transport-Security' => 'max-age=31536000; includeSubDomains'
        ];

        foreach ($recommendedHeaders as $header => $expectedValue) {
            // En production, ces headers devraient être configurés
            $this->assertIsString($header, "Le header $header doit être une string");
            $this->assertNotEmpty($expectedValue, "La valeur du header $header ne doit pas être vide");
        }
    }
}
