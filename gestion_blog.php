<?php
session_start();
require_once 'config.php';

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

    // Ajouter un article
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_post'])) {
        $title = trim($_POST['title']);
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $_POST['slug'])));
        $content = $_POST['content'];
        $meta_description = trim($_POST['meta_description']);
        $status = $_POST['status'];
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
        
        header("Location: gestion_blog.php?message=Article ajouté avec succès");
        exit;
    }

    // Modifier un article
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_post'])) {
        $post_id = intval($_POST['post_id']);
        $title = trim($_POST['title']);
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $_POST['slug'])));
        $content = $_POST['content'];
        $meta_description = trim($_POST['meta_description']);
        $status = $_POST['status'];

        $image_update = '';
        if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] == 0) {
            $uploadDir = 'Uploads/blog/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $featured_image = $uploadDir . uniqid() . '_' . basename($_FILES['featured_image']['name']);
            move_uploaded_file($_FILES['featured_image']['tmp_name'], $featured_image);
            $image_update = ", featured_image = '$featured_image'";
        }

        $stmt = $pdo->prepare("UPDATE blog_posts SET title = ?, slug = ?, content = ?, meta_description = ?, status = ? $image_update WHERE post_id = ?");
        $stmt->execute([$title, $slug, $content, $meta_description, $status, $post_id]);
        
        header("Location: gestion_blog.php?message=Article modifié avec succès");
        exit;
    }

    // Supprimer un article
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_post'])) {
        $post_id = intval($_POST['post_id']);
        $stmt = $pdo->prepare("DELETE FROM blog_posts WHERE post_id = ?");
        $stmt->execute([$post_id]);
        
        header("Location: gestion_blog.php?message=Article supprimé");
        exit;
    }

    // Récupérer tous les articles
    $stmt = $pdo->query("SELECT bp.*, u.username as author_name FROM blog_posts bp LEFT JOIN users u ON bp.author_id = u.user_id ORDER BY bp.created_at DESC");
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Erreur : " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion du Blog - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <style>
        body {
            font-family: 'Nunito Sans', sans-serif;
            background-color: #f8f9fa;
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
        .post-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .status-badge {
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-published { background: #d1fae5; color: #065f46; }
        .status-draft { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h4 class="text-center">🛡️ ADMIN PANEL</h4>
        <a href="admin_dashboard.php"><i class="fa fa-dashboard"></i> Tableau de Bord</a>
        <a href="gestion_commandes.php"><i class="fa fa-shopping-cart"></i> Gestion Commandes</a>
        <a href="gestion_produits_simple.php"><i class="fa fa-cube"></i> Gestion Produits</a>
        <a href="gestion_blog.php"><i class="fa fa-pencil"></i> Gestion Blog</a>
        <a href="user_management.php"><i class="fa fa-users"></i> Gestion Utilisateurs</a>
        <a href="shop.php"><i class="fa fa-shopping-bag"></i> Voir la Boutique</a>
        <a href="logout.php"><i class="fa fa-sign-out"></i> Déconnexion</a>
    </div>

    <div class="content">
        <h1>📝 Gestion du Blog</h1>
        
        <?php if (isset($_GET['message'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_GET['message']); ?></div>
        <?php endif; ?>

        <!-- Formulaire d'ajout d'article -->
        <div class="post-card">
            <h3>✍️ Ajouter un nouvel article</h3>
            <form method="post" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-8 mb-3">
                        <label class="form-label"><strong>Titre de l'article *</strong></label>
                        <input type="text" name="title" class="form-control" placeholder="Ex: Les tendances mode 2025" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label"><strong>Statut *</strong></label>
                        <select name="status" class="form-select" required>
                            <option value="draft">Brouillon</option>
                            <option value="published">Publié</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label"><strong>Slug (URL) *</strong></label>
                    <input type="text" name="slug" class="form-control" placeholder="Ex: tendances-mode-2025" required>
                    <small class="text-muted">URL simplifiée sans espaces ni caractères spéciaux</small>
                </div>

                <div class="mb-3">
                    <label class="form-label"><strong>Contenu de l'article *</strong></label>
                    <textarea name="content" class="form-control" rows="8" placeholder="Écrivez votre article ici (HTML accepté)" required></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label"><strong>Meta Description (SEO)</strong></label>
                    <textarea name="meta_description" class="form-control" rows="2" maxlength="320" placeholder="Description pour les moteurs de recherche (160-320 caractères)"></textarea>
                    <small class="text-muted">Optimise le référencement Google</small>
                </div>

                <div class="mb-3">
                    <label class="form-label"><strong>Image à la une</strong></label>
                    <input type="file" name="featured_image" class="form-control" accept="image/*">
                </div>

                <button type="submit" name="add_post" class="btn btn-primary">
                    <i class="fa fa-plus"></i> Publier l'article
                </button>
            </form>
        </div>

        <!-- Liste des articles -->
        <h3 style="margin-top: 40px;">📚 Tous les articles</h3>
        
        <?php if (empty($posts)): ?>
            <div class="alert alert-info">Aucun article pour le moment.</div>
        <?php else: ?>
            <?php foreach ($posts as $post): ?>
                <div class="post-card">
                    <div class="row">
                        <div class="col-md-2">
                            <?php if ($post['featured_image']): ?>
                                <img src="<?php echo htmlspecialchars($post['featured_image']); ?>" style="width: 100%; border-radius: 8px;">
                            <?php else: ?>
                                <div style="width: 100%; height: 100px; background: #e5e7eb; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                    <i class="fa fa-image" style="font-size: 30px; color: #999;"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-10">
                            <div style="display: flex; justify-content: space-between; align-items: start;">
                                <div>
                                    <h4 style="margin: 0;"><?php echo htmlspecialchars($post['title']); ?></h4>
                                    <p style="color: #666; margin: 5px 0;">
                                        <i class="fa fa-user"></i> <?php echo htmlspecialchars($post['author_name']); ?> | 
                                        <i class="fa fa-calendar"></i> <?php echo date('d/m/Y', strtotime($post['created_at'])); ?> | 
                                        <i class="fa fa-eye"></i> <?php echo $post['views']; ?> vues
                                    </p>
                                    <p style="color: #666; margin: 10px 0;"><strong>Slug:</strong> /blog/<?php echo htmlspecialchars($post['slug']); ?></p>
                                </div>
                                <span class="status-badge status-<?php echo $post['status']; ?>">
                                    <?php echo $post['status'] == 'published' ? '✅ Publié' : '📝 Brouillon'; ?>
                                </span>
                            </div>
                            
                            <p style="margin: 10px 0;"><?php echo htmlspecialchars(substr($post['meta_description'], 0, 150)); ?>...</p>
                            
                            <div style="margin-top: 15px;">
                                <button class="btn btn-sm btn-primary" onclick="toggleEdit(<?php echo $post['post_id']; ?>)">
                                    <i class="fa fa-edit"></i> Modifier
                                </button>
                                <form method="post" style="display: inline;" onsubmit="return confirm('Supprimer cet article ?');">
                                    <input type="hidden" name="post_id" value="<?php echo $post['post_id']; ?>">
                                    <button type="submit" name="delete_post" class="btn btn-sm btn-danger">
                                        <i class="fa fa-trash"></i> Supprimer
                                    </button>
                                </form>
                                <a href="blog_post.php?slug=<?php echo $post['slug']; ?>" target="_blank" class="btn btn-sm btn-secondary">
                                    <i class="fa fa-eye"></i> Voir
                                </a>
                            </div>

                            <!-- Formulaire de modification (caché par défaut) -->
                            <div id="edit-<?php echo $post['post_id']; ?>" style="display: none; margin-top: 20px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                                <form method="post" enctype="multipart/form-data">
                                    <input type="hidden" name="post_id" value="<?php echo $post['post_id']; ?>">
                                    
                                    <div class="row">
                                        <div class="col-md-8 mb-3">
                                            <label class="form-label"><strong>Titre</strong></label>
                                            <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($post['title']); ?>" required>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label"><strong>Statut</strong></label>
                                            <select name="status" class="form-select">
                                                <option value="draft" <?php echo $post['status'] == 'draft' ? 'selected' : ''; ?>>Brouillon</option>
                                                <option value="published" <?php echo $post['status'] == 'published' ? 'selected' : ''; ?>>Publié</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label"><strong>Slug</strong></label>
                                        <input type="text" name="slug" class="form-control" value="<?php echo htmlspecialchars($post['slug']); ?>" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label"><strong>Contenu</strong></label>
                                        <textarea name="content" class="form-control" rows="6" required><?php echo htmlspecialchars($post['content']); ?></textarea>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label"><strong>Meta Description</strong></label>
                                        <textarea name="meta_description" class="form-control" rows="2" maxlength="320"><?php echo htmlspecialchars($post['meta_description']); ?></textarea>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label"><strong>Nouvelle image</strong></label>
                                        <input type="file" name="featured_image" class="form-control" accept="image/*">
                                    </div>

                                    <button type="submit" name="edit_post" class="btn btn-success">
                                        <i class="fa fa-save"></i> Enregistrer les modifications
                                    </button>
                                    <button type="button" class="btn btn-secondary" onclick="toggleEdit(<?php echo $post['post_id']; ?>)">
                                        Annuler
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script>
        function toggleEdit(postId) {
            var editForm = document.getElementById('edit-' + postId);
            if (editForm.style.display === 'none') {
                editForm.style.display = 'block';
            } else {
                editForm.style.display = 'none';
            }
        }
    </script>
</body>
</html>
