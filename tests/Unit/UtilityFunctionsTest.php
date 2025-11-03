<?php
/**
 * Tests unitaires pour les fonctions utilitaires
 * YANIXX STORE
 */

use PHPUnit\Framework\TestCase;

class UtilityFunctionsTest extends TestCase
{
    /**
     * Test de la fonction sendMail
     */
    public function testSendMailFunctionExists()
    {
        // Vérifier que la fonction existe
        $this->assertTrue(function_exists('sendMail'), 'La fonction sendMail doit exister');
    }

    /**
     * Test de validation d'email
     */
    public function testEmailValidation()
    {
        // Emails valides
        $validEmails = [
            'test@example.com',
            'user.name+tag@domain.co.uk',
            '123@test-domain.com'
        ];

        foreach ($validEmails as $email) {
            $this->assertTrue(filter_var($email, FILTER_VALIDATE_EMAIL), "L'email $email doit être valide");
        }

        // Emails invalides
        $invalidEmails = [
            'invalid-email',
            '@domain.com',
            'user@',
            'user..double@test.com'
        ];

        foreach ($invalidEmails as $email) {
            $this->assertFalse(filter_var($email, FILTER_VALIDATE_EMAIL), "L'email $email doit être invalide");
        }
    }

    /**
     * Test de génération de mot de passe
     */
    public function testPasswordGeneration()
    {
        $password = TestHelper::generatePassword(12);

        $this->assertEquals(12, strlen($password), 'Le mot de passe doit avoir 12 caractères');
        $this->assertNotEmpty($password, 'Le mot de passe ne doit pas être vide');
    }

    /**
     * Test de validation de mot de passe
     */
    public function testPasswordValidation()
    {
        // Mot de passe valide
        $validPassword = 'TestPassword123';
        $errors = TestHelper::validatePasswordStrength($validPassword);
        $this->assertEmpty($errors, 'Le mot de passe fort ne doit pas avoir d\'erreurs');

        // Mot de passe trop court
        $shortPassword = '12345';
        $errors = TestHelper::validatePasswordStrength($shortPassword);
        $this->assertNotEmpty($errors, 'Le mot de passe court doit avoir des erreurs');
        $this->assertStringContains('6 caractères', $errors[0]);

        // Mot de passe sans majuscule
        $noUpperPassword = 'testpassword123';
        $errors = TestHelper::validatePasswordStrength($noUpperPassword);
        $this->assertNotEmpty($errors, 'Le mot de passe sans majuscule doit avoir des erreurs');

        // Mot de passe sans minuscule
        $noLowerPassword = 'TESTPASSWORD123';
        $errors = TestHelper::validatePasswordStrength($noLowerPassword);
        $this->assertNotEmpty($errors, 'Le mot de passe sans minuscule doit avoir des erreurs');

        // Mot de passe sans chiffre
        $noNumberPassword = 'TestPassword';
        $errors = TestHelper::validatePasswordStrength($noNumberPassword);
        $this->assertNotEmpty($errors, 'Le mot de passe sans chiffre doit avoir des erreurs');
    }

    /**
     * Test de génération de code OTP
     */
    public function testOTPGeneration()
    {
        $otp = TestHelper::generateOTP();

        $this->assertEquals(6, strlen($otp), 'L\'OTP doit avoir 6 caractères');
        $this->assertTrue(is_numeric($otp), 'L\'OTP doit être numérique');
        $this->assertGreaterThanOrEqual(100000, (int)$otp, 'L\'OTP doit être >= 100000');
        $this->assertLessThanOrEqual(999999, (int)$otp, 'L\'OTP doit être <= 999999');
    }

    /**
     * Test de génération de token CSRF
     */
    public function testCSRFTokenGeneration()
    {
        $token = TestHelper::generateCSRFToken();

        $this->assertEquals(64, strlen($token), 'Le token CSRF doit avoir 64 caractères (32 bytes hex)');
        $this->assertNotEmpty($token, 'Le token CSRF ne doit pas être vide');
    }

    /**
     * Test de génération de données utilisateur
     */
    public function testUserDataGeneration()
    {
        $userData = TestHelper::generateUserData();

        $this->assertArrayHasKey('username', $userData);
        $this->assertArrayHasKey('email', $userData);
        $this->assertArrayHasKey('password', $userData);
        $this->assertArrayHasKey('role', $userData);

        $this->assertNotEmpty($userData['username']);
        $this->assertNotEmpty($userData['email']);
        $this->assertNotEmpty($userData['password']);
        $this->assertContains($userData['role'], ['user', 'admin']);
    }

    /**
     * Test de génération de données produit
     */
    public function testProductDataGeneration()
    {
        $productData = TestHelper::generateProductData();

        $this->assertArrayHasKey('name', $productData);
        $this->assertArrayHasKey('description', $productData);
        $this->assertArrayHasKey('price', $productData);
        $this->assertArrayHasKey('stock', $productData);

        $this->assertNotEmpty($productData['name']);
        $this->assertNotEmpty($productData['description']);
        $this->assertGreaterThan(0, $productData['price']);
        $this->assertGreaterThanOrEqual(0, $productData['stock']);
    }
}
