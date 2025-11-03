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

// Récupérer les 4 derniers produits actifs
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.category_id WHERE p.deleted = 0 ORDER BY p.created_at DESC LIMIT 4");
$stmt->execute();
$featured_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="description" content="Male_Fashion Template">
    <meta name="keywords" content="Male_Fashion, unica, creative, html">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>YANIXX STORE | Template</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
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
    <div id="preloder">
        <div class="loader"></div>
    </div>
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
                <ul><li>USD</li><li>EUR</li><li>USD</li></ul>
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
    <header class="header">
        <div class="header__top">
            <div class="container">
                <div class="row">
                    <div class="col-lg-6 col-md-7"><div class="header__top__left"><p>Livraison gratuite, retour ou remboursement sous 30 jours.</p></div></div>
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
                            <div class="header__top__hover"><span>USD <i class="arrow_carrot-down"></i></span><ul><li>USD</li><li>EUR</li><li>USD</li></ul></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-3"><div class="header__logo"><a href="index.php"><img src="img/logo.png" alt=""></a></div></div>
                <div class="col-lg-6 col-md-6">
                    <nav class="header__menu mobile-menu">
                        <ul>
                            <li class="active"><a href="index.php">Accueil</a></li>
                            <li><a href="shop.php">Boutique</a></li>
                            <li><a href="#">Pages</a><ul class="dropdown"><li><a href="about.php">À propos</a></li><li><a href="shop-details.php">Détails boutique</a></li><li><a href="cart.php">Panier</a></li><li><a href="checkout.php">Paiement</a></li><li><a href="blog-details.php">Détails blog</a></li></ul></li>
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
    <section class="hero">
        <div class="hero__slider owl-carousel">
            <div class="hero__items set-bg" data-setbg="img/wp7448883-kaaris-wallpapers.jpg">
                <div class="container">
                    <div class="row">
                        <div class="col-xl-5 col-lg-7 col-md-8">
                            <div class="hero__text">
                                <h6>Summer Collection</h6>
                                <h2>Fall - Winter Collections 2030</h2>
                                <p>Un label spécialisé dans la création d'essentiels de luxe, fabriqués de manière éthique avec un engagement inébranlable pour une qualité exceptionnelle.</p>
                                <a href="shop.php" class="primary-btn">Acheter maintenant <span class="arrow_right"></span></a>
                                <div class="hero__social">
                                    <a href="#"><i class="fa fa-facebook"></i></a>
                                    <a href="#"><i class="fa fa-twitter"></i></a>
                                    <a href="#"><i class="fa fa-pinterest"></i></a>
                                    <a href="#"><i class="fa fa-instagram"></i></a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="hero__items set-bg" data-setbg="img/hero/hero-2.jpg">
                <div class="container">
                    <div class="row">
                        <div class="col-xl-5 col-lg-7 col-md-8">
                            <div class="hero__text">
                                <h6>Summer Collection</h6>
                                <h2>Fall - Winter Collections 2030</h2>
                                <p>Un label spécialisé dans la création d'essentiels de luxe, fabriqués de manière éthique avec un engagement inébranlable pour une qualité exceptionnelle.</p>
                                <a href="shop.php" class="primary-btn">Acheter maintenant <span class="arrow_right"></span></a>
                                <div class="hero__social">
                                    <a href="#"><i class="fa fa-facebook"></i></a>
                                    <a href="#"><i class="fa fa-twitter"></i></a>
                                    <a href="#"><i class="fa fa-pinterest"></i></a>
                                    <a href="#"><i class="fa fa-instagram"></i></a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <section class="banner spad">
        <div class="container">
            <div class="row">
                <div class="col-lg-7 offset-lg-4">
                    <div class="banner__item">
                        <div class="banner__item__pic">
                            <img src="img/banner/banner-1.jpg" alt="">
                        </div>
                        <div class="banner__item__text">
                            <h2>Collections de vêtements 2030</h2>
                            <a href="shop.php">Acheter maintenant</a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="banner__item banner__item--middle">
                        <div class="banner__item__pic">
                            <img src="img/banner/banner-2.jpg" alt="">
                        </div>
                        <div class="banner__item__text">
                            <h2>Accessoires</h2>
                            <a href="shop.php">Acheter maintenant</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <section class="featured spad">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="section-title">
                        <h2>Produits en vedette</h2>
                    </div>
                </div>
            </div>
            <div class="row">
                <?php if (empty($featured_products)): ?>
                    <div class="col-lg-12 text-center">
                        <p>Aucun produit en vedette pour le moment.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($featured_products as $product): ?>
                        <div class="col-lg-3 col-md-6 col-sm-6 mb-4">
                            <div class="product__item" style="border: 1px solid #e5e7eb; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                                <div class="product__item__pic" style="background-image: url('<?php echo $product['photo'] ? htmlspecialchars($product['photo']) : 'img/product/placeholder.jpg'; ?>'); background-size: contain; background-repeat: no-repeat; background-position: center; height: 280px; position: relative; background-color: #f8f9fa;">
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
                                    <p style="font-size: 12px; color: #666; margin: 5px 0;">
                                        <i class="fa fa-user"></i> <strong><?php echo htmlspecialchars($user['username'] ?? 'Inconnu'); ?></strong>
                                    </p>
                                    <div class="rating">
                                        <i class="fa fa-star"></i>
                                        <i class="fa fa-star"></i>
                                        <i class="fa fa-star"></i>
                                        <i class="fa fa-star"></i>
                                        <i class="fa fa-star"></i>
                                    </div>
                                    <h5 style="color: #e7ab3c; font-weight: 700; font-size: 18px; margin-bottom: 15px;"><?php echo number_format($product['price'], 0, ',', ' '); ?> CFA</h5>
                                    
                                    <form method="post" action="cart.php" style="margin-top: 10px;">
                                        <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" name="add_to_cart" style="width: 100%; padding: 10px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; font-size: 14px;">
                                            <i class="fa fa-shopping-cart"></i> Ajouter au panier
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>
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

    <!-- Bouton WhatsApp Flottant -->
    <a href="https://wa.me/2250143875302?text=Bonjour,%20j'ai%20une%20question%20concernant%20YANIXX%20STORE" 
       target="_blank" 
       class="whatsapp-float"
       title="Contactez-nous sur WhatsApp">
        <i class="fa fa-whatsapp"></i>
    </a>

    <!-- Assistant Virtuel Flottant -->
    <div id="chatbot-toggle" class="chatbot-toggle" onclick="toggleChat()">
        <i class="fa fa-comments"></i>
    </div>

    <div id="chatbot-container" class="chatbot-float">
        <div class="chatbot-header">
            <div class="chatbot-avatar"><i class="fa fa-robot"></i></div>
            <div class="chatbot-info">
                <strong>YANIXX Assistant</strong>
                <small>En ligne</small>
            </div>
            <button class="chatbot-close" onclick="toggleChat()">×</button>
        </div>
        <div class="chatbot-body" id="chat-messages">
            <div class="bot-message">Bonjour ! Je suis votre assistant YANIXX. Comment puis-je vous aider ?</div>
        </div>
        <div class="chatbot-footer">
            <input type="text" id="chat-input" placeholder="Tapez votre message..." autocomplete="off">
            <button onclick="sendMessage()"><i class="fa fa-paper-plane"></i></button>
        </div>
    </div>

    <!-- Styles -->
    <style>
        .whatsapp-float {
            position: fixed; bottom: 30px; right: 30px; width: 60px; height: 60px;
            background: #25D366; color: white; border-radius: 50%; text-align: center;
            font-size: 30px; box-shadow: 0 4px 12px rgba(0,0,0,0.3); z-index: 9997;
            display: flex; align-items: center; justify-content: center;
            transition: all 0.3s ease; animation: pulse 2s infinite;
        }
        .whatsapp-float:hover { background: #128C7E; transform: scale(1.1); color: white; }
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(37, 211, 102, 0.7); }
            70% { box-shadow: 0 0 0 15px rgba(37, 211, 102, 0); }
            100% { box-shadow: 0 0 0 0 rgba(37, 211, 102, 0); }
        }

        .chatbot-toggle {
            position: fixed; bottom: 100px; right: 30px; width: 60px; height: 60px;
            background: #1e3a8a; color: white; border-radius: 50%; font-size: 28px;
            display: flex; align-items: center; justify-content: center; cursor: pointer;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3); z-index: 9999; transition: all 0.3s ease;
        }
        .chatbot-toggle:hover { background: #1e40af; transform: scale(1.1); }

        .chatbot-float {
            position: fixed; bottom: 170px; right: 20px; width: 340px; height: 480px;
            background: white; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            z-index: 9998; display: none; flex-direction: column; font-family: 'Nunito Sans', sans-serif;
            overflow: hidden;
        }
        .chatbot-header { 
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%); 
            color: white; padding: 12px 15px; display: flex; align-items: center; 
            justify-content: space-between; box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .chatbot-avatar { 
            width: 40px; height: 40px; background: white; border-radius: 50%; 
            display: flex; align-items: center; justify-content: center; 
            color: #1e3a8a; font-size: 20px; 
        }
        .chatbot-info { flex: 1; margin-left: 10px; }
        .chatbot-info strong { display: block; font-size: 14px; }
        .chatbot-info small { font-size: 11px; opacity: 0.9; }
        .chatbot-close { 
            background: rgba(255,255,255,0.2); border: none; color: white; 
            font-size: 20px; cursor: pointer; width: 30px; height: 30px; 
            border-radius: 50%; display: flex; align-items: center; 
            justify-content: center; transition: all 0.3s;
        }
        .chatbot-close:hover { background: rgba(255,255,255,0.3); }
        .chatbot-body { 
            flex: 1; padding: 15px; overflow-y: auto; background: #f8f9fa; 
            display: flex; flex-direction: column; gap: 10px;
        }
        .user-message, .bot-message { 
            max-width: 80%; padding: 10px 14px; border-radius: 18px; 
            font-size: 14px; line-height: 1.4; word-wrap: break-word;
            animation: slideIn 0.3s ease;
        }
        .user-message { 
            background: #1e3a8a; color: white; margin-left: auto; 
            border-bottom-right-radius: 4px; 
        }
        .bot-message { 
            background: white; color: #333; border: 1px solid #e0e0e0; 
            margin-right: auto; border-bottom-left-radius: 4px; 
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }
        .chatbot-footer { 
            padding: 12px; background: white; border-top: 1px solid #eee; 
            display: flex; gap: 8px; 
        }
        .chatbot-footer input { 
            flex: 1; padding: 10px 14px; border: 1px solid #ddd; 
            border-radius: 25px; font-size: 14px; outline: none; 
            transition: border 0.3s;
        }
        .chatbot-footer input:focus { border-color: #1e3a8a; }
        .chatbot-footer button { 
            width: 40px; height: 40px; background: #1e3a8a; color: white; 
            border: none; border-radius: 50%; cursor: pointer; 
            display: flex; align-items: center; justify-content: center; 
            transition: all 0.3s;
        }
        .chatbot-footer button:hover { background: #1e40af; transform: scale(1.05); }
        .chatbot-footer button:disabled { opacity: 0.6; cursor: not-allowed; }

        /* Indicateur de frappe */
        .typing-indicator {
            display: flex; gap: 4px; padding: 10px 14px !important;
        }
        .typing-indicator span {
            width: 8px; height: 8px; border-radius: 50%; background: #999;
            animation: typing 1.4s infinite;
        }
        .typing-indicator span:nth-child(2) { animation-delay: 0.2s; }
        .typing-indicator span:nth-child(3) { animation-delay: 0.4s; }
        @keyframes typing {
            0%, 60%, 100% { transform: translateY(0); opacity: 0.7; }
            30% { transform: translateY(-10px); opacity: 1; }
        }

        /* Amélioration du scroll */
        .chatbot-body::-webkit-scrollbar { width: 6px; }
        .chatbot-body::-webkit-scrollbar-track { background: #f1f1f1; }
        .chatbot-body::-webkit-scrollbar-thumb { background: #888; border-radius: 3px; }
        .chatbot-body::-webkit-scrollbar-thumb:hover { background: #555; }

        /* Animation d'apparition */
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 768px) {
            .chatbot-float { width: 300px; height: 420px; bottom: 90px; right: 15px; }
            .chatbot-toggle { bottom: 80px; right: 20px; width: 50px; height: 50px; font-size: 24px; }
            .whatsapp-float { bottom: 20px; right: 20px; width: 50px; height: 50px; font-size: 25px; }
        }
    </style>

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

    <!-- Chatbot Script -->
    <script>
        function toggleChat() {
            const chat = document.getElementById('chatbot-container');
            const toggle = document.getElementById('chatbot-toggle');
            if (chat.style.display === 'flex') {
                chat.style.display = 'none';
                toggle.style.display = 'flex';
            } else {
                chat.style.display = 'flex';
                toggle.style.display = 'none';
            }
        }

        function addMessage(message, isUser = false) {
            const chat = document.getElementById('chat-messages');
            const msgClass = isUser ? 'user-message' : 'bot-message';
            const msgDiv = document.createElement('div');
            msgDiv.className = msgClass;
            msgDiv.textContent = message;
            chat.appendChild(msgDiv);
            chat.scrollTop = chat.scrollHeight;
        }

        function showTypingIndicator() {
            const chat = document.getElementById('chat-messages');
            const typingDiv = document.createElement('div');
            typingDiv.className = 'bot-message typing-indicator';
            typingDiv.id = 'typing';
            typingDiv.innerHTML = '<span></span><span></span><span></span>';
            chat.appendChild(typingDiv);
            chat.scrollTop = chat.scrollHeight;
        }

        function removeTypingIndicator() {
            const typing = document.getElementById('typing');
            if (typing) typing.remove();
        }

        function sendMessage() {
            const input = document.getElementById('chat-input');
            const msg = input.value.trim();
            
            if (!msg) return;

            // Afficher le message de l'utilisateur
            addMessage(msg, true);
            input.value = '';
            
            // Désactiver le bouton d'envoi
            const sendBtn = document.querySelector('.chatbot-footer button');
            sendBtn.disabled = true;
            
            // Afficher l'indicateur de frappe
            showTypingIndicator();

            // Envoyer la requête
            fetch('chatbot.php', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/x-www-form-urlencoded' 
                },
                body: 'message=' + encodeURIComponent(msg)
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Erreur réseau: ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                removeTypingIndicator();
                sendBtn.disabled = false;
                
                if (data.success && data.reply) {
                    addMessage(data.reply);
                } else {
                    addMessage('❌ ' + (data.error || 'Erreur inconnue'));
                }
            })
            .catch(error => {
                removeTypingIndicator();
                sendBtn.disabled = false;
                addMessage('❌ Erreur de connexion. Veuillez réessayer.');
                console.error('Erreur:', error);
            });
        }

        // Gérer la touche Entrée
        document.getElementById('chat-input').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                sendMessage();
            }
        });

        // Message de bienvenue personnalisé au chargement
        window.addEventListener('load', function() {
            setTimeout(() => {
                const welcomeMessages = [
                    "👋 Bienvenue sur YANIXX STORE!",
                    "Je peux vous aider avec:",
                    "• Informations sur nos produits",
                    "• État de votre commande",
                    "• Politique de retour et livraison",
                    "• Questions générales"
                ];
                
                const chat = document.getElementById('chat-messages');
                welcomeMessages.forEach((msg, index) => {
                    setTimeout(() => {
                        addMessage(msg);
                    }, index * 500);
                });
            }, 1500);
        });
    </script>
</body>
</html>