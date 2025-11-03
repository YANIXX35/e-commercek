<?php
session_start();
require_once 'config.php';

global $pdo;
if (!$pdo) {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
}

// Récupérer le slug
$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    header("Location: blog.php");
    exit();
}

// Récupérer l'article
$stmt = $pdo->prepare("SELECT bp.*, u.username as author_name FROM blog_posts bp LEFT JOIN users u ON bp.author_id = u.user_id WHERE bp.slug = ? AND bp.status = 'published'");
$stmt->execute([$slug]);
$post = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$post) {
    header("Location: blog.php");
    exit();
}

// Incrémenter les vues
$stmt = $pdo->prepare("UPDATE blog_posts SET views = views + 1 WHERE post_id = ?");
$stmt->execute([$post['post_id']]);

// Cart count
$cart_count = 0;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $cart_count = $stmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="description" content="<?php echo htmlspecialchars($post['meta_description']); ?>">
    <meta name="keywords" content="blog, mode, fashion, YANIXX STORE">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($post['title']); ?> - YANIXX STORE Blog</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <link rel="stylesheet" href="css/elegant-icons.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Header sera ajouté ici plus tard -->

    <!-- Breadcrumb Section Begin -->
    <section class="breadcrumb-blog set-bg" style="background-image: url('<?php echo $post['featured_image'] ? htmlspecialchars($post['featured_image']) : 'img/breadcrumb-bg.jpg'; ?>'); background-size: cover; background-position: center; padding: 100px 0;">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <h2 style="color: white; text-shadow: 2px 2px 4px rgba(0,0,0,0.5);"><?php echo htmlspecialchars($post['title']); ?></h2>
                </div>
            </div>
        </div>
    </section>
    <!-- Breadcrumb Section End -->

    <!-- Blog Details Section Begin -->
    <section class="blog-details spad">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 col-md-8">
                    <div class="blog__details__content" style="background: white; padding: 40px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                        <div class="blog__details__item">
                            <?php if ($post['featured_image']): ?>
                                <img src="<?php echo htmlspecialchars($post['featured_image']); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>" style="width: 100%; border-radius: 10px; margin-bottom: 30px;">
                            <?php endif; ?>
                            
                            <div class="blog__details__item__title">
                                <span class="tip" style="background: #e7ab3c; color: white; padding: 5px 15px; border-radius: 20px; font-size: 12px; font-weight: 600;">
                                    <?php echo date('d F Y', strtotime($post['created_at'])); ?>
                                </span>
                                <h2 style="margin: 20px 0; font-weight: 700;"><?php echo htmlspecialchars($post['title']); ?></h2>
                                <ul style="list-style: none; padding: 0; display: flex; gap: 20px; color: #999; font-size: 14px;">
                                    <li><i class="fa fa-user"></i> Par <?php echo htmlspecialchars($post['author_name']); ?></li>
                                    <li><i class="fa fa-eye"></i> <?php echo $post['views']; ?> vues</li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="blog__details__desc" style="margin-top: 30px; line-height: 1.8; color: #666;">
                            <?php echo $post['content']; ?>
                        </div>
                        
                        <div class="blog__details__btns" style="margin-top: 40px; padding-top: 30px; border-top: 1px solid #e5e7eb;">
                            <div class="row">
                                <div class="col-lg-12">
                                    <a href="blog.php" class="btn btn-primary">
                                        <i class="fa fa-arrow-left"></i> Retour au blog
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-4">
                    <div class="blog__sidebar" style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                        <div class="blog__sidebar__item">
                            <h4>À propos de l'auteur</h4>
                            <div style="padding: 20px; background: #f8f9fa; border-radius: 8px; margin-top: 15px;">
                                <p style="margin: 0; color: #666;">
                                    <i class="fa fa-user-circle" style="font-size: 40px; color: #e7ab3c;"></i><br>
                                    <strong style="font-size: 18px; color: #333;"><?php echo htmlspecialchars($post['author_name']); ?></strong>
                                </p>
                            </div>
                        </div>
                        
                        <div class="blog__sidebar__item" style="margin-top: 30px;">
                            <h4>Partager cet article</h4>
                            <div style="margin-top: 15px;">
                                <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" target="_blank" style="display: inline-block; width: 40px; height: 40px; background: #3b5998; color: white; text-align: center; line-height: 40px; border-radius: 50%; margin-right: 10px;">
                                    <i class="fa fa-facebook"></i>
                                </a>
                                <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>&text=<?php echo urlencode($post['title']); ?>" target="_blank" style="display: inline-block; width: 40px; height: 40px; background: #1da1f2; color: white; text-align: center; line-height: 40px; border-radius: 50%; margin-right: 10px;">
                                    <i class="fa fa-twitter"></i>
                                </a>
                                <a href="https://wa.me/?text=<?php echo urlencode($post['title'] . ' - ' . 'http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" target="_blank" style="display: inline-block; width: 40px; height: 40px; background: #25d366; color: white; text-align: center; line-height: 40px; border-radius: 50%;">
                                    <i class="fa fa-whatsapp"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- Blog Details Section End -->

    <!-- Footer sera ajouté ici plus tard -->

    <script src="js/jquery-3.3.1.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script src="js/main.js"></script>
</body>
</html>
