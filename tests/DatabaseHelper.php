<?php
/**
 * Classe helper pour les tests de base de données
 * YANIXX STORE - Tests
 */

class DatabaseHelper
{
    private static $pdo = null;

    /**
     * Obtenir une connexion PDO pour les tests
     */
    public static function getTestConnection()
    {
        if (self::$pdo === null) {
            $host = 'localhost';
            $dbname = 'vente';
            $username = 'root';
            $password = '';

            try {
                self::$pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
                self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$pdo->exec("SET NAMES 'utf8mb4'");
            } catch (PDOException $e) {
                throw new Exception("Erreur de connexion à la base de test : " . $e->getMessage());
            }
        }

        return self::$pdo;
    }

    /**
     * Vider la base de données de test
     */
    public static function clearTestDatabase()
    {
        $pdo = self::getTestConnection();

        // Supprimer les données dans l'ordre des dépendances
        $tables = [
            'cart',
            'orders',
            'order_items',
            'wishlist',
            'products',
            'categories',
            'users',
            'password_resets',
            'blog'
        ];

        foreach ($tables as $table) {
            try {
                $pdo->exec("DELETE FROM $table");
            } catch (PDOException $e) {
                // Table peut ne pas exister, continuer
            }
        }

        // Réinitialiser les auto-increments
        foreach ($tables as $table) {
            try {
                $pdo->exec("ALTER TABLE $table AUTO_INCREMENT = 1");
            } catch (PDOException $e) {
                // Table peut ne pas exister, continuer
            }
        }
    }

    /**
     * Insérer une catégorie de test
     */
    public static function insertTestCategory($name)
    {
        $pdo = self::getTestConnection();

        $stmt = $pdo->prepare("INSERT INTO categories (name, created_at, updated_at) VALUES (?, NOW(), NOW())");
        $stmt->execute([$name]);

        return $pdo->lastInsertId();
    }

    /**
     * Insérer un utilisateur de test
     */
    public static function insertTestUser($data)
    {
        $pdo = self::getTestConnection();

        $password = password_hash($data['password'], PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, created_at, updated_at) VALUES (?, ?, ?, 'user', NOW(), NOW())");
        $stmt->execute([$data['username'], $data['email'], $password]);

        return $pdo->lastInsertId();
    }

    /**
     * Insérer un produit de test
     */
    public static function insertTestProduct($data)
    {
        $pdo = self::getTestConnection();

        $stmt = $pdo->prepare("INSERT INTO products (name, description, price, stock, category_id, user_id, photo, deleted, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, '', 0, NOW(), NOW())");
        $stmt->execute([$data['name'], $data['description'], $data['price'], $data['stock'], $data['category_id'], $data['user_id']]);

        return $pdo->lastInsertId();
    }

    /**
     * Insérer un élément dans le panier de test
     */
    public static function insertTestCartItem($userId, $productId, $quantity)
    {
        $pdo = self::getTestConnection();

        $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())");
        $stmt->execute([$userId, $productId, $quantity]);

        return $pdo->lastInsertId();
    }

    /**
     * Récupérer un produit par ID
     */
    public static function getTestProduct($productId)
    {
        $pdo = self::getTestConnection();

        $stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ? AND deleted = 0");
        $stmt->execute([$productId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Récupérer les éléments du panier d'un utilisateur
     */
    public static function getTestCartItems($userId)
    {
        $pdo = self::getTestConnection();

        $stmt = $pdo->prepare("SELECT * FROM cart WHERE user_id = ?");
        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Vérifier si une table existe
     */
    public static function tableExists($tableName)
    {
        $pdo = self::getTestConnection();

        $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$tableName]);

        return $stmt->rowCount() > 0;
    }
}
