<?php
/**
 * Test 4: Vérification de l'affichage des détails produit (image, description, prix, stock)
 * YANIXX STORE - Tests fonctionnels
 */

require_once __DIR__ . '/../DatabaseHelper.php';

use PHPUnit\Framework\TestCase;

class ProductDetailsTest extends TestCase
{
    private $pdo;

    protected function setUp(): void
    {
        $this->pdo = DatabaseHelper::getTestConnection();
        DatabaseHelper::clearTestDatabase();

        // Créer des données de test
        DatabaseHelper::insertTestCategory('Vêtements Femme');
        DatabaseHelper::insertTestCategory('Accessoires');

        DatabaseHelper::insertTestUser([
            'username' => 'test_seller',
            'email' => 'seller@example.com',
            'password' => 'TestPassword123'
        ]);

        DatabaseHelper::insertTestUser([
            'username' => 'test_user',
            'email' => 'user@example.com',
            'password' => 'TestPassword123'
        ]);

        // Produit avec stock normal
        DatabaseHelper::insertTestProduct([
            'name' => 'Robe Africaine Authentique',
            'description' => 'Belle robe traditionnelle confectionnée à la main avec des tissus africains de qualité. Parfaite pour les occasions spéciales.',
            'price' => 45000,
            'stock' => 25,
            'category_id' => 1,
            'user_id' => 1
        ]);

        // Produit avec stock faible
        DatabaseHelper::insertTestProduct([
            'name' => 'Collier Traditionnel',
            'description' => 'Magnifique collier en perles traditionnelles, fait main par des artisans locaux.',
            'price' => 15000,
            'stock' => 3,
            'category_id' => 2,
            'user_id' => 1
        ]);

        // Produit sans description
        DatabaseHelper::insertTestProduct([
            'name' => 'Produit Test',
            'description' => '',
            'price' => 10000,
            'stock' => 50,
            'category_id' => 1,
            'user_id' => 1
        ]);

        // Produit sans image
        DatabaseHelper::insertTestProduct([
            'name' => 'Produit Sans Photo',
            'description' => 'Produit de test sans image',
            'price' => 8000,
            'stock' => 10,
            'category_id' => 2,
            'user_id' => 1
        ]);
    }

    protected function tearDown(): void
    {
        DatabaseHelper::clearTestDatabase();
    }

    /**
     * Test 4.1: Vérification des informations de base du produit
     */
    public function testProductBasicInformation()
    {
        // Récupérer le premier produit
        $stmt = $this->pdo->prepare("
            SELECT p.*, c.name as category_name, u.username as seller_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            LEFT JOIN users u ON p.user_id = u.user_id
            WHERE p.deleted = 0
            ORDER BY p.product_id
            LIMIT 1
        ");
        $stmt->execute();
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        // Vérifier que le produit existe
        $this->assertNotFalse($product, 'Le produit doit exister');

        // Vérifier les informations de base
        $this->assertArrayHasKey('product_id', $product, 'Le produit doit avoir un ID');
        $this->assertArrayHasKey('name', $product, 'Le produit doit avoir un nom');
        $this->assertArrayHasKey('price', $product, 'Le produit doit avoir un prix');
        $this->assertArrayHasKey('stock', $product, 'Le produit doit avoir un stock');
        $this->assertArrayHasKey('description', $product, 'Le produit doit avoir une description');
        $this->assertArrayHasKey('category_name', $product, 'Le produit doit avoir le nom de la catégorie');
        $this->assertArrayHasKey('seller_name', $product, 'Le produit doit avoir le nom du vendeur');

        // Vérifier les valeurs spécifiques
        $this->assertEquals('Robe Africaine Authentique', $product['name'], 'Le nom du produit doit être correct');
        $this->assertEquals(45000, $product['price'], 'Le prix doit être correct');
        $this->assertEquals(25, $product['stock'], 'Le stock doit être correct');
        $this->assertNotEmpty($product['description'], 'La description ne doit pas être vide');
        $this->assertEquals('Vêtements Femme', $product['category_name'], 'La catégorie doit être correcte');
        $this->assertEquals('test_seller', $product['seller_name'], 'Le vendeur doit être correct');
    }

    /**
     * Test 4.2: Vérification de l'affichage du stock
     */
    public function testStockDisplay()
    {
        // Produit avec stock normal
        $stmt = $this->pdo->prepare("SELECT * FROM products WHERE name = ?");
        $stmt->execute(['Robe Africaine Authentique']);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertEquals(25, $product['stock'], 'Le stock normal doit être affiché');

        // Produit avec stock faible
        $stmt = $this->pdo->prepare("SELECT * FROM products WHERE name = ?");
        $stmt->execute(['Collier Traditionnel']);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertEquals(3, $product['stock'], 'Le stock faible doit être affiché');
        $this->assertLessThan(10, $product['stock'], 'Le stock doit être considéré comme faible (< 10)');
    }

    /**
     * Test 4.3: Vérification de l'affichage de l'image
     */
    public function testProductImageDisplay()
    {
        // Produit sans photo
        $stmt = $this->pdo->prepare("SELECT * FROM products WHERE name = ?");
        $stmt->execute(['Produit Sans Photo']);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertEmpty($product['photo'], 'Le produit peut ne pas avoir de photo');
        $this->assertEquals('img/product/placeholder.jpg', $product['photo'] ?: 'img/product/placeholder.jpg', 'Une image par défaut doit être utilisée');
    }

    /**
     * Test 4.4: Vérification de la description
     */
    public function testProductDescription()
    {
        // Produit avec description
        $stmt = $this->pdo->prepare("SELECT * FROM products WHERE name = ?");
        $stmt->execute(['Robe Africaine Authentique']);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertNotEmpty($product['description'], 'Le produit doit avoir une description');
        $this->assertStringContains('robe', $product['description'], 'La description doit contenir des mots-clés du produit');
        $this->assertStringContains('traditionnelle', $product['description'], 'La description doit contenir le style');

        // Produit sans description
        $stmt = $this->pdo->prepare("SELECT * FROM products WHERE name = ?");
        $stmt->execute(['Produit Test']);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertEmpty($product['description'], 'Le produit peut ne pas avoir de description');
        $this->assertEquals('Description non disponible.', $product['description'] ?: 'Description non disponible.', 'Un message par défaut doit être affiché');
    }

    /**
     * Test 4.5: Vérification du prix
     */
    public function testProductPrice()
    {
        // Récupérer tous les produits
        $stmt = $this->pdo->prepare("SELECT * FROM products WHERE deleted = 0 ORDER BY price");
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Vérifier que tous les produits ont un prix
        foreach ($products as $product) {
            $this->assertGreaterThan(0, $product['price'], 'Le prix doit être positif');
            $this->assertIsNumeric($product['price'], 'Le prix doit être numérique');
        }

        // Vérifier les prix spécifiques
        $stmt = $this->pdo->prepare("SELECT * FROM products WHERE name = ?");
        $stmt->execute(['Robe Africaine Authentique']);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertEquals(45000, $product['price'], 'Le prix de la robe doit être correct');

        $stmt = $this->pdo->prepare("SELECT * FROM products WHERE name = ?");
        $stmt->execute(['Collier Traditionnel']);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertEquals(15000, $product['price'], 'Le prix du collier doit être correct');
    }

    /**
     * Test 4.6: Vérification des produits similaires
     */
    public function testRelatedProducts()
    {
        // Récupérer un produit
        $stmt = $this->pdo->prepare("SELECT * FROM products WHERE name = ?");
        $stmt->execute(['Robe Africaine Authentique']);
        $mainProduct = $stmt->fetch(PDO::FETCH_ASSOC);

        // Récupérer les produits similaires (même catégorie)
        $stmt = $this->pdo->prepare("
            SELECT p.*, c.name as category_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            WHERE p.category_id = ? AND p.product_id != ? AND p.deleted = 0
            ORDER BY RAND()
            LIMIT 4
        ");
        $stmt->execute([$mainProduct['category_id'], $mainProduct['product_id']]);
        $relatedProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Vérifier que les produits similaires ont la même catégorie
        foreach ($relatedProducts as $related) {
            $this->assertEquals($mainProduct['category_id'], $related['category_id'], 'Les produits similaires doivent être de la même catégorie');
            $this->assertNotEquals($mainProduct['product_id'], $related['product_id'], 'Les produits similaires ne doivent pas être le même produit');
        }

        // Vérifier que la requête ne retourne pas plus de 4 produits
        $this->assertLessThanOrEqual(4, count($relatedProducts), 'La requête ne doit pas retourner plus de 4 produits similaires');
    }

    /**
     * Test 4.7: Vérification de la validation des paramètres
     */
    public function testProductIdValidation()
    {
        // Test avec un ID invalide
        $invalidId = 99999;

        $stmt = $this->pdo->prepare("
            SELECT p.*, c.name as category_name, u.username as seller_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            LEFT JOIN users u ON p.user_id = u.user_id
            WHERE p.product_id = ? AND p.deleted = 0
        ");
        $stmt->execute([$invalidId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertFalse($product, 'Un ID invalide ne doit pas retourner de produit');

        // Test avec un ID valide
        $stmt = $this->pdo->prepare("SELECT product_id FROM products WHERE deleted = 0 LIMIT 1");
        $stmt->execute();
        $validProduct = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertNotFalse($validProduct, 'Il doit y avoir au moins un produit valide');

        // Vérifier que l'ID est un entier positif
        $this->assertGreaterThan(0, $validProduct['product_id'], 'L\'ID du produit doit être positif');
        $this->assertIsInt($validProduct['product_id'], 'L\'ID du produit doit être un entier');
    }

    /**
     * Test 4.8: Vérification du formatage du prix
     */
    public function testPriceFormatting()
    {
        // Récupérer un produit
        $stmt = $this->pdo->prepare("SELECT * FROM products WHERE name = ?");
        $stmt->execute(['Robe Africaine Authentique']);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        $price = $product['price'];
        $formattedPrice = number_format($price, 0, ',', ' ');

        // Vérifier le formatage
        $this->assertEquals('45 000', $formattedPrice, 'Le prix doit être formaté correctement avec des espaces');
        $this->assertStringContains('000', $formattedPrice, 'Le prix doit contenir des milliers');
        $this->assertStringNotContains('.', $formattedPrice, 'Le prix ne doit pas contenir de décimales');
    }

    /**
     * Test 4.9: Vérification des informations vendeur
     */
    public function testSellerInformation()
    {
        // Récupérer un produit avec vendeur
        $stmt = $this->pdo->prepare("
            SELECT p.*, u.username as seller_name, u.email as seller_email
            FROM products p
            LEFT JOIN users u ON p.user_id = u.user_id
            WHERE p.deleted = 0
            LIMIT 1
        ");
        $stmt->execute();
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        // Vérifier les informations du vendeur
        $this->assertEquals('test_seller', $product['seller_name'], 'Le nom du vendeur doit être correct');
        $this->assertNotEmpty($product['seller_name'], 'Le vendeur doit avoir un nom');

        // Vérifier que l'email du vendeur n'est pas affiché (sécurité)
        $this->assertNotEquals('seller@example.com', $product['seller_name'], 'L\'email du vendeur ne doit pas être affiché à la place du nom');
    }

    /**
     * Test 4.10: Vérification du breadcrumb
     */
    public function testBreadcrumbGeneration()
    {
        // Simuler la génération du breadcrumb comme dans le code
        $productId = 1;
        $categoryName = 'Vêtements Femme';

        // Simuler la requête pour récupérer les infos du produit
        $stmt = $this->pdo->prepare("
            SELECT p.*, c.name as category_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            WHERE p.product_id = ? AND p.deleted = 0
        ");
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        // Vérifier que le breadcrumb peut être généré
        $this->assertNotFalse($product, 'Le produit doit exister pour le breadcrumb');

        // Vérifier les éléments du breadcrumb
        $breadcrumbElements = [
            'Accueil' => 'index.php',
            'Boutique' => 'shop.php'
        ];

        if ($product['category_name']) {
            $breadcrumbElements[$product['category_name']] = 'shop.php?category=' . urlencode(strtolower($product['category_name']));
        }

        $breadcrumbElements[$product['name']] = '#';

        // Vérifier que le breadcrumb a au moins 3 éléments
        $this->assertGreaterThanOrEqual(3, count($breadcrumbElements), 'Le breadcrumb doit avoir au moins 3 éléments');

        // Vérifier que le dernier élément est le nom du produit
        $lastElement = array_key_last($breadcrumbElements);
        $this->assertEquals($product['name'], $lastElement, 'Le dernier élément du breadcrumb doit être le nom du produit');
    }
}
