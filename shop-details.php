<?php
session_start();
require_once 'config.php';

global $pdo;
if (!$pdo) {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
}

// Vérifier si un ID de produit est fourni
$productId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($productId <= 0) {
    header('Location: shop.php');
    exit;
}

// Récupérer les informations du produit
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name, u.username as seller_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN users u ON p.user_id = u.user_id
    WHERE p.product_id = ? AND p.deleted = 0
");
$stmt->execute([$productId]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    header('Location: shop.php');
    exit;
}

// Récupérer les produits similaires (même catégorie, différents produits)
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name, u.username as seller_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN users u ON p.user_id = u.user_id
    WHERE p.category_id = ? AND p.product_id != ? AND p.deleted = 0
    ORDER BY RAND()
    LIMIT 4
");
$stmt->execute([$product['category_id'], $productId]);
$related_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Simulated cart count and total (to be replaced with actual cart logic)
$cart_count = 0;
$cart_total = 0.00;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $cart_count = $stmt->fetchColumn();
    // Add cart total logic here if needed
}

// Simuler les couleurs et tailles disponibles (à remplacer par des vraies données si nécessaire)
$available_colors = ['Noir', 'Bleu', 'Rouge', 'Vert', 'Blanc'];
$available_sizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
?>
<!DOCTYPE html>
<html lang="zxx">
<head>
    <meta charset="UTF-8">
    <meta name="description" content="Male_Fashion Template">
    <meta name="keywords" content="Male_Fashion, unica, creative, html">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Male-Fashion | Shop Details</title>

    <!-- Css Styles -->
    <link rel="stylesheet" href="css/bootstrap.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/elegant-icons.css" type="text/css">
    <link rel="stylesheet" href="css/magnific-popup.css" type="text/css">
    <link rel="stylesheet" href="css/nice-select.css" type="text/css">
    <link rel="stylesheet" href="css/owl.carousel.min.css" type="text/css">
    <link rel="stylesheet" href="css/slicknav.min.css" type="text/css">
    <link rel="stylesheet" href="css/style.css" type="text/css">

    <style>
        .product-stock {
            background: #f8f9fa;
            padding: 10px 15px;
            border-radius: 8px;
            margin: 15px 0;
            border-left: 4px solid #e7ab3c;
        }

        .stock-warning {
            color: #dc3545;
            font-weight: 600;
            margin-left: 10px;
        }

        .product-info-details {
            background: #fff;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #f1f3f4;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #495057;
            flex: 0 0 120px;
        }

        .info-value {
            color: #212529;
            text-align: right;
            flex: 1;
        }

        .info-value.stock-low {
            color: #dc3545;
        }

        .info-value.stock-ok {
            color: #28a745;
        }

        .info-value small {
            display: block;
            font-size: 12px;
            color: #6c757d;
            margin-top: 2px;
        }

        .breadcrumb__links a {
            color: #e7ab3c;
            text-decoration: none;
        }

        .breadcrumb__links a:hover {
            text-decoration: underline;
        }

        .related-title {
            text-align: center;
            color: #333;
            margin-bottom: 40px;
            font-size: 28px;
            font-weight: 700;
        }

        @media (max-width: 768px) {
            .info-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }

            .info-value {
                text-align: left;
            }

            .info-label {
                flex: none;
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
    <section class="breadcrumb-option">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="breadcrumb__text">
                        <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                        <div class="breadcrumb__links">
                            <a href="index.php">Accueil</a>
                            <a href="shop.php">Boutique</a>
                            <?php if ($product['category_name']): ?>
                                <a href="shop.php?category=<?php echo urlencode(strtolower($product['category_name'])); ?>"><?php echo htmlspecialchars($product['category_name']); ?></a>
                            <?php endif; ?>
                            <span><?php echo htmlspecialchars($product['name']); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- Breadcrumb Section End -->

    <!-- Shop Details Section Begin -->
    <section class="shop-details spad">
        <div class="container">
            <div class="row">
                <div class="col-lg-6">
                    <div class="product__details__pic">
                        <div class="product__details__pic__item">
                            <img src="<?php echo htmlspecialchars($product['photo'] ?: 'img/product/placeholder.jpg'); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                        </div>
                        <div class="product__details__slider owl-carousel">
                            <img data-imgbigurl="<?php echo htmlspecialchars($product['photo'] ?: 'img/product/placeholder.jpg'); ?>" src="<?php echo htmlspecialchars($product['photo'] ?: 'img/product/placeholder.jpg'); ?>" alt="">
                            <img data-imgbigurl="img/product/details/thumb-2.jpg" src="img/product/details/thumb-2.jpg" alt="">
                            <img data-imgbigurl="img/product/details/thumb-3.jpg" src="img/product/details/thumb-3.jpg" alt="">
                            <img data-imgbigurl="img/product/details/thumb-4.jpg" src="img/product/details/thumb-4.jpg" alt="">
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="product__details__text">
                        <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                        <div class="rating">
                            <?php for ($i = 0; $i < 5; $i++): ?>
                                <i class="fa fa-star<?php echo $i < 4 ? '' : '-o'; ?>"></i>
                            <?php endfor; ?>
                            <span> - 5 Reviews</span>
                        </div>
                        <h3><?php echo number_format($product['price'], 0, ',', ' '); ?> CFA</h3>
                        <p><?php echo htmlspecialchars($product['description'] ?: 'Description non disponible.'); ?></p>

                        <!-- Affichage du stock -->
                        <div class="product-stock">
                            <span>Stock disponible: <strong><?php echo $product['stock']; ?> unités</strong></span>
                            <?php if ($product['stock'] < 10): ?>
                                <span class="stock-warning">⚠️ Stock faible</span>
                            <?php endif; ?>
                        </div>

                        <div class="product__details__option">
                            <div class="product__details__option__size">
                                <span>Taille:</span>
                                <?php foreach ($available_sizes as $size): ?>
                                    <label for="size-<?php echo htmlspecialchars($size); ?>">
                                        <?php echo htmlspecialchars($size); ?>
                                        <input type="radio" id="size-<?php echo htmlspecialchars($size); ?>" name="size">
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <div class="product__details__option__color">
                                <span>Couleur:</span>
                                <?php foreach ($available_colors as $index => $color): ?>
                                    <label class="color-<?php echo strtolower($color); ?>" for="color-<?php echo $index; ?>">
                                        <input type="radio" id="color-<?php echo $index; ?>" name="color">
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="product__details__cart__option">
                            <div class="quantity">
                                <div class="pro-qty-2">
                                    <input type="number" value="1" name="quantity" min="1" max="<?php echo $product['stock']; ?>">
                                </div>
                            </div>
                            <form method="post" action="cart.php" style="display: inline;">
                                <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" name="add_to_cart" class="primary-btn">Ajouter au panier</button>
                            </form>
                        </div>
                        <div class="product__details__btns__option">
                            <a href="wishlist.php?product_id=<?php echo $product['product_id']; ?>"><i class="fa fa-heart"></i> Ajouter aux favoris</a>
                            <a href="compare.php?product_id=<?php echo $product['product_id']; ?>"><i class="fa fa-exchange"></i> Comparer</a>
                        </div>
                        <div class="product__details__last__option">
                            <h5><span>Paiement sécurisé</span></h5>
                            <img src="img/product/details/payment.png" alt="">
                            <ul>
                                <li><span>Référence:</span> PROD-<?php echo $product['product_id']; ?></li>
                                <li><span>Catégorie:</span> <?php echo htmlspecialchars($product['category_name'] ?: 'Non classé'); ?></li>
                                <li><span>Vendeur:</span> <?php echo htmlspecialchars($product['seller_name'] ?: 'YANIXX STORE'); ?></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-12">
                    <div class="product__details__tab">
                        <ul class="nav nav-tabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" data-toggle="tab" href="#tabs-1" role="tab">Description</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-toggle="tab" href="#tabs-2" role="tab">Customer Previews(5)</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-toggle="tab" href="#tabs-3" role="tab">Additional information</a>
                            </li>
                        </ul>
                        <div class="tab-content">
                            <div class="tab-pane active" id="tabs-1" role="tabpanel">
                                <div class="product__details__tab__content">
                                    <p><?php echo htmlspecialchars($product['description'] ?: 'Aucune description disponible pour ce produit.'); ?></p>

                                    <h5>Informations produit</h5>
                                    <div class="product-info-details">
                                        <div class="info-row">
                                            <span class="info-label">Référence:</span>
                                            <span class="info-value">PROD-<?php echo $product['product_id']; ?></span>
                                        </div>
                                        <div class="info-row">
                                            <span class="info-label">Catégorie:</span>
                                            <span class="info-value"><?php echo htmlspecialchars($product['category_name'] ?: 'Non classée'); ?></span>
                                        </div>
                                        <div class="info-row">
                                            <span class="info-label">Vendeur:</span>
                                            <span class="info-value"><?php echo htmlspecialchars($product['seller_name'] ?: 'YANIXX STORE'); ?></span>
                                        </div>
                                        <div class="info-row">
                                            <span class="info-label">Stock disponible:</span>
                                            <span class="info-value <?php echo $product['stock'] < 10 ? 'stock-low' : 'stock-ok'; ?>">
                                                <?php echo $product['stock']; ?> unités
                                                <?php if ($product['stock'] < 10): ?>
                                                    <small>(Stock faible)</small>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                        <div class="info-row">
                                            <span class="info-label">Date d'ajout:</span>
                                            <span class="info-value"><?php echo date('d/m/Y', strtotime($product['created_at'])); ?></span>
                                        </div>
                                    </div>

                                    <h5>Caractéristiques</h5>
                                    <p>Ce produit fait partie de notre collection authentique. Chaque article est sélectionné avec soin pour garantir qualité et satisfaction client.</p>

                                    <h5>Matériaux</h5>
                                    <p>Les matériaux utilisés respectent les standards de qualité YANIXX STORE. Pour plus d'informations sur les matériaux spécifiques, contactez notre service client.</p>
                                </div>
                            </div>
                            <div class="tab-pane" id="tabs-2" role="tabpanel">
                                <div class="product__details__tab__content">
                                    <p>Customer reviews content would go here.</p>
                                </div>
                            </div>
                            <div class="tab-pane" id="tabs-3" role="tabpanel">
                                <div class="product__details__tab__content">
                                    <p>Additional information content would go here.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- Shop Details Section End -->

    <!-- Related Section Begin -->
    <section class="related spad">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <h3 class="related-title">Related Product</h3>
                </div>
            </div>
            <div class="row">
                <?php foreach ($related_products as $related): ?>
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="product__item">
                        <div class="product__item__pic set-bg" data-setbg="<?php echo htmlspecialchars($related['photo'] ?: 'img/product/placeholder.jpg'); ?>">
                            <ul class="product__hover">
                                <li><a href="wishlist.php?product_id=<?php echo $related['product_id']; ?>"><img src="img/icon/heart.png" alt=""></a></li>
                                <li><a href="compare.php?product_id=<?php echo $related['product_id']; ?>"><img src="img/icon/compare.png" alt=""> <span>Compare</span></a></li>
                                <li><a href="shop-details.php?id=<?php echo $related['product_id']; ?>"><img src="img/icon/search.png" alt=""></a></li>
                            </ul>
                        </div>
                        <div class="product__item__text">
                            <h6><?php echo htmlspecialchars($related['name']); ?></h6>
                            <form method="post" action="cart.php" style="display: inline;">
                                <input type="hidden" name="product_id" value="<?php echo $related['product_id']; ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" name="add_to_cart" class="add-cart">+ Ajouter au panier</button>
                            </form>
                            <h5><?php echo number_format($related['price'], 0, ',', ' '); ?> CFA</h5>
                            <div class="product__color__select">
                                <label for="pc-1">
                                    <input type="radio" id="pc-1">
                                </label>
                                <label class="active black" for="pc-2">
                                    <input type="radio" id="pc-2">
                                </label>
                                <label class="grey" for="pc-3">
                                    <input type="radio" id="pc-3">
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <!-- Related Section End -->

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