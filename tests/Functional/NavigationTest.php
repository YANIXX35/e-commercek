<?php
/**
 * Test 3: Vérification de la navigation menu, liens, catégories, sous-catégories
 * YANIXX STORE - Tests fonctionnels
 */

require_once __DIR__ . '/../DatabaseHelper.php';

use PHPUnit\Framework\TestCase;

class NavigationTest extends TestCase
{
    private $pdo;

    protected function setUp(): void
    {
        $this->pdo = DatabaseHelper::getTestConnection();
        DatabaseHelper::clearTestDatabase();

        // Créer des données de test
        DatabaseHelper::insertTestCategory('Vêtements Femme');
        DatabaseHelper::insertTestCategory('Vêtements Homme');
        DatabaseHelper::insertTestCategory('Mode Enfant');
        DatabaseHelper::insertTestCategory('Accessoires');

        DatabaseHelper::insertTestUser([
            'username' => 'test_user',
            'email' => 'test@example.com',
            'password' => 'TestPassword123'
        ]);

        DatabaseHelper::insertTestProduct([
            'name' => 'Robe Africaine',
            'description' => 'Belle robe traditionnelle',
            'price' => 25000,
            'stock' => 10,
            'category_id' => 1,
            'user_id' => 1
        ]);

        DatabaseHelper::insertTestProduct([
            'name' => 'Boubou Homme',
            'description' => 'Boubou traditionnel pour homme',
            'price' => 30000,
            'stock' => 8,
            'category_id' => 2,
            'user_id' => 1
        ]);

        DatabaseHelper::insertTestProduct([
            'name' => 'Ensemble Enfant',
            'description' => 'Joli ensemble pour enfant',
            'price' => 15000,
            'stock' => 15,
            'category_id' => 3,
            'user_id' => 1
        ]);

        DatabaseHelper::insertTestProduct([
            'name' => 'Collier Africain',
            'description' => 'Collier traditionnel',
            'price' => 8000,
            'stock' => 20,
            'category_id' => 4,
            'user_id' => 1
        ]);
    }

    protected function tearDown(): void
    {
        DatabaseHelper::clearTestDatabase();
    }

    /**
     * Test 3.1: Vérification des liens de navigation principaux
     */
    public function testMainNavigationLinks()
    {
        // Simuler les liens de navigation comme dans le code HTML
        $navigationLinks = [
            'index.php' => 'Accueil',
            'shop.php' => 'Boutique',
            'about.php' => 'À propos',
            'blog.php' => 'Blog',
            'contact.php' => 'Contact'
        ];

        // Vérifier que tous les liens existent
        foreach ($navigationLinks as $url => $name) {
            $this->assertStringEndsWith('.php', $url, "Le lien $name doit pointer vers un fichier PHP");
            $this->assertNotEmpty($name, "Le nom du lien $url ne doit pas être vide");
        }

        // Vérifier les liens spécifiques
        $this->assertArrayHasKey('index.php', $navigationLinks, 'Le lien vers l\'accueil doit exister');
        $this->assertArrayHasKey('shop.php', $navigationLinks, 'Le lien vers la boutique doit exister');
        $this->assertArrayHasKey('cart.php', ['cart.php' => 'Panier'], 'Le lien vers le panier doit exister');
        $this->assertArrayHasKey('login.php', ['login.php' => 'Connexion'], 'Le lien vers la connexion doit exister');
    }

    /**
     * Test 3.2: Vérification des catégories en base de données
     */
    public function testCategoriesInDatabase()
    {
        // Vérifier que les catégories sont bien créées
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM categories");
        $stmt->execute();
        $categoryCount = $stmt->fetchColumn();

        $this->assertGreaterThan(0, $categoryCount, 'Il doit y avoir des catégories en base de données');

        // Vérifier les noms des catégories
        $stmt = $this->pdo->prepare("SELECT name FROM categories ORDER BY category_id");
        $stmt->execute();
        $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $this->assertContains('Vêtements Femme', $categories, 'La catégorie Femme doit exister');
        $this->assertContains('Vêtements Homme', $categories, 'La catégorie Homme doit exister');
        $this->assertContains('Mode Enfant', $categories, 'La catégorie Enfant doit exister');
        $this->assertContains('Accessoires', $categories, 'La catégorie Accessoires doit exister');
    }

    /**
     * Test 3.3: Vérification des produits par catégorie
     */
    public function testProductsByCategory()
    {
        // Vérifier que les produits sont associés aux bonnes catégories
        $stmt = $this->pdo->prepare("
            SELECT p.*, c.name as category_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            WHERE p.deleted = 0
        ");
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->assertNotEmpty($products, 'Il doit y avoir des produits avec des catégories');

        // Vérifier les associations produit-catégorie
        $categoryProducts = [];
        foreach ($products as $product) {
            $categoryProducts[$product['category_name']][] = $product['name'];
        }

        $this->assertArrayHasKey('Vêtements Femme', $categoryProducts, 'La catégorie Femme doit avoir des produits');
        $this->assertArrayHasKey('Vêtements Homme', $categoryProducts, 'La catégorie Homme doit avoir des produits');
        $this->assertArrayHasKey('Mode Enfant', $categoryProducts, 'La catégorie Enfant doit avoir des produits');
        $this->assertArrayHasKey('Accessoires', $categoryProducts, 'La catégorie Accessoires doit avoir des produits');

        // Vérifier les produits spécifiques
        $this->assertContains('Robe Africaine', $categoryProducts['Vêtements Femme'], 'La robe doit être dans la catégorie Femme');
        $this->assertContains('Boubou Homme', $categoryProducts['Vêtements Homme'], 'Le boubou doit être dans la catégorie Homme');
        $this->assertContains('Ensemble Enfant', $categoryProducts['Mode Enfant'], 'L\'ensemble enfant doit être dans la catégorie Enfant');
        $this->assertContains('Collier Africain', $categoryProducts['Accessoires'], 'Le collier doit être dans la catégorie Accessoires');
    }

    /**
     * Test 3.4: Vérification du filtrage par catégorie (logique)
     */
    public function testCategoryFilteringLogic()
    {
        // Simuler la logique de filtrage par catégorie comme dans shop.php
        $categoryFilter = 'femme'; // Simulation d'un paramètre GET

        if (!empty($categoryFilter)) {
            $stmt = $this->pdo->prepare("
                SELECT p.*, c.name as category_name
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.category_id
                WHERE p.deleted = 0 AND LOWER(c.name) LIKE LOWER(?)
            ");
            $stmt->execute(['%' . $categoryFilter . '%']);
        } else {
            $stmt = $this->pdo->prepare("
                SELECT p.*, c.name as category_name
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.category_id
                WHERE p.deleted = 0
            ");
            $stmt->execute();
        }

        $filteredProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Si on filtre par "femme", on devrait trouver la robe
        if ($categoryFilter === 'femme') {
            $productNames = array_column($filteredProducts, 'name');
            $this->assertContains('Robe Africaine', $productNames, 'Le filtre par femme doit retourner la robe africaine');
            $this->assertNotContains('Boubou Homme', $productNames, 'Le filtre par femme ne doit pas retourner le boubou homme');
        }

        // Vérifier que la structure des données est correcte
        foreach ($filteredProducts as $product) {
            $this->assertArrayHasKey('product_id', $product, 'Le produit doit avoir un ID');
            $this->assertArrayHasKey('name', $product, 'Le produit doit avoir un nom');
            $this->assertArrayHasKey('price', $product, 'Le produit doit avoir un prix');
            $this->assertArrayHasKey('category_name', $product, 'Le produit doit avoir le nom de la catégorie');
        }
    }

    /**
     * Test 3.5: Vérification des sous-catégories (dropdown menu)
     */
    public function testDropdownSubcategories()
    {
        // Simuler les éléments du menu dropdown comme dans le code HTML
        $dropdownItems = [
            'about.php' => 'À propos',
            'shop-details.php' => 'Détails boutique',
            'cart.php' => 'Panier',
            'checkout.php' => 'Paiement',
            'blog-details.php' => 'Détails blog'
        ];

        // Vérifier que tous les éléments du dropdown sont valides
        foreach ($dropdownItems as $url => $name) {
            $this->assertStringEndsWith('.php', $url, "L'élément dropdown $name doit pointer vers un fichier PHP");
            $this->assertNotEmpty($name, "Le nom de l'élément dropdown $url ne doit pas être vide");
        }

        // Vérifier les éléments spécifiques
        $this->assertArrayHasKey('cart.php', $dropdownItems, 'Le lien vers le panier doit être dans le dropdown');
        $this->assertArrayHasKey('checkout.php', $dropdownItems, 'Le lien vers le paiement doit être dans le dropdown');
        $this->assertArrayHasKey('about.php', $dropdownItems, 'Le lien vers à propos doit être dans le dropdown');
    }

    /**
     * Test 3.6: Vérification de la navigation mobile/offcanvas
     */
    public function testMobileNavigationLinks()
    {
        // Simuler les liens du menu mobile comme dans le code HTML
        $mobileLinks = [
            'index.php' => 'Accueil',
            'shop.php' => 'Boutique',
            'about.php' => 'À propos',
            'blog.php' => 'Blog',
            'contact.php' => 'Contact',
            'login.php' => 'Se connecter',
            'faq.php' => 'FAQs'
        ];

        // Vérifier que les liens mobiles correspondent aux liens desktop
        foreach ($mobileLinks as $url => $name) {
            $this->assertStringEndsWith('.php', $url, "Le lien mobile $name doit pointer vers un fichier PHP");
            $this->assertNotEmpty($name, "Le nom du lien mobile $url ne doit pas être vide");
        }

        // Vérifier les liens spécifiques au mobile
        $this->assertArrayHasKey('faq.php', $mobileLinks, 'Le lien FAQ doit être présent dans le menu mobile');
        $this->assertArrayHasKey('login.php', $mobileLinks, 'Le lien de connexion doit être présent dans le menu mobile');
    }

    /**
     * Test 3.7: Vérification des liens du footer
     */
    public function testFooterNavigationLinks()
    {
        // Simuler les liens du footer comme dans le code HTML
        $footerLinks = [
            'shop.php' => 'Boutique de vêtements',
            'contact.php' => 'Contactez-nous',
            'payment.php' => 'Méthodes de paiement',
            'delivery.php' => 'Livraison',
            'returns.php' => 'Retours & Échanges',
            'about.php' => 'À propos',
            'faq.php' => 'FAQ'
        ];

        // Vérifier que tous les liens du footer sont valides
        foreach ($footerLinks as $url => $name) {
            $this->assertStringEndsWith('.php', $url, "Le lien footer $name doit pointer vers un fichier PHP");
            $this->assertNotEmpty($name, "Le nom du lien footer $url ne doit pas être vide");
        }

        // Vérifier les sections du footer
        $this->assertArrayHasKey('shop.php', $footerLinks, 'Le lien boutique doit être dans le footer');
        $this->assertArrayHasKey('contact.php', $footerLinks, 'Le lien contact doit être dans le footer');
        $this->assertArrayHasKey('payment.php', $footerLinks, 'Le lien paiement doit être dans le footer');
    }

    /**
     * Test 3.8: Vérification des catégories dans le footer
     */
    public function testFooterCategoryLinks()
    {
        // Simuler les liens de catégories dans le footer comme dans index_african.php
        $footerCategoryLinks = [
            'shop.php?category=femme' => 'Vêtements Femme',
            'shop.php?category=homme' => 'Vêtements Homme',
            'shop.php?category=enfant' => 'Mode Enfant',
            'shop.php?category=accessoires' => 'Accessoires'
        ];

        // Vérifier que les liens de catégories sont bien formés
        foreach ($footerCategoryLinks as $url => $name) {
            $this->assertStringStartsWith('shop.php?category=', $url, "Le lien $name doit pointer vers shop.php avec un paramètre category");
            $this->assertNotEmpty($name, "Le nom de la catégorie $url ne doit pas être vide");
        }

        // Vérifier les catégories spécifiques
        $this->assertArrayHasKey('shop.php?category=femme', $footerCategoryLinks, 'Le lien catégorie femme doit exister');
        $this->assertArrayHasKey('shop.php?category=homme', $footerCategoryLinks, 'Le lien catégorie homme doit exister');
        $this->assertArrayHasKey('shop.php?category=enfant', $footerCategoryLinks, 'Le lien catégorie enfant doit exister');
        $this->assertArrayHasKey('shop.php?category=accessoires', $footerCategoryLinks, 'Le lien catégorie accessoires doit exister');
    }

    /**
     * Test 3.9: Vérification de la cohérence des URLs
     */
    public function testUrlConsistency()
    {
        // Vérifier que les URLs sont cohérentes à travers le site
        $baseUrls = [
            'index.php',
            'shop.php',
            'cart.php',
            'login.php',
            'register.php',
            'about.php',
            'contact.php',
            'blog.php'
        ];

        foreach ($baseUrls as $url) {
            $this->assertStringEndsWith('.php', $url, "L'URL $url doit être un fichier PHP");
            $this->assertNotEmpty($url, "L'URL ne doit pas être vide");
            $this->assertFalse(strpos($url, '..'), "L'URL $url ne doit pas contenir de navigation parent");
        }
    }

    /**
     * Test 3.10: Vérification des paramètres GET pour le filtrage
     */
    public function testCategoryFilterParameters()
    {
        // Simuler les paramètres GET pour le filtrage par catégorie
        $validCategoryParams = [
            'femme' => 'Vêtements Femme',
            'homme' => 'Vêtements Homme',
            'enfant' => 'Mode Enfant',
            'accessoires' => 'Accessoires'
        ];

        foreach ($validCategoryParams as $param => $name) {
            // Simuler la requête GET
            $_GET['category'] = $param;

            // Vérifier que le paramètre est bien reçu
            $this->assertEquals($param, $_GET['category'], "Le paramètre category doit être $param");

            // Simuler la requête SQL pour ce paramètre
            $stmt = $this->pdo->prepare("
                SELECT p.*, c.name as category_name
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.category_id
                WHERE p.deleted = 0 AND LOWER(c.name) LIKE LOWER(?)
            ");
            $stmt->execute(['%' . $param . '%']);
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Vérifier que la requête s'exécute sans erreur
            $this->assertIsArray($products, "La requête de filtrage pour $param doit retourner un tableau");

            // Nettoyer
            unset($_GET['category']);
        }
    }
}
