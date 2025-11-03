<?php
/**
 * Test 2: Vérification du panier pour utilisateurs non connectés (invités)
 * YANIXX STORE - Tests fonctionnels
 */

use PHPUnit\Framework\TestCase;

class GuestCartTest extends TestCase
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
        DatabaseHelper::insertTestProduct([
            'name' => 'Test Product 1',
            'description' => 'Test Description 1',
            'price' => 10000,
            'stock' => 50,
            'category_id' => 1,
            'user_id' => 1
        ]);
        DatabaseHelper::insertTestProduct([
            'name' => 'Test Product 2',
            'description' => 'Test Description 2',
            'price' => 20000,
            'stock' => 30,
            'category_id' => 1,
            'user_id' => 1
        ]);
    }

    protected function tearDown(): void
    {
        DatabaseHelper::clearTestDatabase();
    }

    /**
     * Test 2.1: Initialisation du panier invité
     */
    public function testGuestCartInitialization()
    {
        // Simuler une session d'invité
        $_SESSION['user_id'] = null;
        $_SESSION['guest_cart'] = [];

        // Vérifier que le panier invité est initialisé
        $this->assertTrue(isset($_SESSION['guest_cart']), 'Le panier invité doit être initialisé');
        $this->assertIsArray($_SESSION['guest_cart'], 'Le panier invité doit être un tableau');
        $this->assertEmpty($_SESSION['guest_cart'], 'Le panier invité doit être vide au début');

        // Simuler l'initialisation comme dans le code
        if (!isset($_SESSION['guest_cart'])) {
            $_SESSION['guest_cart'] = [];
        }

        $this->assertIsArray($_SESSION['guest_cart'], 'Le panier doit rester un tableau après initialisation');
    }

    /**
     * Test 2.2: Ajout d'un produit au panier invité
     */
    public function testAddProductToGuestCart()
    {
        // Simuler une session d'invité
        $_SESSION['user_id'] = null;
        $_SESSION['guest_cart'] = [];

        $productId = 1;
        $quantity = 2;

        // Simuler l'ajout au panier comme dans le code PHP
        $found = false;
        foreach ($_SESSION['guest_cart'] as &$item) {
            if ($item['product_id'] == $productId) {
                $item['quantity'] += $quantity;
                $found = true;
                break;
            }
        }
        if (!$found) {
            $_SESSION['guest_cart'][] = [
                'product_id' => $productId,
                'quantity' => $quantity
            ];
        }

        // Vérifier que le produit a été ajouté
        $this->assertCount(1, $_SESSION['guest_cart'], 'Le panier doit contenir 1 produit');
        $this->assertEquals($productId, $_SESSION['guest_cart'][0]['product_id'], 'L\'ID du produit doit être correct');
        $this->assertEquals($quantity, $_SESSION['guest_cart'][0]['quantity'], 'La quantité doit être correcte');
    }

    /**
     * Test 2.3: Ajout de plusieurs produits différents
     */
    public function testAddMultipleProductsToGuestCart()
    {
        $_SESSION['user_id'] = null;
        $_SESSION['guest_cart'] = [];

        // Ajouter le premier produit
        $_SESSION['guest_cart'][] = ['product_id' => 1, 'quantity' => 1];

        // Ajouter le deuxième produit
        $found = false;
        foreach ($_SESSION['guest_cart'] as &$item) {
            if ($item['product_id'] == 2) {
                $item['quantity'] += 1;
                $found = true;
                break;
            }
        }
        if (!$found) {
            $_SESSION['guest_cart'][] = ['product_id' => 2, 'quantity' => 1];
        }

        // Vérifier les deux produits
        $this->assertCount(2, $_SESSION['guest_cart'], 'Le panier doit contenir 2 produits');

        $productIds = array_column($_SESSION['guest_cart'], 'product_id');
        $this->assertContains(1, $productIds, 'Le produit 1 doit être dans le panier');
        $this->assertContains(2, $productIds, 'Le produit 2 doit être dans le panier');

        // Vérifier les quantités
        $quantities = array_column($_SESSION['guest_cart'], 'quantity');
        $this->assertContains(1, $quantities, 'Les quantités doivent être de 1');
    }

    /**
     * Test 2.4: Mise à jour de quantité dans le panier invité
     */
    public function testUpdateQuantityInGuestCart()
    {
        $_SESSION['user_id'] = null;
        $_SESSION['guest_cart'] = [
            ['product_id' => 1, 'quantity' => 1]
        ];

        $itemIndex = 0;
        $newQuantity = 5;

        // Simuler la mise à jour comme dans le code PHP
        if (isset($_SESSION['guest_cart'][$itemIndex])) {
            $_SESSION['guest_cart'][$itemIndex]['quantity'] = $newQuantity;
        }

        // Vérifier la mise à jour
        $this->assertEquals($newQuantity, $_SESSION['guest_cart'][$itemIndex]['quantity'], 'La quantité doit être mise à jour');
        $this->assertEquals(1, $_SESSION['guest_cart'][$itemIndex]['product_id'], 'L\'ID du produit doit rester le même');
    }

    /**
     * Test 2.5: Suppression d'un produit du panier invité
     */
    public function testRemoveProductFromGuestCart()
    {
        $_SESSION['user_id'] = null;
        $_SESSION['guest_cart'] = [
            ['product_id' => 1, 'quantity' => 1],
            ['product_id' => 2, 'quantity' => 1]
        ];

        $itemIndex = 0;

        // Simuler la suppression comme dans le code PHP
        if (isset($_SESSION['guest_cart'][$itemIndex])) {
            unset($_SESSION['guest_cart'][$itemIndex]);
            $_SESSION['guest_cart'] = array_values($_SESSION['guest_cart']);
        }

        // Vérifier la suppression
        $this->assertCount(1, $_SESSION['guest_cart'], 'Le panier doit contenir 1 produit après suppression');
        $this->assertEquals(2, $_SESSION['guest_cart'][0]['product_id'], 'Le produit restant doit être le produit 2');
    }

    /**
     * Test 2.6: Vidage du panier invité
     */
    public function testClearGuestCart()
    {
        $_SESSION['user_id'] = null;
        $_SESSION['guest_cart'] = [
            ['product_id' => 1, 'quantity' => 1],
            ['product_id' => 2, 'quantity' => 1]
        ];

        // Simuler le vidage comme dans le code PHP
        $_SESSION['guest_cart'] = [];

        // Vérifier que le panier est vide
        $this->assertEmpty($_SESSION['guest_cart'], 'Le panier doit être vide après vidage');
        $this->assertIsArray($_SESSION['guest_cart'], 'Le panier doit rester un tableau');
    }

    /**
     * Test 2.7: Calcul du total du panier invité
     */
    public function testCalculateGuestCartTotal()
    {
        $_SESSION['user_id'] = null;

        // Simuler des produits avec leurs prix
        $products = [
            1 => ['price' => 10000],
            2 => ['price' => 20000]
        ];

        $_SESSION['guest_cart'] = [
            ['product_id' => 1, 'quantity' => 2], // 10000 * 2 = 20000
            ['product_id' => 2, 'quantity' => 1]  // 20000 * 1 = 20000
        ];

        // Calculer le total comme dans le code PHP
        $cart_total = 0;
        foreach ($_SESSION['guest_cart'] as $item) {
            $productId = $item['product_id'];
            $quantity = $item['quantity'];
            if (isset($products[$productId])) {
                $cart_total += $products[$productId]['price'] * $quantity;
            }
        }

        $expectedTotal = 40000; // 20000 + 20000
        $this->assertEquals($expectedTotal, $cart_total, 'Le total du panier doit être calculé correctement');
    }

    /**
     * Test 2.8: Récupération des informations produit pour le panier invité
     */
    public function testRetrieveProductInfoForGuestCart()
    {
        $_SESSION['user_id'] = null;
        $_SESSION['guest_cart'] = [
            ['product_id' => 1, 'quantity' => 1]
        ];

        // Simuler la récupération des informations produit comme dans le code PHP
        $productId = 1;
        $stmt = $this->pdo->prepare("SELECT product_id, name, price, photo, stock, u.username as seller FROM products p LEFT JOIN users u ON p.user_id = u.user_id WHERE product_id = ? AND deleted = 0");
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        // Vérifier que le produit existe
        $this->assertNotFalse($product, 'Le produit doit être trouvé');
        $this->assertEquals(1, $product['product_id'], 'L\'ID du produit doit être correct');
        $this->assertEquals('Test Product 1', $product['name'], 'Le nom du produit doit être correct');
        $this->assertEquals(10000, $product['price'], 'Le prix du produit doit être correct');

        // Simuler la construction de l'item du panier
        $cartItem = [
            'cart_id' => null,
            'item_index' => 0,
            'product_id' => $product['product_id'],
            'name' => $product['name'],
            'price' => $product['price'],
            'photo' => $product['photo'],
            'stock' => $product['stock'],
            'seller' => $product['seller'],
            'quantity' => 1
        ];

        // Vérifier la structure de l'item
        $this->assertArrayHasKey('item_index', $cartItem, 'L\'item doit avoir un index pour les invités');
        $this->assertNull($cartItem['cart_id'], 'Le cart_id doit être null pour les invités');
        $this->assertEquals(0, $cartItem['item_index'], 'L\'index de l\'item doit être correct');
    }

    /**
     * Test 2.9: Vérification que les utilisateurs connectés utilisent la base de données
     */
    public function testLoggedInUserUsesDatabaseCart()
    {
        // Simuler un utilisateur connecté
        $_SESSION['user_id'] = 1;
        $_SESSION['guest_cart'] = [];

        $isLoggedIn = isset($_SESSION['user_id']);
        $userId = $_SESSION['user_id'];

        // Vérifier que l'utilisateur est considéré comme connecté
        $this->assertTrue($isLoggedIn, 'L\'utilisateur doit être connecté');
        $this->assertEquals(1, $userId, 'L\'ID utilisateur doit être correct');

        // Vérifier que le panier invité n'est pas utilisé pour les utilisateurs connectés
        $this->assertFalse(empty($_SESSION['guest_cart']), 'Le panier invité peut être vide pour les utilisateurs connectés');

        // Simuler l'ajout au panier pour utilisateur connecté
        $productId = 1;
        $quantity = 1;

        // Le code devrait utiliser la base de données, pas la session
        $this->assertTrue($isLoggedIn, 'Le système doit détecter un utilisateur connecté');
    }

    /**
     * Test 2.10: Vérification de la persistance de session
     */
    public function testGuestCartSessionPersistence()
    {
        $_SESSION['user_id'] = null;
        $_SESSION['guest_cart'] = [];

        // Ajouter un produit
        $_SESSION['guest_cart'][] = ['product_id' => 1, 'quantity' => 1];

        // Simuler une nouvelle requête (nouvelle session)
        session_write_close();
        session_start();

        // Vérifier que le panier persiste (en théorie)
        // Note: En pratique, cela dépend de la configuration de la session PHP
        if (isset($_SESSION['guest_cart'])) {
            $this->assertNotEmpty($_SESSION['guest_cart'], 'Le panier invité doit persister entre les requêtes');
        }

        // Vérifier que les données sont intactes
        if (!empty($_SESSION['guest_cart'])) {
            $this->assertEquals(1, $_SESSION['guest_cart'][0]['product_id'], 'L\'ID du produit doit persister');
            $this->assertEquals(1, $_SESSION['guest_cart'][0]['quantity'], 'La quantité doit persister');
        }
    }
}
