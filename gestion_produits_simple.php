<?php
ob_start();
require_once 'config.php';
session_start();

// Vérifier si l'utilisateur est connecté et est admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$userName = $_SESSION['username'] ?? 'Admin';

global $pdo;
try {
    if (!$pdo) {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    // Gestion des actions
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        // AJOUTER UN PRODUIT
        if (isset($_POST['add_product'])) {
            $name = trim($_POST['name']);
            $description = trim($_POST['description']);
            $price = floatval($_POST['price']);
            $stock = intval($_POST['stock']);
            $category_id = intval($_POST['category_id']);
            $user_id = $_SESSION['user_id'];
            $photo = '';

            if (!is_dir('Uploads')) {
                mkdir('Uploads', 0777, true);
            }

            if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
                $uploadDir = 'Uploads/';
                $photo = $uploadDir . uniqid() . '_' . basename($_FILES['photo']['name']);
                move_uploaded_file($_FILES['photo']['tmp_name'], $photo);
            }

            $stmt = $pdo->prepare("INSERT INTO products (name, description, price, stock, category_id, user_id, photo, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
            $stmt->execute([$name, $description, $price, $stock, $category_id, $user_id, $photo]);
            header("Location: gestion_produits_simple.php?message=Produit ajouté avec succès");
            exit;
        }

        // SUPPRIMER UN PRODUIT
        if (isset($_POST['delete_product'])) {
            $productId = intval($_POST['product_id']);
            $stmt = $pdo->prepare("UPDATE products SET deleted = 1, updated_at = NOW() WHERE product_id = ?");
            $stmt->execute([$productId]);
            header("Location: gestion_produits_simple.php?message=Produit supprimé avec succès");
            exit;
        }
    }

    // Récupérer tous les produits
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name, u.username as user_username 
                           FROM products p 
                           LEFT JOIN categories c ON p.category_id = c.category_id 
                           LEFT JOIN users u ON p.user_id = u.user_id 
                           WHERE p.deleted = 0
                           ORDER BY p.created_at DESC");
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Liste des catégories
    $stmt = $pdo->query("SELECT category_id, name FROM categories");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>Gestion des Produits - YANIXX STORE</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">

    <style>
        body {
            background-color: #f4f6f9;
            font-family: 'Nunito Sans', sans-serif;
        }
        .sidebar {
            width: 280px;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            background: linear-gradient(180deg, #1e3a8a 0%, #1e40af 100%);
            color: white;
            padding-top: 20px;
            z-index: 1000;
            overflow-y: auto;
        }
        .sidebar a {
            color: white;
            padding: 15px 20px;
            display: flex;
            align-items: center;
            text-decoration: none;
            gap: 15px;
            transition: all 0.3s ease;
        }
        .sidebar a:hover {
            background-color: rgba(255,255,255,0.1);
            padding-left: 25px;
        }
        .content {
            margin-left: 280px;
            padding: 30px;
        }
        .success {
            background: #d1fae5;
            color: #065f46;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .product-form {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        table {
            width: 100%;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        th {
            background: #1e3a8a;
            color: white;
            padding: 15px;
        }
        td {
            padding: 15px;
            border-bottom: 1px solid #e5e7eb;
        }
        .btn-danger {
            background: #ef4444;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            color: white;
            cursor: pointer;
        }
        .btn-danger:hover {
            background: #dc2626;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h4 class="text-center">🛡️ ADMIN PANEL</h4>
        <a href="admin_dashboard.php"><i class="fa fa-dashboard"></i> Tableau de Bord</a>
        <a href="user_management.php?section=gestion-users"><i class="fa fa-users"></i> Gestion Utilisateurs</a>
        <a href="gestion_produits_simple.php"><i class="fa fa-shopping-cart"></i> Gestion Produits</a>
        <a href="shop.php"><i class="fa fa-shopping-bag"></i> Voir la Boutique</a>
        <a href="logout.php"><i class="fa fa-sign-out"></i> Déconnexion</a>
    </div>

    <div class="content">
        <h1>Gestion des Produits</h1>
        
        <?php if (isset($_GET['message'])): ?>
            <div class="success"><?php echo htmlspecialchars($_GET['message']); ?></div>
        <?php endif; ?>

        <!-- Formulaire d'ajout -->
        <div class="product-form">
            <h3>Ajouter un Produit</h3>
            <form method="post" enctype="multipart/form-data">
                <div class="mb-3">
                    <label>Nom du produit</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="3" required></textarea>
                </div>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label>Prix (€)</label>
                        <input type="number" step="0.01" name="price" class="form-control" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Stock</label>
                        <input type="number" name="stock" class="form-control" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Catégorie</label>
                        <select name="category_id" class="form-select" required>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['category_id']; ?>">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label>Photo</label>
                    <input type="file" name="photo" class="form-control">
                </div>
                <button type="submit" name="add_product" class="btn btn-primary">Ajouter le produit</button>
            </form>
        </div>

        <!-- Liste des produits -->
        <h3>Liste des Produits</h3>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom</th>
                    <th>Prix</th>
                    <th>Stock</th>
                    <th>Catégorie</th>
                    <th>Photo</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><?php echo $product['product_id']; ?></td>
                        <td><?php echo htmlspecialchars($product['name']); ?></td>
                        <td><?php echo number_format($product['price'], 2); ?> €</td>
                        <td><?php echo $product['stock']; ?></td>
                        <td><?php echo htmlspecialchars($product['category_name'] ?? 'N/A'); ?></td>
                        <td>
                            <?php if ($product['photo']): ?>
                                <img src="<?php echo htmlspecialchars($product['photo']); ?>" width="50" alt="Photo">
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                <button type="submit" name="delete_product" class="btn-danger" 
                                        onclick="return confirm('Voulez-vous vraiment supprimer ce produit ?');">
                                    Supprimer
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
<?php ob_end_flush(); ?>
