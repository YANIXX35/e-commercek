<?php
session_start();

// Redirect to dashboard if already logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    header("Location: dashboard.php");
    exit;
}

// Inclusion des fichiers nécessaires
require_once 'config.php';
require_once 'sendmail.php';

// Générer un CAPTCHA mathématique simple
if (!isset($_SESSION['captcha_num1']) || !isset($_SESSION['captcha_num2'])) {
    $_SESSION['captcha_num1'] = rand(1, 10);
    $_SESSION['captcha_num2'] = rand(1, 10);
}

$error = null;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $captcha_response = trim($_POST['captcha_response'] ?? '');
    
    // Vérifier le CAPTCHA d'abord
    $captcha_answer = $_SESSION['captcha_num1'] + $_SESSION['captcha_num2'];
    
    if (empty($email) || empty($password)) {
        $error = "Veuillez remplir tous les champs.";
        // Régénérer le CAPTCHA
        $_SESSION['captcha_num1'] = rand(1, 10);
        $_SESSION['captcha_num2'] = rand(1, 10);
    } elseif (empty($captcha_response) || $captcha_response != $captcha_answer) {
        $error = "La réponse au CAPTCHA est incorrecte. Veuillez réessayer.";
        // Régénérer le CAPTCHA
        $_SESSION['captcha_num1'] = rand(1, 10);
        $_SESSION['captcha_num2'] = rand(1, 10);
    } else {
        try {
            // Vérification dans la base de données
            $stmt = $pdo->prepare("SELECT user_id, username, email, password, role FROM users WHERE email = :email OR username = :email");
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['loggedin'] = true;
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                // Régénérer le CAPTCHA pour la prochaine connexion
                $_SESSION['captcha_num1'] = rand(1, 10);
                $_SESSION['captcha_num2'] = rand(1, 10);
                
                // Envoi de l'email de confirmation
                $subject = "Confirmation de Connexion";
                $loginDate = date('F j, Y, g:i a');
                $body = "<h2>Bienvenue de retour, {$user['username']} !</h2>
                    <p>Vous vous êtes connecté avec succès le {$loginDate} GMT.</p>
                    <p>Cliquez <a href='http://localhost/dashboard.php'>ici</a> pour accéder à votre tableau de bord.</p>
                    <p>Cordialement,<br>Équipe Male-Fashion</p>";
                $result = sendMail($user['email'], $user['username'], $subject, $body);

                // Redirection après connexion
                if (isset($_SESSION['redirect_after_login'])) {
                    $redirect = $_SESSION['redirect_after_login'];
                    unset($_SESSION['redirect_after_login']);
                    header("Location: " . $redirect);
                    exit;
                }
                
                // Redirect to appropriate dashboard based on role
                $message = $result['success'] 
                    ? "Connexion réussie ! Veuillez vérifier votre email pour confirmation."
                    : "Connexion réussie, mais l'envoi de l'email a échoué : " . $result['error'];
                
                if ($user['role'] === 'admin') {
                    header("Location: admin_dashboard.php?message=" . urlencode($message));
                } else {
                    header("Location: user_dashboard.php?message=" . urlencode($message));
                }
                exit;
            } else {
                $error = "YK - Email ou mot de passe invalide. Veuillez vérifier vos identifiants.";
                // Régénérer le CAPTCHA
                $_SESSION['captcha_num1'] = rand(1, 10);
                $_SESSION['captcha_num2'] = rand(1, 10);
            }
        } catch (PDOException $e) {
            $error = "Erreur lors de la connexion : " . $e->getMessage();
            // Régénérer le CAPTCHA
            $_SESSION['captcha_num1'] = rand(1, 10);
            $_SESSION['captcha_num2'] = rand(1, 10);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="description" content="Male_Fashion Template">
    <meta name="keywords" content="Male_Fashion, unica, creative, html">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Male-Fashion | Connexion</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <link rel="stylesheet" href="css/elegant-icons.css">
    <link rel="stylesheet" href="css/magnific-popup.css">
    <link rel="stylesheet" href="css/nice-select.css">
    <link rel="stylesheet" href="css/owl.carousel.min.css">
    <link rel="stylesheet" href="css/slicknav.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .login-section { min-height: 100vh; display: flex; align-items: center; justify-content: center; background-color: #f5f5f5; padding: 20px; }
        .login-box { background: #fff; padding: 40px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); width: 100%; max-width: 400px; text-align: center; }
        .login-box h2 { margin-bottom: 20px; color: #333; }
        .login-box input[type="text"], .login-box input[type="password"], .login-box input[type="number"] { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px; }
        .captcha-container { display: flex; align-items: center; gap: 10px; margin: 15px 0; }
        .captcha-question { font-size: 18px; font-weight: 600; color: #333; background: #f0f0f0; padding: 10px 15px; border-radius: 5px; min-width: 100px; text-align: center; }
        .captcha-input { flex: 1; }
        .login-box .checkbox { text-align: left; margin: 10px 0; }
        .login-box .forgot-password { text-align: right; margin-bottom: 20px; font-size: 14px; }
        .login-box button { width: 100%; padding: 10px; background-color: #e7ab3c; border: none; border-radius: 5px; color: #fff; font-size: 16px; cursor: pointer; }
        .login-box button:hover { background-color: #d99a2e; }
        .error { color: red; font-size: 14px; margin-top: 10px; }
        .success { color: green; font-size: 14px; margin-top: 10px; }
    </style>
</head>
<body>
    <div id="preloder"><div class="loader"></div></div>
    <div class="offcanvas-menu-overlay"></div>
    <div class="offcanvas-menu-wrapper">
        <div class="offcanvas__option">
            <div class="offcanvas__links"><a href="login.php">Se connecter</a><a href="faq.php">FAQs</a></div>
            <div class="offcanvas__top__hover"><span>USD <i class="arrow_carrot-down"></i></span><ul><li>USD</li><li>EUR</li><li>USD</li></ul></div>
        </div>
        <div class="offcanvas__nav__option">
            <a href="#" class="search-switch"><img src="img/icon/search.png" alt=""></a>
            <a href="wishlist.php"><img src="img/icon/heart.png" alt=""></a>
            <a href="cart.php"><img src="img/icon/cart.png" alt=""><span>0</span></a>
            <div class="price">$0.00</div>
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
                            <div class="header__top__links"><a href="login.php">Se connecter</a><a href="faq.php">FAQs</a></div>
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
                        <a href="cart.php"><img src="img/icon/cart.png" alt=""><span>0</span></a>
                        <div class="price">$0.00</div>
                    </div>
                </div>
            </div>
            <div class="canvas__open"><i class="fa fa-bars"></i></div>
        </div>
    </header>
    <section class="login-section">
        <div class="login-box">
            <h2>Connexion</h2>
            <?php if (isset($error)): ?><p class="error"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
            <?php if (isset($_GET['message'])): ?>
                <div style="padding: 15px; background: #fef3c7; color: #92400e; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #f59e0b;">
                    <i class="fa fa-info-circle"></i> <?php echo htmlspecialchars($_GET['message']); ?>
                </div>
            <?php endif; ?>
            <form action="login.php" method="post">
                <input type="text" name="email" placeholder="Email ou Nom d'utilisateur" required>
                <input type="password" name="password" placeholder="Mot de passe" required>
                
                <div class="captcha-container">
                    <div class="captcha-question"><?php echo $_SESSION['captcha_num1'] . ' + ' . $_SESSION['captcha_num2'] . ' ='; ?></div>
                    <input type="number" name="captcha_response" class="captcha-input" placeholder="Réponse" required>
                </div>
                
                <div class="checkbox"><label><input type="checkbox" name="remember"> Se souvenir de moi</label></div>
                <a href="forgot_password.php" class="forgot-password">Mot de passe oublié ?</a>
                <button type="submit">Se connecter</button>
            </form>
            <p>Pas de compte ? <a href="register.php">Inscrivez-vous</a></p>
        </div>
    </section>
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="footer__about">
                        <div class="footer__logo"><a href="index.php"><img src="img/footer-logo.png" alt=""></a></div>
                        <p>Le client est au cœur de notre modèle commercial unique, qui inclut la conception.</p>
                        <a href="#"><img src="img/payment.png" alt=""></a>
                    </div>
                </div>
                <div class="col-lg-2 offset-lg-1 col-md-3 col-sm-6">
                    <div class="footer__widget">
                        <h6>Achats</h6>
                        <ul><li><a href="shop.php">Boutique de vêtements</a></li><li><a href="shop.php">Chaussures tendance</a></li><li><a href="shop.php">Accessoires</a></li><li><a href="shop.php">Soldes</a></li></ul>
                    </div>
                </div>
                <div class="col-lg-2 col-md-3 col-sm-6">
                    <div class="footer__widget">
                        <h6>Achats</h6>
                        <ul><li><a href="contact.php">Contactez-nous</a></li><li><a href="payment.php">Méthodes de paiement</a></li><li><a href="delivery.php">Livraison</a></li><li><a href="returns.php">Retours & Échanges</a></li></ul>
                    </div>
                </div>
                <div class="col-lg-3 offset-lg-1 col-md-6 col-sm-6">
                    <div class="footer__widget">
                        <h6>Newsletter</h6>
                        <div class="footer__newslatter">
                            <p>Soyez le premier à connaître les nouvelles arrivages, lookbooks, soldes & promos !</p>
                            <form action="subscribe.php" method="post">
                                <input type="email" name="email" placeholder="Votre email" required>
                                <button type="submit"><span class="icon_mail_alt"></span></button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-12 text-center">
                    <div class="footer__copyright__text">
                        <p>Copyright &copy; <?php echo date('Y'); ?> Tous droits réservés | Ce modèle est créé avec <i class="fa fa-heart-o" aria-hidden="true"></i> par <a href="https://colorlib.com" target="_blank">Colorlib</a></p>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    <div class="search-model">
        <div class="h-100 d-flex align-items-center justify-content-center">
            <div class="search-close-switch">+</div>
            <form class="search-model-form" action="search.php" method="get">
                <input type="text" id="search-input" name="query" placeholder="Rechercher ici.....">
            </form>
        </div>
    </div>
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