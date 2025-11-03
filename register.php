<?php
session_start();

// Inclusion des fichiers nécessaires
require_once 'config.php';
require_once 'sendmail.php';

// Vérification de l'inscription
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    if ($password !== $confirm_password) {
        $error = "Les mots de passe ne correspondent pas.";
    } elseif (empty($email) || empty($username) || empty($password)) {
        $error = "Tous les champs sont requis.";
    } else {
        try {
            // Vérifier si l'email existe déjà
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
            $stmt->execute(['email' => $email]);
            if ($stmt->fetch()) {
                $error = "Cet email est déjà utilisé.";
            } else {
                // Hacher le mot de passe
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // Insérer l'utilisateur dans la base de données
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (:username, :email, :password, 'user')");
                $stmt->execute([
                    'username' => $username,
                    'email' => $email,
                    'password' => $hashed_password
                ]);

                // Envoi de l'email de confirmation
                $subject = "Confirmation de Création de Compte";
                $body = "
                    <h2>Bienvenue sur Male-Fashion, {$username} !</h2>
                    <p>Votre compte a été créé avec succès le " . date('F j, Y, g:i a') . " GMT.</p>
                    <p>Veuillez vous connecter avec votre email ({$email}) et votre mot de passe pour accéder à votre tableau de bord.</p>
                    <p>Cliquez <a href='http://localhost/login.php'>ici</a> pour vous connecter.</p>
                    <p>Cordialement,<br>Équipe Male-Fashion</p>
                ";
                $result = sendMail($email, $username, $subject, $body);

                if ($result['success']) {
                    header("Location: login.php?message=" . urlencode("Compte créé avec succès ! Veuillez vous connecter avec vos identifiants."));
                } else {
                    header("Location: login.php?message=" . urlencode("Compte créé, mais l'envoi de l'email a échoué : " . $result['error']));
                }
                exit;
            }
        } catch (PDOException $e) {
            $error = "Erreur lors de l'inscription : " . $e->getMessage();
        }
    }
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
    <title>Male-Fashion | Inscription</title>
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
        .register-section { min-height: 100vh; display: flex; align-items: center; justify-content: center; background-color: #f5f5f5; padding: 20px; }
        .register-box { background: #fff; padding: 40px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); width: 100%; max-width: 400px; text-align: center; }
        .register-box h2 { margin-bottom: 20px; color: #333; }
        .register-box input[type="text"], .register-box input[type="email"], .register-box input[type="password"] { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ddd; border-radius: 5px; }
        .register-box button { width: 100%; padding: 10px; background-color: #e7ab3c; border: none; border-radius: 5px; color: #fff; font-size: 16px; cursor: pointer; }
        .register-box button:hover { background-color: #d99a2e; }
        .error { color: red; font-size: 14px; margin-top: 10px; }
        .success { color: green; font-size: 14px; margin-top: 10px; }
        .register-links { margin-top: 20px; font-size: 14px; }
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
                <div class="col-lg-3 col-md-3"><div class="header__logo"><a href="login.php"><img src="img/logo.png" alt=""></a></div></div>
                <div class="col-lg-6 col-md-6">
                    <nav class="header__menu mobile-menu">
                        <ul>
                            <li class="active"><a href="login.php">Accueil</a></li>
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
    <section class="register-section">
        <div class="register-box">
            <h2>Inscription</h2>
            <?php if (isset($error)): ?><p class="error"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
            <?php if (isset($_GET['message'])): ?><p class="success"><?php echo htmlspecialchars($_GET['message']); ?></p><?php endif; ?>
            <form action="register.php" method="post">
                <input type="email" name="email" placeholder="Email" required>
                <input type="text" name="username" placeholder="Nom d'utilisateur" required>
                <input type="password" name="password" placeholder="Mot de passe" required>
                <input type="password" name="confirm_password" placeholder="Confirmer le mot de passe" required>
                <button type="submit">S'inscrire</button>
            </form>
            <div class="register-links">
                <p>Déjà un compte ? <a href="login.php">Connectez-vous</a></p>
                <p><a href="terms.php">Conditions & Termes</a></p>
            </div>
        </div>
    </section>
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="footer__about">
                        <div class="footer__logo"><a href="login.php"><img src="img/footer-logo.png" alt=""></a></div>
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