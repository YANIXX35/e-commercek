<?php
ob_start();
require_once 'config.php';

session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Rediriger vers le dashboard approprié selon le rôle
if ($_SESSION['role'] === 'admin') {
    header("Location: admin_dashboard.php");
    exit();
} else {
    header("Location: user_dashboard.php");
    exit();
}

// Gérer l'absence de clés dans la session
$userRole = $_SESSION['role'] ?? 'admin'; // Forcer admin pour ce contexte
$userName = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin inconnu';
date_default_timezone_set('GMT');
$dateTime = date('H:i A \o\n l, F j, Y', time());

global $pdo;
try {
    if (!$pdo) {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    // Métriques d'aperçu
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $userCount = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE deleted = 0");
    $productCount = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'");
    $pendingOrderCount = $stmt->fetchColumn();

    // Revenu total (optionnel, basé sur un champ price dans products si disponible)
    $stmt = $pdo->query("SELECT SUM(price) as total_revenue FROM products WHERE deleted = 0");
    $totalRevenue = $stmt->fetchColumn() ?: 0;

    // Gestion des utilisateurs
    $stmt = $pdo->query("SELECT user_id, username, email, role, is_active FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Gestion des commandes
    $stmt = $pdo->query("SELECT order_id, user_id, status, created_at FROM orders");
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Produits par catégorie pour le graphique
    $stmt = $pdo->query("SELECT c.name, COUNT(p.product_id) as count 
                        FROM categories c 
                        LEFT JOIN products p ON c.category_id = p.category_id 
                        WHERE p.deleted = 0 
                        GROUP BY c.category_id");
    $productByCategory = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Gestion des actions
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        if (isset($_POST['toggle_user'])) {
            $userIdToToggle = $_POST['user_id'];
            $stmt = $pdo->prepare("UPDATE users SET is_active = NOT is_active, updated_at = NOW() WHERE user_id = ?");
            $stmt->execute([$userIdToToggle]);
            header("Location: dashboard.php?message=Statut utilisateur mis à jour");
            exit;
        }
    }

} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>Tableau de Bord Admin - Male-Fashion</title>
    <meta name="description" content="Tableau de bord pour administrer les utilisateurs, produits et commandes.">
    <meta name="keywords" content="tableau de bord, admin, gestion utilisateurs, produits, commandes">

    <link href="assets/img/favicon.png" rel="icon">
    <link href="assets/img/apple-touch-icon.png" rel="apple-touch-icon">

    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <link rel="stylesheet" href="css/elegant-icons.css">
    <link rel="stylesheet" href="css/magnific-popup.css">
    <link rel="stylesheet" href="css/nice-select.css">
    <link rel="stylesheet" href="css/owl.carousel.min.css">
    <link rel="stylesheet" href="css/slicknav.min.css">
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Nunito Sans', sans-serif;
            margin: 0;
            padding: 0;
            transition: all 0.3s ease;
        }
        .sidebar {
            width: 250px;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            background-color: #1e3a8a;
            color: white;
            padding-top: 20px;
            z-index: 1000;
            transition: transform 0.3s ease;
        }
        .sidebar a {
            color: white;
            padding: 10px 15px;
            display: flex;
            align-items: center;
            text-decoration: none;
            gap: 10px;
            transition: background-color 0.3s ease;
        }
        .sidebar a:hover {
            background-color: #2a5098;
        }
        .content {
            margin-left: 250px;
            padding: 20px;
            transition: margin-left 0.3s ease;
        }
        .dashboard-header {
            margin-bottom: 20px;
        }
        .card {
            background-color: white;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            height: 150px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .card i {
            font-size: 24px;
            margin-bottom: 10px;
        }
        .card-title {
            margin: 0;
            font-size: 16px;
            color: #333;
        }
        .card-text {
            margin: 0;
            font-size: 20px;
            font-weight: 600;
            color: #1e3a8a;
        }
        .chart-container {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-top: 20px;
        }
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-250px);
            }
            .content {
                margin-left: 0;
            }
            .card {
                height: auto;
                min-height: 150px;
            }
            .card .btn {
                width: 100%;
                margin-left: 0;
                margin-right: 0;
            }
        }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .form-group { margin-bottom: 1rem; }
        .hidden { display: none; }
        .success { color: green; font-size: 14px; margin-bottom: 10px; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h4 class="text-center">Menu Admin</h4>
        <a href="dashboard.php"><i class="fa fa-home"></i> Accueil</a>
        <a href="Blog.php"><i class="fa fa-Blog"></i> Blog</a>
        <a href="formulaire.php"><i class="fa fa-newspaper-o"></i> Ajouter un Blog</a>
        <a href="shop.php"><i class="fa fa-shopping-bag"></i> Boutique</a>
        <a href="user_management.php?section=gestion-users"><i class="fa fa-users"></i> Gestion des Utilisateurs</a>
        <a href="gestion.php?section=gestion-produits"><i class="fa fa-shopping-cart"></i> Gestion Produits</a>
        <a href="gestion.php?section=gestion-commandes"><i class="fa fa-truck"></i> Gestion Commandes</a>
        <a href="gestion.php?section=parametres"><i class="fa fa-cog"></i> Paramètres</a>
        <a href="statistics_dashboard.php"><i class="fa fa-bar-chart"></i> Statistiques</a>
        <a href="logout.php"><i class="fa fa-sign-out"></i> Déconnexion</a>
    </div>

    <div class="content">
        <div class="dashboard-header">
            <h2 class="text-blue">Tableau de Bord Admin - <?php echo htmlspecialchars($userName); ?></h2>
            <p class="text-muted">Dernière mise à jour: <?php echo $dateTime; ?></p>
        </div>

        <?php if (isset($_GET['message'])): ?>
            <p class="success"><?php echo htmlspecialchars($_GET['message']); ?></p>
        <?php endif; ?>

        <!-- Vue d'ensemble -->
        <div class="row mb-4">
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card">
                    <i class="fa fa-users"></i>
                    <h4 class="card-title">Utilisateurs</h4>
                    <p class="card-text"><?php echo number_format($userCount); ?></p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card">
                    <i class="fa fa-shopping-bag"></i>
                    <h4 class="card-title">Produits</h4>
                    <p class="card-text"><?php echo number_format($productCount); ?></p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card">
                    <i class="fa fa-clock-o"></i>
                    <h4 class="card-title">Commandes en Attente</h4>
                    <p class="card-text"><?php echo number_format($pendingOrderCount); ?></p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card">
                    <i class="fa fa-money"></i>
                    <h4 class="card-title">Revenu Total</h4>
                    <p class="card-text"><?php echo number_format($totalRevenue, 2); ?> €</p>
                </div>
            </div>
        </div>

       

    <script src="js/jquery-3.3.1.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script>
        // Initialisation du graphique
        const ctx = document.getElementById('productChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: [<?php echo implode(',', array_map(function($cat) { return "'" . addslashes($cat['name']) . "'"; }, $productByCategory)); ?>],
                datasets: [{
                    label: 'Nombre de Produits par Catégorie',
                    data: [<?php echo implode(',', array_map(function($cat) { return $cat['count']; }, $productByCategory)); ?>],
                    backgroundColor: '#e7ab3c',
                    borderColor: '#d99a2e',
                    borderWidth: 1
                }]
            },
            options: {
                scales: {
                    y: { beginAtZero: true, title: { display: true, text: 'Nombre de Produits' } },
                    x: { title: { display: true, text: 'Catégories' } }
                },
                plugins: { legend: { display: false } }
            }
        });
    </script>
</body>
</html>
<?php
ob_end_flush();
?>