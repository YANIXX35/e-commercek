<?php
ob_start();
session_start();
require_once 'config.php';

// Vérifier connexion
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['username'] ?? 'Utilisateur';

// Connexion DB
global $pdo;
if (!$pdo) {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
}

// === CRÉER DOSSIERS UPLOAD (UNE FOIS) ===
$dirs = ['uploads/products', 'uploads/blogs'];
foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// === SUPPRESSION PRODUIT ===
if (isset($_GET['delete_product'])) {
    $product_id = intval($_GET['delete_product']);
    // Vérifier que c'est bien son produit
    $stmt = $pdo->prepare("SELECT photo FROM products WHERE product_id = ? AND user_id = ?");
    $stmt->execute([$product_id, $user_id]);
    $product = $stmt->fetch();

    if ($product) {
        // Suppression douce (soft delete)
        $pdo->prepare("UPDATE products SET deleted = 1 WHERE product_id = ?")->execute([$product_id]);
        // Supprimer image
        if ($product['photo'] && file_exists($product['photo'])) {
            unlink($product['photo']);
        }
        $success = "Produit supprimé !";
    }
}

// === SUPPRESSION BLOG ===
if (isset($_GET['delete_blog'])) {
    $blog_id = intval($_GET['delete_blog']);
    $stmt = $pdo->prepare("SELECT image FROM blog WHERE blog_id = ? AND author_id = ?");
    $stmt->execute([$blog_id, $user_id]);
    $blog = $stmt->fetch();

    if ($blog) {
        $pdo->prepare("DELETE FROM blog WHERE blog_id = ?")->execute([$blog_id]);
        if ($blog['image'] && file_exists($blog['image'])) {
            unlink($blog['image']);
        }
        $blog_success = "Article supprimé !";
    }
}

// === AJOUT PRODUIT ===
if (isset($_POST['add_product'])) {
    $name = trim($_POST['name']);
    $price = floatval($_POST['price']);
    $category_id = intval($_POST['category_id']);
    $description = trim($_POST['description']);
    $photo = '';

    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array(strtolower($ext), $allowed)) {
            $photo = 'uploads/products/' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['photo']['tmp_name'], $photo);
        }
    }

    $stmt = $pdo->prepare("INSERT INTO products (name, price, category_id, description, photo, user_id, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$name, $price, $category_id, $description, $photo, $user_id]);
    $success = "Produit ajouté !";
}

// === AJOUT BLOG ===
if (isset($_POST['add_blog'])) {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $image = '';

    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array(strtolower($ext), $allowed)) {
            $image = 'uploads/blogs/' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], $image);
        }
    }

    $stmt = $pdo->prepare("INSERT INTO blog (title, content, author_id, image, published, created_at) VALUES (?, ?, ?, ?, 1, NOW())");
    $stmt->execute([$title, $content, $user_id, $image]);
    $blog_success = "Article publié !";
}

// === RÉCUPÉRER DONNÉES ===
$categories = $pdo->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);

$user_products = $pdo->prepare("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.category_id WHERE p.user_id = ? AND p.deleted = 0 ORDER BY p.created_at DESC");
$user_products->execute([$user_id]);
$products = $user_products->fetchAll(PDO::FETCH_ASSOC);

$user_blogs = $pdo->prepare("SELECT * FROM blog WHERE author_id = ? ORDER BY created_at DESC");
$user_blogs->execute([$user_id]);
$blogs = $user_blogs->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord - <?= htmlspecialchars($user_name) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <style>
        :root {
            --primary: #1e3a8a;
            --success: #10b981;
            --danger: #ef4444;
            --light: #f8fafc;
            --dark: #1e293b;
        }
        body { font-family: 'Nunito Sans', sans-serif; background: #f1f5f9; }
        .sidebar { width: 260px; background: var(--primary); color: white; position: fixed; height: 100%; padding: 20px; }
        .sidebar h4 { color: #fff; margin-bottom: 30px; }
        .sidebar a { color: #e2e8f0; display: block; padding: 12px 15px; border-radius: 8px; margin-bottom: 8px; text-decoration: none; }
        .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.2); }
        .main-content { margin-left: 260px; padding: 30px; }
        .card { background: white; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); padding: 20px; margin-bottom: 20px; }
        .card h5 { color: var(--dark); margin-bottom: 15px; font-weight: 600; }
        .btn-primary { background: var(--primary); border: none; padding: 10px 20px; border-radius: 8px; }
        .btn-success { background: var(--success); border: none; }
        .btn-danger { background: var(--danger); border: none; padding: 6px 12px; font-size: 0.9rem; }
        .form-control, .form-select { border-radius: 8px; }
        .product-img, .blog-img { width: 60px; height: 60px; object-fit: cover; border-radius: 8px; }
        .alert { border-radius: 8px; padding: 12px; margin-bottom: 20px; }
        .delete-btn { color: var(--danger); cursor: pointer; }
        .delete-btn:hover { text-decoration: underline; }
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); transition: 0.3s; z-index: 1000; }
            .sidebar.show { transform: translateX(0); }
            .main-content { margin-left: 0; }
            .mobile-menu-btn { display: block; }
        }
        .mobile-menu-btn { display: none; position: fixed; top: 20px; left: 20px; z-index: 1001; background: var(--primary); color: white; border: none; padding: 10px; border-radius: 8px; }
    </style>
</head>
<body>

    <button class="mobile-menu-btn" onclick="document.getElementById('sidebar').classList.toggle('show')">
        Menu
    </button>

    <div id="sidebar" class="sidebar">
        <h4><i class="fa fa-user"></i> <?= htmlspecialchars($user_name) ?></h4>
        <a href="user_dashboard.php" class="active"><i class="fa fa-dashboard"></i> Tableau de bord</a>
        <a href="shop.php"><i class="fa fa-shopping-bag"></i> Boutique</a>
        <a href="cart.php"><i class="fa fa-cart-plus"></i> Panier</a>
        <a href="logout.php"><i class="fa fa-sign-out"></i> Déconnexion</a>
    </div>

    <div class="main-content">
        <div class="container-fluid">
            <h2>Tableau de Bord Client</h2>
            <p>Bienvenue, <strong><?= htmlspecialchars($user_name) ?></strong> !</p>

            <?php if (isset($success)): ?>
                <div class="alert alert-success"><i class="fa fa-check"></i> <?= $success ?></div>
            <?php endif; ?>
            <?php if (isset($blog_success)): ?>
                <div class="alert alert-success"><i class="fa fa-check"></i> <?= $blog_success ?></div>
            <?php endif; ?>

            <!-- Ajouter Produit -->
            <div class="card">
                <h5><i class="fa fa-plus"></i> Ajouter un Produit</h5>
                <form method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Nom</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Prix (CFA)</label>
                            <input type="number" name="price" class="form-control" step="0.01" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Catégorie</label>
                            <select name="category_id" class="form-select" required>
                                <option value="">Choisir...</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Photo</label>
                            <input type="file" name="photo" class="form-control" accept="image/*">
                        </div>
                        <div class="col-12 mb-3">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="col-12">
                            <button type="submit" name="add_product" class="btn btn-primary">
                                <i class="fa fa-save"></i> Ajouter
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Ajouter Blog -->
            <div class="card">
                <h5><i class="fa fa-plus"></i> Ajouter un Article</h5>
                <form method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Titre</label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Image</label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                        </div>
                        <div class="col-12 mb-3">
                            <label>Contenu</label>
                            <textarea name="content" class="form-control" rows="5" required></textarea>
                        </div>
                        <div class="col-12">
                            <button type="submit" name="add_blog" class="btn btn-success">
                                <i class="fa fa-paper-plane"></i> Publier
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Mes Produits -->
            <div class="card">
                <h5><i class="fa fa-box"></i> Mes Produits (<?= count($products) ?>)</h5>
                <?php if (empty($products)): ?>
                    <p class="text-muted">Aucun produit.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Photo</th>
                                    <th>Nom</th>
                                    <th>Prix</th>
                                    <th>Catégorie</th>
                                    <th>Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $p): ?>
                                    <tr>
                                        <td><img src="<?= $p['photo'] ?: 'img/product/placeholder.jpg' ?>" class="product-img"></td>
                                        <td><?= htmlspecialchars($p['name']) ?></td>
                                        <td><?= number_format($p['price'], 0, ',', ' ') ?> CFA</td>
                                        <td><?= htmlspecialchars($p['cat_name'] ?? 'N/A') ?></td>
                                        <td><?= date('d/m/Y', strtotime($p['created_at'])) ?></td>
                                        <td>
                                            <a href="?delete_product=<?= $p['product_id'] ?>" 
                                               class="btn btn-danger btn-sm" 
                                               onclick="return confirm('Supprimer ce produit ? Cette action est irréversible.')">
                                                <i class="fa fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Mes Blogs -->
            <div class="card">
                <h5><i class="fa fa-newspaper"></i> Mes Articles (<?= count($blogs) ?>)</h5>
                <?php if (empty($blogs)): ?>
                    <p class="text-muted">Aucun article.</p>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($blogs as $b): ?>
                            <div class="col-md-6 mb-3">
                                <div class="card h-100">
                                    <?php if ($b['image']): ?>
                                        <img src="<?= $b['image'] ?>" class="card-img-top" style="height: 180px; object-fit: cover;">
                                    <?php endif; ?>
                                    <div class="card-body">
                                        <h6 class="card-title"><?= htmlspecialchars($b['title']) ?></h6>
                                        <p class="text-muted small"><i class="fa fa-calendar"></i> <?= date('d/m/Y', strtotime($b['created_at'])) ?></p>
                                        <div class="d-flex justify-content-between">
                                            <a href="blog-details.php?id=<?= $b['blog_id'] ?>" class="btn btn-sm btn-outline-primary">Voir</a>
                                            <a href="?delete_blog=<?= $b['blog_id'] ?>" 
                                               class="btn btn-sm btn-danger" 
                                               onclick="return confirm('Supprimer cet article ?')">
                                                <i class="fa fa-trash"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="js/jquery-3.3.1.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script>
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar');
            const btn = document.querySelector('.mobile-menu-btn');
            if (window.innerWidth <= 992 && sidebar.classList.contains('show')) {
                if (!sidebar.contains(e.target) && !btn.contains(e.target)) {
                    sidebar.classList.remove('show');
                }
            }
        });
    </script>
</body>
</html>
<?php ob_end_flush(); ?>