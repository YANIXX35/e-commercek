<?php
session_start();
require_once 'config.php';

global $pdo;
if (!$pdo) {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
}

// Simulated cart count and total (to be replaced with actual cart logic)
$cart_count = 0;
$cart_total = 0.00;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $cart_count = $stmt->fetchColumn();
}

// Récupérer les 6 derniers produits actifs
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.category_id WHERE p.deleted = 0 ORDER BY p.created_at DESC LIMIT 6");
$stmt->execute();
$featured_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les statistiques
$stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE deleted = 0");
$stmt->execute();
$total_products = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM users");
$stmt->execute();
$total_users = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE status = 'completed'");
$stmt->execute();
$total_orders = $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="description" content="YANIXX STORE - Mode Africaine Authentique">
    <meta name="keywords" content="Mode Africaine, Vêtements Traditionnels, Accessoires, YANIXX STORE">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>YANIXX STORE | Mode Africaine Authentique</title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="css/bootstrap.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/elegant-icons.css" type="text/css">
    <link rel="stylesheet" href="css/magnific-popup.css" type="text/css">
    <link rel="stylesheet" href="css/nice-select.css" type="text/css">
    <link rel="stylesheet" href="css/owl.carousel.min.css" type="text/css">
    <link rel="stylesheet" href="css/slicknav.min.css" type="text/css">
    <link rel="stylesheet" href="css/style.css" type="text/css">

    <!-- Styles personnalisés africains -->
    <link rel="stylesheet" href="css/african-style.css">
</head>
<body>
    <!-- Preloader -->
    <div id="preloder">
        <div class="loader"></div>
    </div>

    <!-- Offcanvas Menu -->
    <div class="offcanvas-menu-overlay"></div>
    <div class="offcanvas-menu-wrapper">
        <div class="offcanvas__option">
            <div class="offcanvas__links">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="dashboard.php"><i class="fa fa-dashboard"></i> Tableau de Bord</a>
                    <a href="logout.php"><i class="fa fa-sign-out"></i> Déconnexion</a>
                <?php else: ?>
                    <a href="login.php"><i class="fa fa-sign-in"></i> Se connecter</a>
                    <a href="register.php"><i class="fa fa-user-plus"></i> S'inscrire</a>
                <?php endif; ?>
            </div>
            <div class="offcanvas__top__hover">
                <span>CFA <i class="arrow_carrot-down"></i></span>
                <ul><li>CFA</li><li>EUR</li><li>USD</li></ul>
            </div>
        </div>
        <div class="offcanvas__nav__option">
            <a href="#" class="search-switch"><img src="img/icon/search.png" alt="Rechercher"></a>
            <a href="wishlist.php"><img src="img/icon/heart.png" alt="Favoris"></a>
            <a href="cart.php"><img src="img/icon/cart.png" alt="Panier"><span><?php echo $cart_count; ?></span></a>
            <div class="price"><?php echo number_format($cart_total, 0, ',', ' '); ?> CFA</div>
        </div>
        <div id="mobile-menu-wrap"></div>
        <div class="offcanvas__text">
            <i class="fa fa-truck"></i> Livraison gratuite partout en Côte d'Ivoire
        </div>
    </div>

    <!-- Header -->
    <header class="header">
        <div class="header__top african-header">
            <div class="container-fluid">
                <div class="row align-items-center">
                    <div class="col-lg-6 col-md-7">
                        <div class="header__top__left">
                            <i class="fa fa-map-marker"></i>
                            <span>Livraison gratuite partout en Côte d'Ivoire | Retour sous 30 jours</span>
                        </div>
                    </div>
                    <div class="col-lg-6 col-md-5">
                        <div class="header__top__right">
                            <div class="header__top__links">
                                <?php if (isset($_SESSION['user_id'])): ?>
                                    <a href="dashboard.php"><i class="fa fa-user"></i> Mon Compte</a>
                                    <a href="logout.php"><i class="fa fa-sign-out"></i> Déconnexion</a>
                                <?php else: ?>
                                    <a href="login.php"><i class="fa fa-sign-in"></i> Se connecter</a>
                                    <a href="register.php"><i class="fa fa-user-plus"></i> S'inscrire</a>
                                <?php endif; ?>
                            </div>
                            <div class="header__top__hover">
                                <span>CFA <i class="arrow_carrot-down"></i></span>
                                <ul><li>CFA</li><li>EUR</li><li>USD</li></ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-lg-3 col-md-3">
                    <div class="header__logo">
                        <a href="index.php">
                            <img src="img/logo-african.png" alt="YANIXX STORE" onerror="this.src='img/logo.png'">
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 col-md-6">
                    <nav class="header__menu mobile-menu">
                        <ul>
                            <li class="active"><a href="index.php"><i class="fa fa-home"></i> Accueil</a></li>
                            <li><a href="shop.php"><i class="fa fa-shopping-bag"></i> Boutique</a></li>
                            <li><a href="about.php"><i class="fa fa-info-circle"></i> À propos</a></li>
                            <li><a href="blog.php"><i class="fa fa-newspaper-o"></i> Blog</a></li>
                            <li><a href="contact.php"><i class="fa fa-phone"></i> Contact</a></li>
                        </ul>
                    </nav>
                </div>
                <div class="col-lg-3 col-md-3">
                    <div class="header__nav__option">
                        <a href="#" class="search-switch"><img src="img/icon/search.png" alt="Rechercher"></a>
                        <a href="wishlist.php"><img src="img/icon/heart.png" alt="Favoris"></a>
                        <a href="cart.php" class="cart-link">
                            <img src="img/icon/cart.png" alt="Panier">
                            <span class="cart-count"><?php echo $cart_count; ?></span>
                        </a>
                        <div class="price"><?php echo number_format($cart_total, 0, ',', ' '); ?> CFA</div>
                    </div>
                </div>
            </div>
            <div class="canvas__open"><i class="fa fa-bars"></i></div>
        </div>
    </header>

    <!-- Hero Section Africain -->
    <section class="hero-african">
        <div class="hero-slider owl-carousel">
            <div class="hero-slide african-hero-1">
                <div class="hero-overlay"></div>
                <div class="container">
                    <div class="row align-items-center min-vh-100">
                        <div class="col-xl-6 col-lg-7 col-md-8">
                            <div class="hero__text african-text">
                                <h6 class="hero-subtitle">
                                    <i class="fa fa-star"></i> Collection Printemps 2024
                                </h6>
                                <h1 class="hero-title">
                                    Mode Africaine <br>
                                    <span class="highlight">Authentique</span>
                                </h1>
                                <p class="hero-description">
                                    Découvrez notre collection exclusive de vêtements traditionnels africains,
                                    confectionnés avec passion par des artisans locaux. Qualité, élégance et authenticité.
                                </p>
                                <div class="hero-features">
                                    <div class="feature-item">
                                        <i class="fa fa-check-circle"></i>
                                        <span>Fabriqué localement</span>
                                    </div>
                                    <div class="feature-item">
                                        <i class="fa fa-check-circle"></i>
                                        <span>Matériaux naturels</span>
                                    </div>
                                    <div class="feature-item">
                                        <i class="fa fa-check-circle"></i>
                                        <span>Livraison gratuite</span>
                                    </div>
                                </div>
                                <div class="hero-buttons">
                                    <a href="shop.php" class="primary-btn african-btn">
                                        <i class="fa fa-shopping-bag"></i> Découvrir la Collection
                                    </a>
                                    <a href="#featured" class="secondary-btn african-outline-btn">
                                        <i class="fa fa-eye"></i> Voir les Produits
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="hero-slide african-hero-2">
                <div class="hero-overlay"></div>
                <div class="container">
                    <div class="row align-items-center min-vh-100">
                        <div class="col-xl-6 col-lg-7 col-md-8">
                            <div class="hero__text african-text">
                                <h6 class="hero-subtitle">
                                    <i class="fa fa-diamond"></i> Artisanal & Unique
                                </h6>
                                <h1 class="hero-title">
                                    L'Excellence <br>
                                    <span class="highlight">Africaine</span>
                                </h1>
                                <p class="hero-description">
                                    Chaque pièce raconte une histoire, chaque tissu porte l'âme de nos traditions.
                                    Choisissez l'authenticité, choisissez YANIXX STORE.
                                </p>
                                <div class="hero-stats">
                                    <div class="stat-item">
                                        <span class="stat-number"><?php echo $total_products; ?>+</span>
                                        <span class="stat-label">Produits</span>
                                    </div>
                                    <div class="stat-item">
                                        <span class="stat-number"><?php echo $total_users; ?>+</span>
                                        <span class="stat-label">Clients</span>
                                    </div>
                                    <div class="stat-item">
                                        <span class="stat-number"><?php echo $total_orders; ?>+</span>
                                        <span class="stat-label">Commandes</span>
                                    </div>
                                </div>
                                <div class="hero-buttons">
                                    <a href="shop.php" class="primary-btn african-btn">
                                        <i class="fa fa-shopping-cart"></i> Acheter Maintenant
                                    </a>
                                    <a href="contact.php" class="secondary-btn african-outline-btn">
                                        <i class="fa fa-phone"></i> Nous Contacter
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section class="stats-section african-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fa fa-shopping-bag"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $total_products; ?>+</h3>
                            <p>Produits Disponibles</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fa fa-users"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $total_users; ?>+</h3>
                            <p>Clients Satisfaits</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fa fa-star"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $total_orders; ?>+</h3>
                            <p>Commandes Réussies</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fa fa-truck"></i>
                        </div>
                        <div class="stat-info">
                            <h3>24-48h</h3>
                            <p>Livraison Express</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Products Section -->
    <section id="featured" class="featured-african spad">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 text-center">
                    <div class="section-title african-title">
                        <h6><i class="fa fa-star"></i> Nos Meilleures Ventes</h6>
                        <h2>Produits en Vedette</h2>
                        <p>Découvrez notre sélection exclusive de produits africains authentiques</p>
                    </div>
                </div>
            </div>

            <div class="row">
                <?php if (empty($featured_products)): ?>
                    <div class="col-lg-12 text-center">
                        <div class="empty-state">
                            <i class="fa fa-shopping-bag"></i>
                            <h3>Aucun produit disponible</h3>
                            <p>Nos produits arrivent bientôt !</p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($featured_products as $product): ?>
                        <div class="col-lg-4 col-md-6 col-sm-6 mb-4">
                            <div class="product-card african-product-card">
                                <div class="product-image">
                                    <img src="<?php echo $product['photo'] ? htmlspecialchars($product['photo']) : 'img/product/placeholder-african.jpg'; ?>"
                                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                                         onerror="this.src='img/product/placeholder-african.jpg'">
                                    <div class="product-overlay">
                                        <div class="overlay-buttons">
                                            <a href="shop-details.php?id=<?php echo $product['product_id']; ?>" class="overlay-btn">
                                                <i class="fa fa-eye"></i>
                                            </a>
                                            <form method="post" action="cart.php" class="overlay-form">
                                                <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                                <input type="hidden" name="quantity" value="1">
                                                <button type="submit" name="add_to_cart" class="overlay-btn">
                                                    <i class="fa fa-shopping-cart"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <div class="product-info">
                                    <h4 class="product-title">
                                        <a href="shop-details.php?id=<?php echo $product['product_id']; ?>">
                                            <?php echo htmlspecialchars($product['name']); ?>
                                        </a>
                                    </h4>

                                    <?php
                                    $stmt_user = $pdo->prepare("SELECT username FROM users WHERE user_id = ?");
                                    $stmt_user->execute([$product['user_id']]);
                                    $user = $stmt_user->fetch(PDO::FETCH_ASSOC);
                                    ?>

                                    <p class="product-vendor">
                                        <i class="fa fa-user"></i> <?php echo htmlspecialchars($user['username'] ?? 'YANIXX STORE'); ?>
                                    </p>

                                    <div class="product-rating">
                                        <i class="fa fa-star"></i>
                                        <i class="fa fa-star"></i>
                                        <i class="fa fa-star"></i>
                                        <i class="fa fa-star"></i>
                                        <i class="fa fa-star-half-o"></i>
                                        <span>(4.8)</span>
                                    </div>

                                    <div class="product-price">
                                        <span class="price"><?php echo number_format($product['price'], 0, ',', ' '); ?> CFA</span>
                                    </div>

                                    <form method="post" action="cart.php" class="add-to-cart-form">
                                        <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" name="add_to_cart" class="add-to-cart-btn african-btn">
                                            <i class="fa fa-plus"></i> Ajouter au Panier
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="text-center mt-5">
                <a href="shop.php" class="primary-btn african-btn large-btn">
                    <i class="fa fa-shopping-bag"></i> Voir Tous les Produits
                </a>
            </div>
        </div>
    </section>

    <!-- Categories Section -->
    <section class="categories-african spad">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 text-center">
                    <div class="section-title african-title">
                        <h6><i class="fa fa-tags"></i> Nos Catégories</h6>
                        <h2>Explorez par Catégorie</h2>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="category-card african-category">
                        <div class="category-icon">
                            <i class="fa fa-female"></i>
                        </div>
                        <h4>Vêtements Femme</h4>
                        <p>Robes, pagnes, accessoires traditionnels</p>
                        <a href="shop.php?category=femme" class="category-link">Découvrir</a>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="category-card african-category">
                        <div class="category-icon">
                            <i class="fa fa-male"></i>
                        </div>
                        <h4>Vêtements Homme</h4>
                        <p>Boubous, chemises, pantalons africains</p>
                        <a href="shop.php?category=homme" class="category-link">Découvrir</a>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="category-card african-category">
                        <div class="category-icon">
                            <i class="fa fa-child"></i>
                        </div>
                        <h4>Mode Enfant</h4>
                        <p>Vêtements traditionnels pour enfants</p>
                        <a href="shop.php?category=enfant" class="category-link">Découvrir</a>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="category-card african-category">
                        <div class="category-icon">
                            <i class="fa fa-gift"></i>
                        </div>
                        <h4>Accessoires</h4>
                        <p>Bijoux, sacs, chaussures africaines</p>
                        <a href="shop.php?category=accessoires" class="category-link">Découvrir</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Newsletter Section -->
    <section class="newsletter-african">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <div class="newsletter-content">
                        <h2>Restez Connecté</h2>
                        <p>Soyez le premier informé de nos nouvelles collections et offres exclusives</p>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="newsletter-form">
                        <form action="subscribe.php" method="post" class="african-form">
                            <div class="input-group">
                                <input type="email" name="email" placeholder="Votre email" required>
                                <button type="submit" class="african-btn">
                                    <i class="fa fa-paper-plane"></i> S'abonner
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer Africain -->
    <footer class="footer-african">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="footer__about">
                        <div class="footer__logo">
                            <a href="index.php">
                                <img src="img/logo-african.png" alt="YANIXX STORE" onerror="this.src='img/logo.png'">
                            </a>
                        </div>
                        <p>
                            <strong>YANIXX STORE</strong> - Votre destination privilégiée pour la mode africaine authentique.
                            Nous célébrons l'artisanat traditionnel et la culture africaine à travers nos collections uniques.
                        </p>
                        <div class="footer-social">
                            <a href="#"><i class="fa fa-facebook"></i></a>
                            <a href="#"><i class="fa fa-instagram"></i></a>
                            <a href="#"><i class="fa fa-whatsapp"></i></a>
                            <a href="#"><i class="fa fa-twitter"></i></a>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-3 col-sm-6">
                    <div class="footer__widget">
                        <h6>Notre Boutique</h6>
                        <ul>
                            <li><a href="shop.php">Tous les Produits</a></li>
                            <li><a href="shop.php?category=femme">Vêtements Femme</a></li>
                            <li><a href="shop.php?category=homme">Vêtements Homme</a></li>
                            <li><a href="shop.php?category=enfant">Mode Enfant</a></li>
                            <li><a href="shop.php?category=accessoires">Accessoires</a></li>
                        </ul>
                    </div>
                </div>

                <div class="col-lg-3 col-md-3 col-sm-6">
                    <div class="footer__widget">
                        <h6>Service Client</h6>
                        <ul>
                            <li><a href="contact.php">Nous Contacter</a></li>
                            <li><a href="about.php">À Propos</a></li>
                            <li><a href="faq.php">FAQ</a></li>
                            <li><a href="shipping.php">Livraison</a></li>
                            <li><a href="returns.php">Retours</a></li>
                        </ul>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="footer__widget">
                        <h6>Contact Info</h6>
                        <div class="footer-contact">
                            <p><i class="fa fa-map-marker"></i> Côte d'Ivoire</p>
                            <p><i class="fa fa-phone"></i> +225 01 43 87 53 02</p>
                            <p><i class="fa fa-envelope"></i> contact@yanixxstore.com</p>
                            <p><i class="fa fa-clock-o"></i> Lun-Dim: 8h-18h</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-12 text-center">
                    <div class="footer__copyright">
                        <p>
                            © <?php echo date('Y'); ?> <strong>YANIXX STORE</strong>.
                            Tous droits réservés. | Fièrement africain 🇨🇮
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <!-- Search Modal -->
    <div class="search-model">
        <div class="h-100 d-flex align-items-center justify-content-center">
            <div class="search-close-switch">+</div>
            <form class="search-model-form" action="search.php" method="get">
                <input type="text" id="search-input" name="query" placeholder="Rechercher un produit...">
            </form>
        </div>
    </div>

    <!-- Scripts -->
    <script src="js/jquery-3.3.1.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script src="js/jquery.nice-select.min.js"></script>
    <script src="js/jquery.nicescroll.min.js"></script>
    <script src="js/jquery.magnific-popup.min.js"></script>
    <script src="js/jquery.countdown.min.js"></script>
    <script src="js/jquery.slicknav.js"></script>
    <script src="js/mixitup.min.js"></script>
    <script src="js/owl.carousel.min.js"></script>
    <script src="js/main.js"></script>

    <!-- WhatsApp Float Button -->
    <a href="https://wa.me/2250143875302?text=Bonjour,%20j'ai%20une%20question%20concernant%20YANIXX%20STORE"
       target="_blank"
       class="whatsapp-float african-whatsapp"
       title="Contactez-nous sur WhatsApp">
        <i class="fa fa-whatsapp"></i>
        <span class="whatsapp-text">Nous contacter</span>
    </a>
</body>
</html>
