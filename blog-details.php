<?php
session_start();
require_once 'config.php';

global $pdo;
if (!$pdo) {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
}

// Récupérer le slug ou l'ID de l'article
$slug = $_GET['slug'] ?? '';
$article_id = $_GET['id'] ?? '';

if (empty($slug) && empty($article_id)) {
    header("Location: blog.php");
    exit();
}

// Récupérer l'article
if (!empty($slug)) {
    $stmt = $pdo->prepare("SELECT bp.*, u.username as author_name FROM blog_posts bp LEFT JOIN users u ON bp.author_id = u.user_id WHERE bp.slug = ? AND bp.status = 'published'");
    $stmt->execute([$slug]);
} else {
    $stmt = $pdo->prepare("SELECT bp.*, u.username as author_name FROM blog_posts bp LEFT JOIN users u ON bp.author_id = u.user_id WHERE bp.post_id = ? AND bp.status = 'published'");
    $stmt->execute([$article_id]);
}

$post = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$post) {
    header("Location: blog.php");
    exit();
}

// Incrémenter les vues
$stmt = $pdo->prepare("UPDATE blog_posts SET views = views + 1 WHERE post_id = ?");
$stmt->execute([$post['post_id']]);

// Récupérer les articles similaires (même auteur, exclure l'article actuel)
$stmt = $pdo->prepare("SELECT bp.*, u.username as author_name FROM blog_posts bp LEFT JOIN users u ON bp.author_id = u.user_id WHERE bp.author_id = ? AND bp.post_id != ? AND bp.status = 'published' ORDER BY bp.created_at DESC LIMIT 3");
$stmt->execute([$post['author_id'], $post['post_id']]);
$related_posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Cart count
$cart_count = 0;
$cart_total = 0.00;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $cart_count = $stmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="zxx">
<head>
    <meta charset="UTF-8">
    <meta name="description" content="<?php echo htmlspecialchars($post['meta_description'] ?? $post['title']); ?>">
    <meta name="keywords" content="blog, mode, fashion, YANIXX STORE, <?php echo htmlspecialchars($post['title']); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title><?php echo htmlspecialchars($post['title']); ?> - YANIXX STORE Blog</title>

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Css Styles -->
    <link rel="stylesheet" href="css/bootstrap.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/elegant-icons.css" type="text/css">
    <link rel="stylesheet" href="css/magnific-popup.css" type="text/css">
    <link rel="stylesheet" href="css/nice-select.css" type="text/css">
    <link rel="stylesheet" href="css/owl.carousel.min.css" type="text/css">
    <link rel="stylesheet" href="css/slicknav.min.css" type="text/css">
    <link rel="stylesheet" href="css/style.css" type="text/css">
</head>
<body>
    <!-- Page Preloder -->
    <div id="preloder">
        <div class="loader"></div>
    </div>

    <!-- Offcanvas Menu Begin -->
    <div class="offcanvas-menu-overlay"></div>
    <div class="offcanvas-menu-wrapper">
        <div class="offcanvas__option">
            <div class="offcanvas__links">
                <a href="login.php">Sign in</a>
                <a href="faq.php">FAQs</a>
            </div>
            <div class="offcanvas__top__hover">
                <span>Usd <i class="arrow_carrot-down"></i></span>
                <ul>
                    <li>USD</li>
                    <li>EUR</li>
                    <li>USD</li>
                </ul>
            </div>
        </div>
        <div class="offcanvas__nav__option">
            <a href="#" class="search-switch"><img src="img/icon/search.png" alt=""></a>
            <a href="wishlist.php"><img src="img/icon/heart.png" alt=""></a>
            <a href="cart.php"><img src="img/icon/cart.png" alt=""> <span><?php echo $cart_count; ?></span></a>
            <div class="price">$<?php echo number_format($cart_total, 2); ?></div>
        </div>
        <div id="mobile-menu-wrap"></div>
        <div class="offcanvas__text">
            <p>Free shipping, 30-day return or refund guarantee.</p>
        </div>
    </div>
    <!-- Offcanvas Menu End -->

    <!-- Header Section Begin -->
    <header class="header">
        <div class="header__top">
            <div class="container">
                <div class="row">
                    <div class="col-lg-6 col-md-7">
                        <div class="header__top__left">
                            <p>Free shipping, 30-day return or refund guarantee.</p>
                        </div>
                    </div>
                    <div class="col-lg-6 col-md-5">
                        <div class="header__top__right">
                            <div class="header__top__links">
                                <a href="login.php">Sign in</a>
                                <a href="faq.php">FAQs</a>
                            </div>
                            <div class="header__top__hover">
                                <span>Usd <i class="arrow_carrot-down"></i></span>
                                <ul>
                                    <li>USD</li>
                                    <li>EUR</li>
                                    <li>USD</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-3">
                    <div class="header__logo">
                        <a href="index.php"><img src="img/logo.png" alt=""></a>
                    </div>
                </div>
                <div class="col-lg-6 col-md-6">
                    <nav class="header__menu mobile-menu">
                        <ul>
                            <li><a href="index.php">Home</a></li>
                            <li><a href="shop.php">Shop</a></li>
                            <li class="active"><a href="#">Pages</a>
                                <ul class="dropdown">
                                    <li><a href="about.php">About Us</a></li>
                                    <li><a href="shop-details.php">Shop Details</a></li>
                                    <li><a href="cart.php">Shopping Cart</a></li>
                                    <li><a href="checkout.php">Check Out</a></li>
                                    <li><a href="blog-details.php">Blog Details</a></li>
                                </ul>
                            </li>
                            <li><a href="blog.php">Blog</a></li>
                            <li><a href="contact.php">Contacts</a></li>
                        </ul>
                    </nav>
                </div>
                <div class="col-lg-3 col-md-3">
                    <div class="header__nav__option">
                        <a href="#" class="search-switch"><img src="img/icon/search.png" alt=""></a>
                        <a href="wishlist.php"><img src="img/icon/heart.png" alt=""></a>
                        <a href="cart.php"><img src="img/icon/cart.png" alt=""> <span><?php echo $cart_count; ?></span></a>
                        <div class="price">$<?php echo number_format($cart_total, 2); ?></div>
                    </div>
                </div>
            </div>
            <div class="canvas__open"><i class="fa fa-bars"></i></div>
        </div>
    </header>
    <!-- Header Section End -->

    <!-- Breadcrumb Section Begin -->
    <section class="breadcrumb-blog set-bg" style="background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('img/blog/breadcrumb-bg.jpg'); background-size: cover; background-position: center; padding: 100px 0;">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="breadcrumb__links">
                        <a href="index.php">Accueil</a>
                        <a href="blog.php">Blog</a>
                        <span><?php echo htmlspecialchars($post['title']); ?></span>
                    </div>
                    <h2 style="color: white; text-shadow: 2px 2px 4px rgba(0,0,0,0.8); font-weight: 700;"><?php echo htmlspecialchars($post['title']); ?></h2>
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
                    <div class="blog__details__content">
                        <div class="blog__details__title">
                            <h2><?php echo htmlspecialchars($post['title']); ?></h2>
                            <div class="blog__details__author">
                                <span><i class="fa fa-user"></i> Par <?php echo htmlspecialchars($post['author_name'] ?? 'Admin'); ?></span>
                                <span><i class="fa fa-calendar"></i> <?php echo date('d F Y', strtotime($post['created_at'])); ?></span>
                                <span><i class="fa fa-eye"></i> <?php echo $post['views']; ?> vues</span>
                            </div>
                        </div>

                        <?php if ($post['featured_image']): ?>
                            <div class="blog__details__pic">
                                <img src="<?php echo htmlspecialchars($post['featured_image']); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>" style="width: 100%; border-radius: 8px; margin: 20px 0;">
                            </div>
                        <?php endif; ?>

                        <div class="blog__details__desc">
                            <?php echo $post['content']; ?>
                        </div>

                        <?php if ($post['meta_description']): ?>
                            <div class="blog__details__tags" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;">
                                <span style="background: #e7ab3c; color: white; padding: 5px 15px; border-radius: 20px; font-size: 12px; font-weight: 600;"><?php echo htmlspecialchars($post['meta_description']); ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="blog__details__btns" style="margin-top: 40px; padding-top: 30px; border-top: 1px solid #e5e7eb;">
                            <div class="row">
                                <div class="col-lg-6">
                                    <a href="blog.php" class="btn btn-primary" style="background: #e7ab3c; border: none; padding: 12px 30px; border-radius: 25px;">
                                        <i class="fa fa-arrow-left"></i> Retour au blog
                                    </a>
                                </div>
                                <div class="col-lg-6 text-right">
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

                <div class="col-lg-4 col-md-4">
                    <div class="related-posts" style="background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); margin-bottom: 30px;">
                        <h4>Articles similaires</h4>
                        <?php if (!empty($related_posts)): ?>
                            <?php foreach ($related_posts as $related_post): ?>
                                <div class="related-post-item" style="padding: 15px 0; border-bottom: 1px solid #eee;">
                                    <h5><a href="blog-details.php?slug=<?php echo htmlspecialchars($related_post['slug']); ?>" style="color: #333; text-decoration: none;"><?php echo htmlspecialchars($related_post['title']); ?></a></h5>
                                    <div style="color: #999; font-size: 12px;">
                                        Par <?php echo htmlspecialchars($related_post['author_name'] ?? 'Admin'); ?> •
                                        <?php echo date('d/m/Y', strtotime($related_post['created_at'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: #999; font-style: italic;">Aucun article similaire trouvé.</p>
                        <?php endif; ?>

                        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee;">
                            <h4>À propos de l'auteur</h4>
                            <div style="padding: 15px; background: #f8f9fa; border-radius: 8px;">
                                <p style="margin: 0; color: #666;">
                                    <i class="fa fa-user-circle" style="font-size: 30px; color: #e7ab3c; margin-right: 10px;"></i>
                                    <strong><?php echo htmlspecialchars($post['author_name'] ?? 'Admin'); ?></strong><br>
                                    <small>Auteur d'articles sur YANIXX STORE</small>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- Blog Details Section End -->

    <!-- Footer Section Begin -->
    <footer class="footer" style="background: #333; color: white; padding: 50px 0 30px;">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="footer__about">
                        <div class="footer__logo">
                            <a href="index.php"><img src="img/logo.png" alt="YANIXX STORE" style="max-height: 50px;"></a>
                        </div>
                        <p>Votre boutique de mode en ligne. Découvrez les dernières tendances et accessoires de qualité.</p>
                        <a href="about.php"><img src="img/icon/payment.png" alt=""></a>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="footer__widget">
                        <h6>Liens rapides</h6>
                        <ul>
                            <li><a href="about.php">À propos</a></li>
                            <li><a href="blog.php">Blog</a></li>
                            <li><a href="contact.php">Contact</a></li>
                            <li><a href="faq.php">FAQ</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="footer__widget">
                        <h6>Service client</h6>
                        <ul>
                            <li><a href="cart.php">Mon panier</a></li>
                            <li><a href="checkout.php">Commande</a></li>
                            <li><a href="contact.php">Support</a></li>
                            <li><a href="faq.php">Aide</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="footer__widget">
                        <h6>Newsletter</h6>
                        <p>Abonnez-vous pour recevoir nos dernières actualités et offres spéciales.</p>
                        <form action="#" method="post">
                            <div class="input-group">
                                <input type="email" placeholder="Votre email" required>
                                <button type="submit" class="btn" style="background: #e7ab3c; color: white; border: none; padding: 0 15px;">S'abonner</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-12">
                    <div class="footer__copyright__text">
                        <p>Copyright &copy; 2024 YANIXX STORE. Tous droits réservés.</p>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    <!-- Footer Section End -->

    <script src="js/jquery-3.3.1.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script src="js/main.js"></script>
</body>
</html>