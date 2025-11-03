<?php
ob_start();
session_start();
require_once 'config.php';

// Vérifier si l'utilisateur est connecté et est admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

global $pdo;
try {
    if (!$pdo) {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    // Gestion de l'ajout d'un article
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_post'])) {
        $title = trim($_POST['title']);
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $_POST['slug'])));
        $content = trim($_POST['content']);
        $meta_description = trim($_POST['meta_description']);
        $status = 'published';
        $author_id = $_SESSION['user_id'];
        $featured_image = '';

        // Upload de l'image
        if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] == 0) {
            $uploadDir = 'Uploads/blog/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $featured_image = $uploadDir . uniqid() . '_' . basename($_FILES['featured_image']['name']);
            move_uploaded_file($_FILES['featured_image']['tmp_name'], $featured_image);
        }

        $stmt = $pdo->prepare("INSERT INTO blog_posts (title, slug, content, meta_description, featured_image, author_id, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $slug, $content, $meta_description, $featured_image, $author_id, $status]);
        header("Location: formulaire.php?message=Article ajouté avec succès");
        exit;
    }

} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>Ajouter un Article - Male-Fashion</title>
    <meta name="description" content="Formulaire pour ajouter un article au blog.">
    <meta name="keywords" content="blog, ajouter article, admin, e-commerce">

    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <link rel="stylesheet" href="css/elegant-icons.css">
    <link rel="stylesheet" href="css/style.css">

    <style>
        body {
            background-color: #f4f6f9;
            font-family: 'Nunito Sans', sans-serif;
        }
        .container {
            padding: 20px;
            max-width: 800px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .btn {
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Ajouter un Nouvel Article</h2>
        <?php if (isset($_GET['message'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_GET['message']); ?></div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label for="title">Titre de l'article *</label>
                <input type="text" id="title" name="title" class="form-control" placeholder="Ex: Les tendances mode 2025" required>
            </div>
            
            <div class="form-group">
                <label for="slug">Slug (URL) *</label>
                <input type="text" id="slug" name="slug" class="form-control" placeholder="Ex: tendances-mode-2025" required>
                <small class="text-muted">URL simplifiée sans espaces ni caractères spéciaux</small>
            </div>
            
            <div class="form-group">
                <label for="content">Contenu de l'article *</label>
                <textarea id="content" name="content" class="form-control" rows="8" placeholder="Écrivez votre article ici (HTML accepté)" required></textarea>
            </div>
            
            <div class="form-group">
                <label for="meta_description">Meta Description (SEO)</label>
                <textarea id="meta_description" name="meta_description" class="form-control" rows="2" maxlength="320" placeholder="Description pour les moteurs de recherche (160-320 caractères)"></textarea>
                <small class="text-muted">Optimise le référencement Google</small>
            </div>
            
            <div class="form-group">
                <label for="featured_image">Image à la une</label>
                <input type="file" id="featured_image" name="featured_image" class="form-control" accept="image/*">
            </div>
            
            <button type="submit" name="add_post" class="btn btn-primary">Ajouter l'article</button>
            <a href="blog.php" class="btn btn-secondary">Retour au Blog</a>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/jquery-3.3.1.min.js"></script>
</body>
</html>
<?php
ob_end_flush();
?>