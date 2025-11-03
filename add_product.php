<?php
if (!isset($_SESSION['user_id'])) exit();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $price = floatval($_POST['price']);
    $category_id = intval($_POST['category_id']);
    $description = trim($_POST['description']);
    $photo = '';

    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array(strtolower($ext), $allowed)) {
            $photo = '../uploads/products/' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['photo']['tmp_name'], $photo);
        }
    }

    $stmt = $pdo->prepare("INSERT INTO products (name, price, category_id, description, photo, user_id, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$name, $price, $category_id, $description, $photo, $_SESSION['user_id']]);
    echo "<div class='alert alert-success'>Produit ajouté ! <a href='add_product.php'>Ajouter un autre</a> | <a href='../user_dashboard.php'>Retour</a></div>";
}
?>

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
                    <?php
                    $cats = $pdo->query("SELECT * FROM categories")->fetchAll();
                    foreach ($cats as $c) echo "<option value='{$c['category_id']}'>" . htmlspecialchars($c['name']) . "</option>";
                    ?>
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
                <button type="submit" class="btn btn-primary">Ajouter le Produit</button>
                <a href="../user_dashboard.php" class="btn btn-secondary">Annuler</a>
            </div>
        </div>
    </form>
</div>