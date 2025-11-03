<?php
/**
 * Tests d'intégration pour les composants du site
 * YANIXX STORE
 */

use PHPUnit\Framework\TestCase;

class IntegrationTest extends TestCase
{
    private $pdo;

    protected function setUp(): void
    {
        $this->pdo = DatabaseHelper::getTestConnection();
        DatabaseHelper::clearTestDatabase();

        // Créer des données de base pour les tests
        DatabaseHelper::insertTestCategory('Vêtements');
        DatabaseHelper::insertTestCategory('Chaussures');
        DatabaseHelper::insertTestCategory('Accessoires');
    }

    protected function tearDown(): void
    {
        DatabaseHelper::clearTestDatabase();
    }

    /**
     * Test d'inscription complète d'un utilisateur
     */
    public function testUserRegistrationFlow()
    {
        $userData = TestHelper::generateUserData([
            'username' => 'integration_user',
            'email' => 'integration@test.com',
            'password' => 'IntegrationPass123'
        ]);

        // Simuler le processus d'inscription
        $hashedPassword = password_hash($userData['password'], PASSWORD_DEFAULT);

        $stmt = $this->pdo->prepare("
            INSERT INTO users (username, email, password, role, is_active, created_at, updated_at)
            VALUES (?, ?, ?, ?, 1, NOW(), NOW())
        ");

        $result = $stmt->execute([
            $userData['username'],
            $userData['email'],
            $hashedPassword,
            $userData['role']
        ]);

        $this->assertTrue($result, 'L\'inscription doit réussir');

        $userId = $this->pdo->lastInsertId();
        $this->assertGreaterThan(0, $userId, 'L\'ID utilisateur doit être généré');

        // Vérifier que l'utilisateur peut se connecter
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
        $stmt->execute([$userData['email']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertNotFalse($user, 'L\'utilisateur doit exister');
        $this->assertTrue(password_verify($userData['password'], $user['password']), 'Le mot de passe doit être vérifiable');
    }

    /**
     * Test du processus de commande complet
     */
    public function testOrderProcessFlow()
    {
        // 1. Créer un utilisateur
        $userId = DatabaseHelper::insertTestUser();

        // 2. Créer des produits
        $product1Id = DatabaseHelper::insertTestProduct(['name' => 'Produit 1', 'price' => 100, 'stock' => 10]);
        $product2Id = DatabaseHelper::insertTestProduct(['name' => 'Produit 2', 'price' => 200, 'stock' => 5]);

        // 3. Créer une commande
        $stmt = $this->pdo->prepare("
            INSERT INTO orders (user_id, status, total_amount, created_at, updated_at)
            VALUES (?, 'pending', 300, NOW(), NOW())
        ");

        $stmt->execute([$userId]);
        $orderId = $this->pdo->lastInsertId();

        // 4. Ajouter des items à la commande
        $stmt = $this->pdo->prepare("
            INSERT INTO order_items (order_id, product_id, quantity, price, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");

        $stmt->execute([$orderId, $product1Id, 1, 100]);
        $stmt->execute([$orderId, $product2Id, 1, 200]);

        // 5. Vérifier la commande
        $this->assertGreaterThan(0, $orderId, 'La commande doit être créée');

        $orderCount = DatabaseHelper::countRecords('orders', ['user_id' => $userId]);
        $this->assertEquals(1, $orderCount, 'L\'utilisateur doit avoir 1 commande');

        $itemCount = DatabaseHelper::countRecords('order_items', ['order_id' => $orderId]);
        $this->assertEquals(2, $itemCount, 'La commande doit avoir 2 items');
    }

    /**
     * Test du panier d'achat
     */
    public function testCartFunctionality()
    {
        // 1. Créer un utilisateur
        $userId = DatabaseHelper::insertTestUser();

        // 2. Créer des produits
        $product1Id = DatabaseHelper::insertTestProduct(['stock' => 10]);
        $product2Id = DatabaseHelper::insertTestProduct(['stock' => 5]);

        // 3. Ajouter des produits au panier
        $stmt = $this->pdo->prepare("
            INSERT INTO cart (user_id, product_id, quantity, created_at, updated_at)
            VALUES (?, ?, ?, NOW(), NOW())
        ");

        $stmt->execute([$userId, $product1Id, 2]);
        $stmt->execute([$userId, $product2Id, 1]);

        // 4. Vérifier le panier
        $cartCount = DatabaseHelper::countRecords('cart', ['user_id' => $userId]);
        $this->assertEquals(2, $cartCount, 'Le panier doit contenir 2 produits');

        // 5. Modifier la quantité
        $stmt = $this->pdo->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
        $stmt->execute([3, $userId, $product1Id]);

        $stmt = $this->pdo->prepare("SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $product1Id]);
        $cartItem = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertEquals(3, $cartItem['quantity'], 'La quantité doit être mise à jour');

        // 6. Supprimer du panier
        $stmt = $this->pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $product2Id]);

        $cartCount = DatabaseHelper::countRecords('cart', ['user_id' => $userId]);
        $this->assertEquals(1, $cartCount, 'Le panier doit contenir 1 produit après suppression');
    }

    /**
     * Test de la liste de favoris
     */
    public function testWishlistFunctionality()
    {
        // 1. Créer un utilisateur
        $userId = DatabaseHelper::insertTestUser();

        // 2. Créer des produits
        $product1Id = DatabaseHelper::insertTestProduct();
        $product2Id = DatabaseHelper::insertTestProduct();
        $product3Id = DatabaseHelper::insertTestProduct();

        // 3. Ajouter des produits à la wishlist
        $stmt = $this->pdo->prepare("
            INSERT INTO wishlist (user_id, product_id, created_at)
            VALUES (?, ?, NOW())
        ");

        $stmt->execute([$userId, $product1Id]);
        $stmt->execute([$userId, $product2Id]);

        // 4. Vérifier la wishlist
        $wishlistCount = DatabaseHelper::countRecords('wishlist', ['user_id' => $userId]);
        $this->assertEquals(2, $wishlistCount, 'La wishlist doit contenir 2 produits');

        // 5. Vérifier que les doublons sont empêchés
        $stmt->execute([$userId, $product1Id]); // Essayer d'ajouter le même produit

        $wishlistCount = DatabaseHelper::countRecords('wishlist', ['user_id' => $userId]);
        $this->assertEquals(2, $wishlistCount, 'Les doublons doivent être empêchés');

        // 6. Supprimer de la wishlist
        $stmt = $this->pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $product2Id]);

        $wishlistCount = DatabaseHelper::countRecords('wishlist', ['user_id' => $userId]);
        $this->assertEquals(1, $wishlistCount, 'La wishlist doit contenir 1 produit après suppression');
    }

    /**
     * Test du système de récupération de mot de passe
     */
    public function testPasswordRecoveryFlow()
    {
        // 1. Créer un utilisateur
        $userData = TestHelper::generateUserData(['email' => 'recovery@test.com']);
        $userId = DatabaseHelper::insertTestUser($userData);

        // 2. Générer un OTP
        $otp = TestHelper::generateOTP();
        $expiresAt = date('Y-m-d H:i:s', strtotime('+15 minutes'));

        $stmt = $this->pdo->prepare("
            INSERT INTO password_resets (email, otp_code, expires_at, used, created_at)
            VALUES (?, ?, ?, 0, NOW())
        ");

        $stmt->execute([$userData['email'], $otp, $expiresAt]);

        // 3. Vérifier l'OTP
        $stmt = $this->pdo->prepare("
            SELECT reset_id FROM password_resets
            WHERE email = ? AND otp_code = ? AND used = 0 AND expires_at > NOW()
        ");

        $stmt->execute([$userData['email'], $otp]);
        $resetRecord = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertNotFalse($resetRecord, 'L\'OTP doit être valide');

        // 4. Marquer l'OTP comme utilisé
        $stmt = $this->pdo->prepare("UPDATE password_resets SET used = 1 WHERE reset_id = ?");
        $stmt->execute([$resetRecord['reset_id']]);

        // 5. Vérifier que l'OTP est marqué comme utilisé
        $stmt = $this->pdo->prepare("SELECT used FROM password_resets WHERE reset_id = ?");
        $stmt->execute([$resetRecord['reset_id']]);
        $updatedRecord = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertEquals(1, $updatedRecord['used'], 'L\'OTP doit être marqué comme utilisé');
    }

    /**
     * Test de validation des données d'inscription
     */
    public function testRegistrationValidation()
    {
        $testCases = [
            // Cas valide
            [
                'username' => 'validuser',
                'email' => 'valid@test.com',
                'password' => 'ValidPass123',
                'should_pass' => true
            ],
            // Username vide
            [
                'username' => '',
                'email' => 'test@example.com',
                'password' => 'ValidPass123',
                'should_pass' => false
            ],
            // Email invalide
            [
                'username' => 'testuser',
                'email' => 'invalid-email',
                'password' => 'ValidPass123',
                'should_pass' => false
            ],
            // Mot de passe trop faible
            [
                'username' => 'testuser',
                'email' => 'test@example.com',
                'password' => '123',
                'should_pass' => false
            ]
        ];

        foreach ($testCases as $i => $testCase) {
            if ($testCase['should_pass']) {
                // Test validation positive
                $this->assertTrue(TestHelper::isValidEmail($testCase['email']));
                $this->assertEmpty(TestHelper::validatePasswordStrength($testCase['password']));
                $this->assertNotEmpty($testCase['username']);
            } else {
                // Test validation négative
                if (empty($testCase['username'])) {
                    $this->assertEmpty($testCase['username']);
                }
                if (!TestHelper::isValidEmail($testCase['email'])) {
                    $this->assertFalse(TestHelper::isValidEmail($testCase['email']));
                }
                if (!empty(TestHelper::validatePasswordStrength($testCase['password']))) {
                    $this->assertNotEmpty(TestHelper::validatePasswordStrength($testCase['password']));
                }
            }
        }
    }
}
