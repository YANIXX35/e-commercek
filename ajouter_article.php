<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit;
}

require_once 'config.php';

$userId = $_SESSION['user_id'];
$product = null;
$action = 'add';
$error = null;
$success = null;

if (isset($_GET['id'])) {
    $productId = intval($_GET['id']);
    $stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ? AND user_id = ?");
    $stmt->execute([$productId, $userId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($product) {
        $action = 'modify';
    } else {
        header("Location: dashboard.php?section=gestion-produits&message=Produit non trouvé");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $category_id = intval($_POST['category_id']);
    $photo = $product['photo'] ?? '';

    // Validate inputs
    if (empty($name) || $price <= 0 || $stock < 0 || $category_id <= 0) {
        $error = "Tous les champs sont requis et doivent être valides.";
    } else {
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
            $uploadDir = 'Uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $photo = $uploadDir . uniqid() . '_' . basename($_FILES['photo']['name']);
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $photo)) {
                $error = "Erreur lors du téléchargement de la photo.";
            }
        }

        if (!$error) {
            try {
                if ($action == 'add') {
                    $stmt = $pdo->prepare("INSERT INTO products (name, description, price, stock, category_id, user_id, photo) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $description, $price, $stock, $category_id, $userId, $photo]);
                    $success = "Produit ajouté avec succès.";
                } else {
                    $stmt = $pdo->prepare("UPDATE products SET name = ?, description = ?, price = ?, stock = ?, category_id = ?, photo = ? WHERE product_id = ? AND user_id = ?");
                    $stmt->execute([$name, $description, $price, $stock, $category_id, $photo, $productId, $userId]);
                    $success = "Produit modifié avec succès.";
                }
                header("Location: dashboard.php?section=gestion-produits&message=" . urlencode($success));
                exit;
            } catch (PDOException $e) {
                $error = "Erreur lors de l'opération : " . $e->getMessage();
            }
        }
    }
}

// Fetch categories for select
$stmt = $pdo->prepare("SELECT * FROM categories");
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $action == 'add' ? 'Ajouter' : 'Modifier'; ?> un Article - Male-Fashion</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <link rel="stylesheet" href="css/elegant-icons.css">
    <link rel="stylesheet" href="css/magnific-popup.css">
    <link rel="stylesheet" href="css/nice-select.css">
    <link rel="stylesheet" href="css/owl.carousel.min.css">
    <link rel="stylesheet" href="css/slicknav.min.css">
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/classic/ckeditor.js"></script>
    <style>
        .form-section { min-height: 100vh; display: flex; align-items: center; justify-content: center; background-color: #f5f5f5; padding: 20px; }
        .form-box { background: #fff; padding: 40px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); width: 100%; max-width: 600px; }
        .form-box h2 { margin-bottom: 20px; color: #333; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: #333; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        .form-group textarea { min-height: 150px; }
        .form-box button { width: 100%; padding: 10px; background-color: #e7ab3c; border: none; border-radius: 5px; color: #fff; font-size: 16px; cursor: pointer; }
        .form-box button:hover { background-color: #d99a2e; }
        .error { color: red; font-size: 14px; margin-bottom: 10px; }
        .success { color: green; font-size: 14px; margin-bottom: 10px; }
        .back-link { display: inline-block; margin-top: 20px; color: #e7ab3c; }
    </style>
</head>
<body>
    <div class="form-section">
        <div class="form-box">
            <h2><?php echo $action == 'add' ? 'Ajouter' : 'Modifier'; ?> un Produit</h2>
            <?php if ($error): ?>
                <p class="error"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>
            <?php if ($success): ?>
                <p class="success"><?php echo htmlspecialchars($success); ?></p>
            <?php endif; ?>
            <form method="post" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="name">Nom du Produit</label>
                    <input type="text" name="name" id="name" value="<?php echo htmlspecialchars($product['name'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea name="description" id="description" required><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label for="price">Prix (€)</label>
                    <input type="number" step="0.01" name="price" id="price" value="<?php echo $product['price'] ?? ''; ?>" required>
                </div>
                <div class="form-group">
                    <label for="stock">Stock</label>
                    <input type="number" name="stock" id="stock" value="<?php echo $product['stock'] ?? ''; ?>" required>
                </div>
                <div class="form-group">
                    <label for="category_id">Catégorie</label>
                    <select name="category_id" id="category_id" required>
                        <option value="">Sélectionnez une catégorie</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['category_id']; ?>" <?php echo ($product['category_id'] ?? '') == $category['category_id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($category['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="photo">Photo du Produit</label>
                    <input type="file" name="photo" id="photo" accept="image/*">
                    <?php if (isset($product['photo']) && $product['photo']): ?>
                        <img src="<?php echo htmlspecialchars($product['photo']); ?>" alt="Photo actuelle" width="100" style="margin-top: 10px;">
                    <?php endif; ?>
                </div>
                <button type="submit"><?php echo $action == 'add' ? 'Ajouter' : 'Modifier'; ?></button>
                <a href="dashboard.php?section=gestion-produits" class="back-link">Retour à la gestion des produits</a>
            </form>
        </div>
    </div>

    <script>
        ClassicEditor
            .create(document.querySelector('#description'), {
                toolbar: ['heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', 'blockQuote']
            })
            .catch(error => {
                console.error(error);
            });
    </script>
</body>
</html>