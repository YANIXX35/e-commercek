<?php
session_start();
require_once 'config.php';

// Vérifier si l'utilisateur est connecté
$isLoggedIn = isset($_SESSION['user_id']);
$userId = $isLoggedIn ? $_SESSION['user_id'] : null;

// Initialiser le panier en session pour les utilisateurs non connectés
if (!$isLoggedIn) {
    if (!isset($_SESSION['guest_cart'])) {
        $_SESSION['guest_cart'] = [];
    }
}
global $pdo;
try {
    if (!$pdo) {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    // Gérer les actions du panier
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        // Ajouter au panier
        if (isset($_POST['add_to_cart'])) {
            $productId = intval($_POST['product_id']);
            $quantity = intval($_POST['quantity']) ?: 1;

            if ($isLoggedIn) {
                // Utilisateur connecté - utiliser la base de données
                $stmt = $pdo->prepare("SELECT cart_id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
                $stmt->execute([$userId, $productId]);
                $existing = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($existing) {
                    $newQuantity = $existing['quantity'] + $quantity;
                    $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE cart_id = ?");
                    $stmt->execute([$newQuantity, $existing['cart_id']]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
                    $stmt->execute([$userId, $productId, $quantity]);
                }
            } else {
                // Utilisateur invité - utiliser la session
                $found = false;
                foreach ($_SESSION['guest_cart'] as &$item) {
                    if ($item['product_id'] == $productId) {
                        $item['quantity'] += $quantity;
                        $found = true;
                        break;
                    }
                }
                if (!$found) {
                    $_SESSION['guest_cart'][] = [
                        'product_id' => $productId,
                        'quantity' => $quantity
                    ];
                }
            }

            header("Location: cart.php?message=Produit ajouté au panier");
            exit;
        }
        
        // Mettre à jour la quantité
        if (isset($_POST['update_quantity'])) {
            $cartId = intval($_POST['cart_id']);
            $quantity = intval($_POST['quantity']);

            if ($quantity > 0) {
                if ($isLoggedIn) {
                    $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE cart_id = ? AND user_id = ?");
                    $stmt->execute([$quantity, $cartId, $userId]);
                } else {
                    // Pour les invités, utiliser l'index du tableau session
                    if (isset($_POST['item_index'])) {
                        $itemIndex = intval($_POST['item_index']);
                        if (isset($_SESSION['guest_cart'][$itemIndex])) {
                            $_SESSION['guest_cart'][$itemIndex]['quantity'] = $quantity;
                        }
                    }
                }
            }

            header("Location: cart.php");
            exit;
        }

        // Supprimer du panier
        if (isset($_POST['remove_from_cart'])) {
            $cartId = intval($_POST['cart_id']);

            if ($isLoggedIn) {
                $stmt = $pdo->prepare("DELETE FROM cart WHERE cart_id = ? AND user_id = ?");
                $stmt->execute([$cartId, $userId]);
            } else {
                // Pour les invités, utiliser l'index du tableau session
                if (isset($_POST['item_index'])) {
                    $itemIndex = intval($_POST['item_index']);
                    if (isset($_SESSION['guest_cart'][$itemIndex])) {
                        unset($_SESSION['guest_cart'][$itemIndex]);
                        // Réindexer le tableau
                        $_SESSION['guest_cart'] = array_values($_SESSION['guest_cart']);
                    }
                }
            }

            header("Location: cart.php");
            exit;
        }

        // Vider le panier
        if (isset($_POST['clear_cart'])) {
            if ($isLoggedIn) {
                $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
                $stmt->execute([$userId]);
            } else {
                $_SESSION['guest_cart'] = [];
            }

            header("Location: cart.php");
            exit;
        }
    }

    // Récupérer les produits du panier
    $cart_items = [];
    $cart_total = 0;

    if ($isLoggedIn) {
        // Utilisateur connecté - récupérer depuis la base de données
        $stmt = $pdo->prepare("
            SELECT c.cart_id, c.quantity, p.product_id, p.name, p.price, p.photo, p.stock, u.username as seller
            FROM cart c
            JOIN products p ON c.product_id = p.product_id
            LEFT JOIN users u ON p.user_id = u.user_id
            WHERE c.user_id = ? AND p.deleted = 0
            ORDER BY c.cart_id DESC
        ");
        $stmt->execute([$userId]);
        $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Utilisateur invité - récupérer depuis la session
        if (!empty($_SESSION['guest_cart'])) {
            foreach ($_SESSION['guest_cart'] as $index => $cartItem) {
                $productId = $cartItem['product_id'];
                $quantity = $cartItem['quantity'];

                // Récupérer les informations du produit
                $stmt = $pdo->prepare("SELECT product_id, name, price, photo, stock, u.username as seller FROM products p LEFT JOIN users u ON p.user_id = u.user_id WHERE product_id = ? AND deleted = 0");
                $stmt->execute([$productId]);
                $product = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($product) {
                    $cart_items[] = [
                        'cart_id' => null,
                        'item_index' => $index,
                        'product_id' => $product['product_id'],
                        'name' => $product['name'],
                        'price' => $product['price'],
                        'photo' => $product['photo'],
                        'stock' => $product['stock'],
                        'seller' => $product['seller'],
                        'quantity' => $quantity
                    ];
                }
            }
        }
    }

    // Calculer le total
    foreach ($cart_items as $item) {
        $cart_total += $item['price'] * $item['quantity'];
    }
    $cart_count = count($cart_items);

} catch (PDOException $e) {
    die("Erreur : " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="zxx">
<head>
    <meta charset="UTF-8">
    <meta name="description" content="Male_Fashion Template">
    <meta name="keywords" content="Male_Fashion, unica, creative, html">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Male-Fashion | Check Out</title>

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
    <section class="breadcrumb-option">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="breadcrumb__text">
                        <h4>Check Out</h4>
                        <div class="breadcrumb__links">
                            <a href="index.php">Home</a>
                            <a href="shop.php">Shop</a>
                            <span>Check Out</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- Breadcrumb Section End -->

    <!-- Cart Section Begin -->
    <section class="checkout spad">
        <div class="container">
            <?php if (isset($_GET['message'])): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($_GET['message']); ?></div>
            <?php endif; ?>
            
            <?php if (empty($cart_items)): ?>
                <div class="text-center" style="padding: 50px;">
                    <i class="fa fa-shopping-cart" style="font-size: 80px; color: #ccc;"></i>
                    <h3>Votre panier est vide</h3>
                    <p>Ajoutez des produits pour commencer vos achats</p>
                    <a href="shop.php" class="btn btn-primary">Continuer mes achats</a>
                </div>
            <?php else: ?>
            <div class="row">
                <div class="col-lg-8 col-md-6">
                    <h6 class="checkout__title">Mon Panier (<?php echo $cart_count; ?> article<?php echo $cart_count > 1 ? 's' : ''; ?>)</h6>
                    
                    <?php foreach ($cart_items as $item): ?>
                        <div style="background: white; border-radius: 10px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 20px;">
                            <img src="<?php echo htmlspecialchars($item['photo']) ?: 'img/product/placeholder.jpg'; ?>" style="width: 100px; height: 100px; object-fit: contain; border-radius: 8px; background: #f8f9fa;">
                            
                            <div style="flex: 1;">
                                <h5 style="margin: 0 0 5px 0;"><?php echo htmlspecialchars($item['name']); ?></h5>
                                <p style="margin: 0; color: #666; font-size: 14px;">Vendeur: <?php echo htmlspecialchars($item['seller']); ?></p>
                                <p style="margin: 5px 0; color: #e7ab3c; font-weight: 700; font-size: 18px;"><?php echo number_format($item['price'], 0, ',', ' '); ?> CFA</p>
                            </div>
                            
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                    <?php if (!$isLoggedIn): ?>
                                        <input type="hidden" name="item_index" value="<?php echo $item['item_index']; ?>">
                                    <?php endif; ?>
                                    <input type="hidden" name="quantity" value="<?php echo max(1, $item['quantity'] - 1); ?>">
                                    <button type="submit" name="update_quantity" style="width: 35px; height: 35px; border: none; background: #667eea; color: white; border-radius: 5px; cursor: pointer;">-</button>
                                </form>

                                <span style="width: 40px; text-align: center; font-weight: 700;"><?php echo $item['quantity']; ?></span>

                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                    <?php if (!$isLoggedIn): ?>
                                        <input type="hidden" name="item_index" value="<?php echo $item['item_index']; ?>">
                                    <?php endif; ?>
                                    <input type="hidden" name="quantity" value="<?php echo $item['quantity'] + 1; ?>">
                                    <button type="submit" name="update_quantity" style="width: 35px; height: 35px; border: none; background: #667eea; color: white; border-radius: 5px; cursor: pointer;">+</button>
                                </form>
                            </div>

                            <form method="post" style="display: inline;">
                                <input type="hidden" name="cart_id" value="<?php echo $item['cart_id']; ?>">
                                <?php if (!$isLoggedIn): ?>
                                    <input type="hidden" name="item_index" value="<?php echo $item['item_index']; ?>">
                                <?php endif; ?>
                                <button type="submit" name="remove_from_cart" style="background: #ef4444; color: white; border: none; padding: 8px 15px; border-radius: 5px; cursor: pointer;" onclick="return confirm('Retirer ce produit ?');">
                                    Supprimer
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                    
                    <form method="post" style="margin-top: 20px;">
                        <button type="submit" name="clear_cart" class="btn btn-danger" onclick="return confirm('Vider tout le panier ?');">
                            Vider le panier
                        </button>
                    </form>
                </div>
                
                <div class="col-lg-4 col-md-6">
                    <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
                        <h4>Résumé de la commande</h4>
                        <hr>
                        <div style="display: flex; justify-content: space-between; margin: 15px 0;">
                            <span>Sous-total</span>
                            <strong><?php echo number_format($cart_total, 0, ',', ' '); ?> CFA</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin: 15px 0;">
                            <span>Livraison</span>
                            <strong>Gratuite</strong>
                        </div>
                        <hr>
                        <div style="display: flex; justify-content: space-between; font-size: 24px; color: #e7ab3c; font-weight: 700;">
                            <span>Total</span>
                            <span><?php echo number_format($cart_total, 0, ',', ' '); ?> CFA</span>
                        </div>
                        <hr>
                        
                        <!-- REDIRECTION VERS LA SIMULATION DE PAIEMENT -->
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <a href="paiement.php" style="display: block; width: 100%; padding: 18px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 12px; font-size: 18px; font-weight: 700; cursor: pointer; text-align: center; text-decoration: none;">
                                Confirmer le paiement
                            </a>
                        <?php else: ?>
                            <div style="background: #e0f2fe; padding: 20px; border-radius: 10px; border-left: 4px solid #0284c7; text-align: center; margin-bottom: 20px;">
                                <i class="fa fa-info-circle" style="font-size: 30px; color: #0284c7; margin-bottom: 15px;"></i>
                                <h4 style="color: #0284c7; margin-bottom: 10px;">Panier d'invité</h4>
                                <p style="color: #0284c7; margin-bottom: 20px;">Connectez-vous pour passer commande.</p>
                                <a href="login.php?redirect=cart.php" style="background: #0284c7; color: white; padding: 12px 30px; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-block;">
                                    Se connecter
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <a href="shop.php" style="display: block; text-align: center; margin-top: 15px; color: #667eea;">
                            Continuer mes achats
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </section>
    <!-- Checkout Section End -->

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

    <!-- SCRIPT BLOQUANT SUPPRIMÉ -->
</body>
</html>