<?php
session_start();
require_once 'config.php';

// Vérifier si l'utilisateur est connecté et est admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$userName = $_SESSION['username'] ?? 'Admin';
date_default_timezone_set('Africa/Abidjan');
$dateTime = date('d/m/Y H:i', time());

global $pdo;
try {
    if (!$pdo) {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    // Statistiques globales
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $userCount = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE deleted = 0");
    $productCount = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'");
    $pendingOrderCount = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM orders");
    $totalOrderCount = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT SUM(total_amount) as total_revenue FROM orders WHERE status IN ('paid', 'shipped', 'delivered')");
    $totalRevenue = $stmt->fetchColumn() ?: 0;
    
    // Statistiques blog
    $stmt = $pdo->query("SELECT COUNT(*) FROM blog_posts WHERE status = 'published'");
    $blogPostCount = $stmt->fetchColumn() ?: 0;

    $stmt = $pdo->query("SELECT COUNT(*) FROM categories");
    $categoryCount = $stmt->fetchColumn();

    // Dernières commandes
    $stmt = $pdo->query("SELECT o.order_id, o.status, o.total_amount, o.created_at, u.username 
                         FROM orders o 
                         LEFT JOIN users u ON o.user_id = u.user_id 
                         ORDER BY o.created_at DESC LIMIT 10");
    $recentOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Produits les plus vendus
    $stmt = $pdo->query("SELECT p.name, COUNT(oi.product_id) as sales_count 
                         FROM order_items oi 
                         JOIN products p ON oi.product_id = p.product_id 
                         GROUP BY oi.product_id 
                         ORDER BY sales_count DESC LIMIT 5");
    $topProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Nouveaux utilisateurs (derniers 7 jours)
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $newUsersWeek = $stmt->fetchColumn();

    // Produits par catégorie pour le graphique
    $stmt = $pdo->query("SELECT c.name, COUNT(p.product_id) as count 
                        FROM categories c 
                        LEFT JOIN products p ON c.category_id = p.category_id 
                        WHERE p.deleted = 0 
                        GROUP BY c.category_id");
    $productByCategory = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>Tableau de Bord Admin - YANIXX STORE</title>
    <meta name="description" content="Tableau de bord administrateur pour gérer la boutique.">
    
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <link rel="stylesheet" href="css/elegant-icons.css">
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <style>
        body {
            background-color: #f0f2f5;
            font-family: 'Nunito Sans', sans-serif;
            margin: 0;
            padding: 0;
        }
        .sidebar {
            width: 280px;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            background: linear-gradient(180deg, #1e3a8a 0%, #1e40af 100%);
            color: white;
            padding-top: 20px;
            z-index: 1000;
            box-shadow: 4px 0 15px rgba(0,0,0,0.2);
            overflow-y: auto;
        }
        .sidebar-header {
            text-align: center;
            padding: 20px;
            border-bottom: 2px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }
        .sidebar-header h3 {
            margin: 0;
            font-weight: 800;
            font-size: 24px;
        }
        .sidebar-header p {
            margin: 5px 0 0 0;
            font-size: 14px;
            opacity: 0.8;
        }
        .sidebar a {
            color: white;
            padding: 15px 20px;
            display: flex;
            align-items: center;
            text-decoration: none;
            gap: 15px;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        .sidebar a:hover {
            background-color: rgba(255,255,255,0.1);
            border-left-color: #e7ab3c;
            padding-left: 25px;
        }
        .sidebar a i {
            font-size: 18px;
            width: 25px;
        }
        .content {
            margin-left: 280px;
            padding: 30px;
            min-height: 100vh;
        }
        .dashboard-header {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .dashboard-header h1 {
            color: #1e3a8a;
            margin: 0 0 10px 0;
            font-weight: 800;
        }
        .dashboard-header p {
            color: #6b7280;
            margin: 0;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }
        .stat-card i {
            font-size: 40px;
            margin-bottom: 15px;
            color: #1e3a8a;
        }
        .stat-card h3 {
            font-size: 36px;
            font-weight: 700;
            color: #1f2937;
            margin: 10px 0;
        }
        .stat-card p {
            color: #6b7280;
            margin: 0;
            font-size: 14px;
            font-weight: 600;
        }
        .content-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }
        .content-section h2 {
            color: #1e3a8a;
            font-weight: 700;
            margin-bottom: 20px;
            border-bottom: 3px solid #1e3a8a;
            padding-bottom: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        th {
            background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%);
            color: white;
            font-weight: 600;
        }
        .badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-pending {
            background: #fef3c7;
            color: #92400e;
        }
        .badge-completed {
            background: #d1fae5;
            color: #065f46;
        }
        .badge-cancelled {
            background: #fee2e2;
            color: #991b1b;
        }
        .chart-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }
        .success-message {
            background: #d1fae5;
            color: #065f46;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-280px);
            }
            .content {
                margin-left: 0;
                padding: 15px;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <h3>🛡️ ADMIN PANEL</h3>
            <p><?php echo htmlspecialchars($userName); ?></p>
        </div>
        <a href="admin_dashboard.php"><i class="fa fa-dashboard"></i> Tableau de Bord</a>
        <a href="user_management.php?section=gestion-users"><i class="fa fa-users"></i> Gestion Utilisateurs</a>
        <a href="gestion.php?section=gestion-produits"><i class="fa fa-shopping-cart"></i> Gestion Produits</a>
        <a href="gestion.php?section=gestion-commandes"><i class="fa fa-truck"></i> Gestion Commandes</a>
        <a href="shop.php"><i class="fa fa-shopping-bag"></i> Voir la Boutique</a>
        <a href="blog.php"><i class="fa fa-newspaper-o"></i> Blog</a>
        <a href="formulaire.php"><i class="fa fa-pencil"></i> Ajouter un Blog</a>
        <a href="contact.php"><i class="fa fa-envelope"></i> Messages</a>
        <a href="logout.php"><i class="fa fa-sign-out"></i> Déconnexion</a>
    </div>

    <div class="content">
        <div class="dashboard-header">
            <h1>🎯 Tableau de Bord Administrateur</h1>
            <p>Dernière mise à jour: <?php echo $dateTime; ?></p>
        </div>

        <?php if (isset($_GET['message'])): ?>
            <div class="success-message"><?php echo htmlspecialchars($_GET['message']); ?></div>
        <?php endif; ?>

        <!-- Statistiques principales -->
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fa fa-users"></i>
                <h3><?php echo number_format($userCount); ?></h3>
                <p>UTILISATEURS TOTAUX</p>
            </div>
            <div class="stat-card">
                <i class="fa fa-shopping-bag"></i>
                <h3><?php echo number_format($productCount); ?></h3>
                <p>PRODUITS ACTIFS</p>
            </div>
            <div class="stat-card">
                <i class="fa fa-shopping-cart"></i>
                <h3><?php echo number_format($totalOrderCount); ?></h3>
                <p>COMMANDES TOTALES</p>
            </div>
            <div class="stat-card">
                <i class="fa fa-clock-o"></i>
                <h3><?php echo number_format($pendingOrderCount); ?></h3>
                <p>COMMANDES EN ATTENTE</p>
            </div>
            <div class="stat-card">
                <i class="fa fa-money"></i>
                <h3><?php echo number_format($totalRevenue, 2); ?> €</h3>
                <p>REVENU TOTAL</p>
            </div>
            <div class="stat-card">
                <i class="fa fa-tags"></i>
                <h3><?php echo number_format($categoryCount); ?></h3>
                <p>CATÉGORIES</p>
            </div>
            <div class="stat-card">
                <i class="fa fa-user-plus"></i>
                <h3><?php echo number_format($newUsersWeek); ?></h3>
                <p>NOUVEAUX (7 JOURS)</p>
            </div>
            <div class="stat-card">
                <i class="fa fa-line-chart"></i>
                <h3><?php echo $totalOrderCount > 0 ? number_format(($totalRevenue / $totalOrderCount), 2) : '0.00'; ?> €</h3>
                <p>PANIER MOYEN</p>
            </div>
        </div>

        <!-- Graphique des produits par catégorie -->
        <div class="chart-container">
            <h2 style="color: #1e3a8a; font-weight: 700; margin-bottom: 20px;">📊 Répartition des Produits par Catégorie</h2>
            <canvas id="productChart"></canvas>
        </div>

        <!-- Commandes récentes -->
        <div class="content-section">
            <h2><i class="fa fa-list"></i> Commandes Récentes</h2>
            <?php if (empty($recentOrders)): ?>
                <p>Aucune commande pour le moment.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>N° Commande</th>
                            <th>Client</th>
                            <th>Date</th>
                            <th>Montant</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td>#<?php echo str_pad($order['order_id'], 6, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo htmlspecialchars($order['username'] ?? 'Inconnu'); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></td>
                                <td><?php echo number_format($order['total_amount'] ?? 0, 2); ?> €</td>
                                <td>
                                    <?php
                                    $statusClass = 'badge-pending';
                                    $statusText = 'En attente';
                                    if ($order['status'] === 'completed') {
                                        $statusClass = 'badge-completed';
                                        $statusText = 'Complétée';
                                    } elseif ($order['status'] === 'cancelled') {
                                        $statusClass = 'badge-cancelled';
                                        $statusText = 'Annulée';
                                    }
                                    ?>
                                    <span class="badge <?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Produits les plus vendus -->
        <div class="content-section">
            <h2><i class="fa fa-star"></i> Top 5 Produits les Plus Vendus</h2>
            <?php if (empty($topProducts)): ?>
                <p>Aucune vente enregistrée pour le moment.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Produit</th>
                            <th>Nombre de Ventes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topProducts as $product): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($product['name']); ?></td>
                                <td><strong><?php echo number_format($product['sales_count']); ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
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
                    label: 'Nombre de Produits',
                    data: [<?php echo implode(',', array_map(function($cat) { return $cat['count']; }, $productByCategory)); ?>],
                    backgroundColor: 'rgba(30, 58, 138, 0.8)',
                    borderColor: 'rgba(30, 58, 138, 1)',
                    borderWidth: 2,
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: { 
                        beginAtZero: true, 
                        title: { display: true, text: 'Nombre de Produits', font: { size: 14, weight: 'bold' } },
                        ticks: { stepSize: 1 }
                    },
                    x: { 
                        title: { display: true, text: 'Catégories', font: { size: 14, weight: 'bold' } }
                    }
                },
                plugins: { 
                    legend: { display: false },
                    title: { display: false }
                }
            }
        });
    </script>
</body>
</html>
<?php
ob_end_flush();
?>
