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
    // Add cart total logic here if needed
}

// Récupérer les produits actifs avec filtrage par catégorie si nécessaire
$categoryFilter = isset($_GET['category']) ? $_GET['category'] : '';

if (!empty($categoryFilter)) {
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.category_id WHERE p.deleted = 0 AND LOWER(c.name) LIKE LOWER(?)");
    $stmt->execute(['%' . $categoryFilter . '%']);
} else {
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.category_id WHERE p.deleted = 0");
    $stmt->execute();
}

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="description" content="Male_Fashion Template">
    <meta name="keywords" content="Male_Fashion, unica, creative, html">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Male-Fashion | Boutique</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/elegant-icons.css" type="text/css">
    <link rel="stylesheet" href="css/magnific-popup.css" type="text/css">
    <link rel="stylesheet" href="css/nice-select.css" type="text/css">
    <link rel="stylesheet" href="css/owl.carousel.min.css" type="text/css">
    <link rel="stylesheet" href="css/slicknav.min.css" type="text/css">
    <link rel="stylesheet" href="css/style.css" type="text/css">
    <style>
        .shop__sidebar {
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .shop__sidebar__option {
            margin-bottom: 30px;
        }

        .shop__sidebar__option h4 {
            color: #333;
            font-weight: 700;
            margin-bottom: 15px;
            border-bottom: 2px solid #e7ab3c;
            padding-bottom: 10px;
        }

        .shop__sidebar__categories ul {
            list-style: none;
            padding: 0;
        }

        .shop__sidebar__categories li {
            margin-bottom: 10px;
        }

        .shop__sidebar__categories a {
            color: #666;
            text-decoration: none;
            display: block;
            padding: 8px 15px;
            border-radius: 5px;
            transition: all 0.3s;
        }

        .shop__sidebar__categories a:hover,
        .shop__sidebar__categories a.active {
            background: #e7ab3c;
            color: white;
        }

        .shop__sidebar__categories span {
            float: right;
            background: #f5f5f5;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 12px;
            color: #666;
        }

        .shop__sidebar__categories a:hover span,
        .shop__sidebar__categories a.active span {
            background: rgba(255,255,255,0.2);
            color: white;
        }

        .clear-filter-btn {
            display: inline-block;
            background: #ef4444;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            transition: background 0.3s;
        }

        .clear-filter-btn:hover {
            background: #dc2626;
            color: white;
        }

        @media (max-width: 768px) {
            .shop__sidebar {
                margin-bottom: 20px;
            }

            .col-md-4 {
                margin-bottom: 20px;
            }
        }
    </style>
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
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="dashboard.php">Tableau de Bord</a>
                    <a href="logout.php">Déconnexion</a>
                <?php else: ?>
                    <a href="login.php">Se connecter</a>
                    <a href="faq.php">FAQs</a>
                <?php endif; ?>
            </div>
            <div class="offcanvas__top__hover">
                <span>USD <i class="arrow_carrot-down"></i></span>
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
            <a href="cart.php"><img src="img/icon/cart.png" alt=""><span><?php echo $cart_count; ?></span></a>
            <div class="price">$<?php echo number_format($cart_total, 2); ?></div>
        </div>
        <div id="mobile-menu-wrap"></div>
        <div class="offcanvas__text"><p>Livraison gratuite, retour ou remboursement sous 30 jours.</p></div>
    </div>
    <!-- Offcanvas Menu End -->

    <!-- Header Section Begin -->
    <header class="header">
        <div class="header__top">
            <div class="container">
                <div class="row">
                    <div class="col-lg-6 col-md-7">
                        <div class="header__top__left">
                            <p>Livraison gratuite, retour ou remboursement sous 30 jours.</p>
                        </div>
                    </div>
                    <div class="col-lg-6 col-md-5">
                        <div class="header__top__right">
                            <div class="header__top__links">
                                <?php if (isset($_SESSION['user_id'])): ?>
                                    <a href="dashboard.php">Tableau de Bord</a>
                                    <a href="logout.php">Déconnexion</a>
                                <?php else: ?>
                                    <a href="login.php">Se connecter</a>
                                    <a href="faq.php">FAQs</a>
                                <?php endif; ?>
                            </div>
                            <div class="header__top__hover">
                                <span>USD <i class="arrow_carrot-down"></i></span>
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
                            <li><a href="index.php">Accueil</a></li>
                            <li class="active"><a href="shop.php">Boutique</a></li>
                            <li><a href="#">Pages</a>
                                <ul class="dropdown">
                                    <li><a href="about.php">À propos</a></li>
                                    <li><a href="shop-details.php">Détails boutique</a></li>
                                    <li><a href="cart.php">Panier</a></li>
                                    <li><a href="checkout.php">Paiement</a></li>
                                    <li><a href="blog-details.php">Détails blog</a></li>
                                </ul>
                            </li>
                            <li><a href="blog.php">Blog</a></li>
                            <li><a href="contact.php">Contact</a></li>
                        </ul>
                    </nav>
                </div>
                <div class="col-lg-3 col-md-3">
                    <div class="header__nav__option">
                        <a href="#" class="search-switch"><img src="img/icon/search.png" alt=""></a>
                        <a href="wishlist.php"><img src="img/icon/heart.png" alt=""></a>
                        <a href="cart.php"><img src="img/icon/cart.png" alt=""><span><?php echo $cart_count; ?></span></a>
                        <div class="price">$<?php echo number_format($cart_total, 2); ?></div>
                    </div>
                </div>
            </div>
            <div class="canvas__open"><i class="fa fa-bars"></i></div>
        </div>
    </header>
    <!-- Header Section End -->

    <!-- Breadcrumb Section Begin -->
    <section class="breadcrumb-option">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="breadcrumb__text">
                        <h4>
                            <?php if (!empty($categoryFilter)): ?>
                                <?php echo htmlspecialchars(ucfirst($categoryFilter)); ?>
                            <?php else: ?>
                                Boutique
                            <?php endif; ?>
                        </h4>
                        <div class="breadcrumb__links">
                            <a href="index.php">Accueil</a>
                            <a href="shop.php">Boutique</a>
                            <?php if (!empty($categoryFilter)): ?>
                                <span><?php echo htmlspecialchars(ucfirst($categoryFilter)); ?></span>
                            <?php else: ?>
                                <span>Tous les produits</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- Breadcrumb Section End -->

    <!-- Shop Section Begin -->
    <section class="shop spad">
        <div class="container">
            <div class="row">
                <!-- Sidebar des filtres -->
                <div class="col-lg-3 col-md-4">
                    <div class="shop__sidebar">
                        <div class="shop__sidebar__option">
                            <h4>Catégories</h4>
                            <div class="shop__sidebar__categories">
                                <ul>
                                    <li><a href="shop.php" <?php echo empty($categoryFilter) ? 'class="active"' : ''; ?>>Tous les produits</a></li>
                                    <?php
                                    // Récupérer toutes les catégories disponibles
                                    $stmt = $pdo->prepare("SELECT DISTINCT c.name, COUNT(p.product_id) as product_count FROM categories c LEFT JOIN products p ON c.category_id = p.category_id AND p.deleted = 0 GROUP BY c.category_id, c.name ORDER BY c.name");
                                    $stmt->execute();
                                    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                    foreach ($categories as $category):
                                        $categoryName = $category['name'];
                                        $categorySlug = strtolower(str_replace([' ', 'é', 'è', 'ê', 'à', 'â', 'ô', 'û', 'ù', 'ï', 'î'], ['', 'e', 'e', 'e', 'a', 'a', 'o', 'u', 'u', 'i', 'i'], $categoryName));
                                        $isActive = $categoryFilter === $categorySlug ? 'class="active"' : '';
                                    ?>
                                    <li>
                                        <a href="shop.php?category=<?php echo urlencode($categorySlug); ?>" <?php echo $isActive; ?>>
                                            <?php echo htmlspecialchars($categoryName); ?>
                                            <span>(<?php echo $category['product_count']; ?>)</span>
                                        </a>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>

                        <?php if (!empty($categoryFilter)): ?>
                        <div class="shop__sidebar__option">
                            <div class="filter-clear">
                                <a href="shop.php" class="clear-filter-btn">
                                    <i class="fa fa-times"></i> Effacer le filtre
                                </a>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Section des produits -->
                <div class="col-lg-9 col-md-8">
                    <?php if (empty($products)): ?>
                        <div class="col-lg-12 text-center">
                            <?php if (!empty($categoryFilter)): ?>
                                <p>Aucun produit trouvé dans la catégorie "<?php echo htmlspecialchars(ucfirst($categoryFilter)); ?>".</p>
                                <a href="shop.php" class="btn btn-primary">Voir tous les produits</a>
                            <?php else: ?>
                                <p>Aucun produit disponible pour le moment.</p>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($products as $product): ?>
                                <div class="col-lg-4 col-md-6 mb-4">
                                    <div class="product__item" style="border: 1px solid #e5e7eb; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                                        <div class="product__item__pic" style="background-image: url('<?php echo $product['photo'] ? htmlspecialchars($product['photo']) : 'img/product/placeholder.jpg'; ?>'); background-size: contain; background-repeat: no-repeat; background-position: center; height: 350px; position: relative; background-color: #f8f9fa;">
                                            <ul class="product__hover">
                                                <li><a href="shop-details.php?id=<?php echo $product['product_id']; ?>" class="image-popup"><span class="arrow_expand"></span></a></li>
                                                <li>
                                                    <form method="post" action="cart.php" style="display: inline;">
                                                        <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                                        <input type="hidden" name="quantity" value="1">
                                                        <button type="submit" name="add_to_cart" style="background: none; border: none; cursor: pointer; color: inherit;">
                                                            <span class="icon_bag_alt"></span>
                                                        </button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                        <div class="product__item__text" style="padding: 15px;">
                                            <h6><a href="shop-details.php?id=<?php echo $product['product_id']; ?>" style="font-weight: 600; color: #333;"><?php echo htmlspecialchars($product['name']); ?></a></h6>
                                            <?php
                                            // Récupérer le nom de l'utilisateur
                                            $stmt_user = $pdo->prepare("SELECT username FROM users WHERE user_id = ?");
                                            $stmt_user->execute([$product['user_id']]);
                                            $user = $stmt_user->fetch(PDO::FETCH_ASSOC);
                                            ?>
                                            <p style="font-size: 13px; color: #666; margin: 5px 0;">
                                                <i class="fa fa-user"></i> Vendeur: <strong><?php echo htmlspecialchars($user['username'] ?? 'Inconnu'); ?></strong>
                                            </p>
                                            <div class="rating">
                                                <i class="fa fa-star"></i>
                                                <i class="fa fa-star"></i>
                                                <i class="fa fa-star"></i>
                                                <i class="fa fa-star"></i>
                                                <i class="fa fa-star"></i>
                                            </div>
                                            <h5 style="color: #e7ab3c; font-weight: 700; font-size: 20px; margin-bottom: 15px;"><?php echo number_format($product['price'], 0, ',', ' '); ?> CFA</h5>

                                            <form method="post" action="cart.php" style="margin-top: 10px;">
                                                <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                                <input type="hidden" name="quantity" value="1">
                                                <button type="submit" name="add_to_cart" style="width: 100%; padding: 12px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; transition: transform 0.3s;">
                                                    <i class="fa fa-shopping-cart"></i> Ajouter au panier
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    <!-- Shop Section End -->

    <!-- Footer Section Begin -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="footer__about">
                        <div class="footer__logo">
                            <a href="index.php"><img src="img/footer-logo.png" alt=""></a>
                        </div>
                        <p>The customer is at the heart of our unique business model, which includes design.</p>
                        <a href="#"><img src="img/payment.png" alt=""></a>
                    </div>
                </div>
                <div class="col-lg-2 offset-lg-1 col-md-3 col-sm-6">
                    <div class="footer__widget">
                        <h6>Shopping</h6>
                        <ul>
                            <li><a href="shop.php">Clothing Store</a></li>
                            <li><a href="shop.php">Trending Shoes</a></li>
                            <li><a href="shop.php">Accessories</a></li>
                            <li><a href="shop.php">Sale</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-2 col-md-3 col-sm-6">
                    <div class="footer__widget">
                        <h6>Shopping</h6>
                        <ul>
                            <li><a href="contact.php">Contact Us</a></li>
                            <li><a href="payment.php">Payment Methods</a></li>
                            <li><a href="delivery.php">Delivery</a></li>
                            <li><a href="returns.php">Return & Exchanges</a></li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-3 offset-lg-1 col-md-6 col-sm-6">
                    <div class="footer__widget">
                        <h6>Newsletter</h6>
                        <div class="footer__newslatter">
                            <p>Be the first to know about new arrivals, look books, sales & promos!</p>
                            <form action="subscribe.php" method="post">
                                <input type="email" name="email" placeholder="Your email" required>
                                <button type="submit"><span class="icon_mail_alt"></span></button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-12 text-center">
                    <div class="footer__copyright__text">
                        <p>Copyright &copy; <?php echo date('Y'); ?> All rights reserved | This template is made with <i class="fa fa-heart-o" aria-hidden="true"></i> by <a href="https://colorlib.com" target="_blank">Colorlib</a></p>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    <!-- Footer Section End -->

    <!-- Search Begin -->
    <div class="search-model">
        <div class="h-100 d-flex align-items-center justify-content-center">
            <div class="search-close-switch">+</div>
            <form class="search-model-form" action="search.php" method="get">
                <input type="text" id="search-input" name="query" placeholder="Search here.....">
            </form>
        </div>
    </div>
    <!-- Search End -->

    <!-- Js Plugins -->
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
</body>
</html>