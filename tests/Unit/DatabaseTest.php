<?php
/**
 * Tests unitaires pour la base de données
 * YANIXX STORE
 */

use PHPUnit\Framework\TestCase;

class DatabaseTest extends TestCase
{
    private $pdo;

    protected function setUp(): void
    {
        $this->pdo = DatabaseHelper::getTestConnection();
        DatabaseHelper::clearTestDatabase();
    }

    protected function tearDown(): void
    {
        DatabaseHelper::clearTestDatabase();
    }

    /**
     * Test de la connexion à la base de données
     */
    public function testDatabaseConnection()
    {
        $this->assertInstanceOf(PDO::class, $this->pdo, 'La connexion PDO doit être une instance de PDO');
    }

    /**
     * Test de création d'utilisateur
     */
    public function testUserCreation()
    {
        $userData = TestHelper::generateUserData();
        $userId = DatabaseHelper::insertTestUser($userData);

        $this->assertIsNumeric($userId, 'L\'ID utilisateur doit être numérique');
        $this->assertGreaterThan(0, $userId, 'L\'ID utilisateur doit être positif');

        // Vérifier que l'utilisateur a été créé
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertNotFalse($user, 'L\'utilisateur doit exister en base');
        $this->assertEquals($userData['username'], $user['username']);
        $this->assertEquals($userData['email'], $user['email']);
        $this->assertEquals($userData['role'], $user['role']);
    }

    /**
     * Test de création de produit
     */
    public function testProductCreation()
    {
        // Créer d'abord une catégorie
        $categoryId = DatabaseHelper::insertTestCategory();

        $productData = TestHelper::generateProductData(['category_id' => $categoryId]);
        $productId = DatabaseHelper::insertTestProduct($productData);

        $this->assertIsNumeric($productId, 'L\'ID produit doit être numérique');
        $this->assertGreaterThan(0, $productId, 'L\'ID produit doit être positif');

        // Vérifier que le produit a été créé
        $stmt = $this->pdo->prepare("SELECT * FROM products WHERE product_id = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertNotFalse($product, 'Le produit doit exister en base');
        $this->assertEquals($productData['name'], $product['name']);
        $this->assertEquals($productData['price'], $product['price']);
        $this->assertEquals($productData['stock'], $product['stock']);
    }

    /**
     * Test de hachage du mot de passe
     */
    public function testPasswordHashing()
    {
        $plainPassword = 'TestPassword123';
        $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

        $this->assertNotEquals($plainPassword, $hashedPassword, 'Le mot de passe hashé doit être différent du mot de passe en clair');
        $this->assertTrue(password_verify($plainPassword, $hashedPassword), 'Le mot de passe doit être vérifiable avec le hash');
    }

    /**
     * Test de validation des données utilisateur
     */
    public function testUserDataValidation()
    {
        // Données valides
        $validData = [
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password' => 'TestPassword123'
        ];

        $this->assertEmpty(TestHelper::validatePasswordStrength($validData['password']));
        $this->assertTrue(TestHelper::isValidEmail($validData['email']));

        // Données invalides
        $invalidData = [
            'username' => '',
            'email' => 'invalid-email',
            'password' => '123'
        ];

        $this->assertNotEmpty(TestHelper::validatePasswordStrength($invalidData['password']));
        $this->assertFalse(TestHelper::isValidEmail($invalidData['email']));
    }

    /**
     * Test de suppression des données de test
     */
    public function testCleanupTestData()
    {
        // Insérer des données de test
        $userData = TestHelper::generateUserData();
        $userId = DatabaseHelper::insertTestUser($userData);

        $productData = TestHelper::generateProductData();
        $productId = DatabaseHelper::insertTestProduct($productData);

        // Vérifier que les données existent
        $this->assertEquals(1, DatabaseHelper::countRecords('users', ['user_id' => $userId]));
        $this->assertEquals(1, DatabaseHelper::countRecords('products', ['product_id' => $productId]));

        // Nettoyer les données
        TestHelper::cleanupTestData($this->pdo, 'users', ['user_id' => $userId]);
        TestHelper::cleanupTestData($this->pdo, 'products', ['product_id' => $productId]);

        // Vérifier que les données ont été supprimées
        $this->assertEquals(0, DatabaseHelper::countRecords('users', ['user_id' => $userId]));
        $this->assertEquals(0, DatabaseHelper::countRecords('products', ['product_id' => $productId]));
    }

    /**
     * Test des contraintes de base de données
     */
    public function testDatabaseConstraints()
    {
        // Test email unique
        $userData1 = TestHelper::generateUserData(['email' => 'unique@test.com']);
        DatabaseHelper::insertTestUser($userData1);

        $userData2 = TestHelper::generateUserData(['email' => 'unique@test.com']);

        $this->expectException(PDOException::class);
        DatabaseHelper::insertTestUser($userData2);
    }
}
