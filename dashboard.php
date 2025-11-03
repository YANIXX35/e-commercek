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
$userRole = $_SESSION['role'] ?? 'admin';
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

    // Revenu total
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

    // Dernières commandes
    $stmt = $pdo->query("SELECT o.*, u.username FROM orders o LEFT JOIN users u ON o.user_id = u.user_id ORDER BY o.created_at DESC LIMIT 5");
    $recentOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    <title>Tableau de Bord Admin - YANIXX</title>
    <meta name="description" content="Tableau de bord pour administrer les utilisateurs, produits et commandes.">

    <link href="assets/img/favicon.png" rel="icon">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Sidebar moderne */
        .sidebar {
            width: 280px;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            background: rgba(30, 58, 138, 0.95);
            backdrop-filter: blur(10px);
            color: white;
            padding: 30px 0;
            z-index: 1000;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 4px 0 24px rgba(0, 0, 0, 0.15);
        }

        .sidebar.collapsed {
            width: 80px;
        }

        .sidebar-header {
            padding: 0 25px 30px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 20px;
        }

        .sidebar-header h4 {
            font-size: 24px;
            font-weight: 700;
            margin: 0;
            background: linear-gradient(135deg, #fff, #a5b4fc);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            transition: opacity 0.3s;
        }

        .sidebar.collapsed .sidebar-header h4 {
            opacity: 0;
        }

        .sidebar-menu {
            padding: 0 15px;
        }

        .sidebar a {
            color: rgba(255, 255, 255, 0.8);
            padding: 14px 20px;
            display: flex;
            align-items: center;
            text-decoration: none;
            gap: 15px;
            border-radius: 12px;
            margin-bottom: 8px;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 15px;
            position: relative;
            overflow: hidden;
        }

        .sidebar a::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 3px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            transform: scaleY(0);
            transition: transform 0.3s ease;
        }

        .sidebar a:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            transform: translateX(5px);
        }

        .sidebar a:hover::before {
            transform: scaleY(1);
        }

        .sidebar a.active {
            background: rgba(255, 255, 255, 0.15);
            color: white;
        }

        .sidebar a i {
            font-size: 20px;
            width: 24px;
            text-align: center;
        }

        .sidebar a span {
            transition: opacity 0.3s;
        }

        .sidebar.collapsed a span {
            opacity: 0;
            width: 0;
        }

        .toggle-sidebar {
            position: absolute;
            top: 20px;
            right: -15px;
            width: 30px;
            height: 30px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            transition: all 0.3s ease;
            z-index: 1001;
        }

        .toggle-sidebar:hover {
            transform: scale(1.1);
        }

        .toggle-sidebar i {
            color: #1e3a8a;
            font-size: 14px;
        }

        /* Content area */
        .content {
            margin-left: 280px;
            padding: 30px;
            transition: margin-left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            min-height: 100vh;
        }

        .sidebar.collapsed + .content {
            margin-left: 80px;
        }

        /* Dashboard header */
        .dashboard-header {
            background: white;
            padding: 30px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            animation: slideDown 0.5s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .dashboard-header h2 {
            font-size: 32px;
            font-weight: 700;
            color: #1e3a8a;
            margin-bottom: 10px;
        }

        .dashboard-header p {
            color: #64748b;
            font-size: 14px;
            margin: 0;
        }

        /* Stats cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            animation: fadeInUp 0.5s ease forwards;
            opacity: 0;
        }

        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .stat-card:nth-child(4) { animation-delay: 0.4s; }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.4s ease;
        }

        .stat-card:hover::before {
            transform: scaleX(1);
        }

        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 8px 24px rgba(102, 126, 234, 0.3);
        }

        .stat-card h4 {
            font-size: 14px;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-card .number {
            font-size: 36px;
            font-weight: 800;
            color: #1e293b;
            margin-bottom: 10px;
        }

        .stat-card .change {
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 12px;
            border-radius: 20px;
        }

        .change.positive {
            color: #059669;
            background: #d1fae5;
        }

        .change.negative {
            color: #dc2626;
            background: #fee2e2;
        }

        /* Chart section */
        .chart-section {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
            animation: fadeInUp 0.6s ease 0.5s forwards;
            opacity: 0;
        }

        .chart-section h3 {
            font-size: 20px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 25px;
        }

        /* Recent orders */
        .recent-orders {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
            animation: fadeInUp 0.6s ease 0.6s forwards;
            opacity: 0;
        }

        .recent-orders h3 {
            font-size: 20px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 25px;
        }

        .order-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 15px;
            background: #f8fafc;
            transition: all 0.3s ease;
        }

        .order-item:hover {
            background: #f1f5f9;
            transform: translateX(5px);
        }

        .order-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .order-avatar {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 18px;
        }

        .order-details h5 {
            font-size: 15px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 4px;
        }

        .order-details p {
            font-size: 13px;
            color: #64748b;
            margin: 0;
        }

        .order-status {
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-completed {
            background: #d1fae5;
            color: #065f46;
        }

        .status-cancelled {
            background: #fee2e2;
            color: #991b1b;
        }

        /* Success message */
        .success {
            background: #d1fae5;
            color: #065f46;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            border-left: 4px solid #059669;
            animation: slideDown 0.5s ease;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-280px);
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .content {
                margin-left: 0;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .mobile-menu-btn {
                display: block;
                position: fixed;
                top: 20px;
                left: 20px;
                z-index: 999;
                background: white;
                width: 50px;
                height: 50px;
                border-radius: 12px;
                display: flex;
                align-items: center;
                justify-content: center;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
                cursor: pointer;
            }
        }

        .mobile-menu-btn {
            display: none;
        }

        /* Loading animation */
        @keyframes pulse {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: 0.5;
            }
        }

        .loading {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
    </style>
</head>
<body>
    <!-- Mobile menu button -->
    <div class="mobile-menu-btn" onclick="toggleMobileSidebar()">
        <i class="fas fa-bars"></i>
    </div>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="toggle-sidebar" onclick="toggleSidebar()">
            <i class="fas fa-chevron-left"></i>
        </div>
        
        <div class="sidebar-header">
            <h4>YANIXX Admin</h4>
        </div>

        <div class="sidebar-menu">
            <a href="dashboard.php" class="active">
                <i class="fas fa-home"></i>
                <span>Accueil</span>
            </a>
            <a href="Blog.php">
                <i class="fas fa-blog"></i>
                <span>Blog</span>
            </a>
            <a href="formulaire.php">
                <i class="fas fa-newspaper"></i>
                <span>Ajouter un Blog</span>
            </a>
            <a href="shop.php">
                <i class="fas fa-shopping-bag"></i>
                <span>Boutique</span>
            </a>
            <a href="user_management.php?section=gestion-users">
                <i class="fas fa-users"></i>
                <span>Gestion Utilisateurs</span>
            </a>
            <a href="gestion.php?section=gestion-produits">
                <i class="fas fa-box"></i>
                <span>Gestion Produits</span>
            </a>
            <a href="gestion.php?section=gestion-commandes">
                <i class="fas fa-truck"></i>
                <span>Gestion Commandes</span>
            </a>
            <a href="gestion.php?section=parametres">
                <i class="fas fa-cog"></i>
                <span>Paramètres</span>
            </a>
            <a href="statistics_dashboard.php">
                <i class="fas fa-chart-bar"></i>
                <span>Statistiques</span>
            </a>
            <a href="logout.php">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
            </a>
        </div>
    </div>

    <!-- Content -->
    <div class="content">
        <!-- Dashboard header -->
        <div class="dashboard-header">
            <h2>👋 Bienvenue, <?php echo htmlspecialchars($userName); ?> !</h2>
            <p><i class="far fa-clock"></i> Dernière mise à jour: <?php echo $dateTime; ?></p>
        </div>

        <?php if (isset($_GET['message'])): ?>
            <div class="success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_GET['message']); ?>
            </div>
        <?php endif; ?>

        <!-- Stats cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <h4>Total Utilisateurs</h4>
                <div class="number"><?php echo number_format($userCount); ?></div>
                <span class="change positive"><i class="fas fa-arrow-up"></i> +12%</span>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <h4>Total Produits</h4>
                <div class="number"><?php echo number_format($productCount); ?></div>
                <span class="change positive"><i class="fas fa-arrow-up"></i> +8%</span>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <h4>Commandes en Attente</h4>
                <div class="number"><?php echo number_format($pendingOrderCount); ?></div>
                <span class="change negative"><i class="fas fa-arrow-down"></i> -3%</span>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <h4>Revenu Total</h4>
                <div class="number"><?php echo number_format($totalRevenue, 0); ?> CFA</div>
                <span class="change positive"><i class="fas fa-arrow-up"></i> +23%</span>
            </div>
        </div>

        <!-- Chart section -->
        <div class="chart-section">
            <h3><i class="fas fa-chart-pie"></i> Produits par Catégorie</h3>
            <canvas id="productChart" height="80"></canvas>
        </div>

        <!-- Recent orders -->
        <div class="recent-orders">
            <h3><i class="fas fa-shopping-cart"></i> Dernières Commandes</h3>
            <?php if (!empty($recentOrders)): ?>
                <?php foreach ($recentOrders as $order): ?>
                    <div class="order-item">
                        <div class="order-info">
                            <div class="order-avatar">
                                <?php echo strtoupper(substr($order['username'] ?? 'U', 0, 1)); ?>
                            </div>
                            <div class="order-details">
                                <h5><?php echo htmlspecialchars($order['username'] ?? 'Utilisateur inconnu'); ?></h5>
                                <p>Commande #<?php echo $order['order_id']; ?> • <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></p>
                            </div>
                        </div>
                        <span class="order-status status-<?php echo $order['status']; ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align: center; color: #64748b; padding: 40px 0;">
                    <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px; display: block;"></i>
                    Aucune commande récente
                </p>
            <?php endif; ?>
        </div>
    </div>

    <script src="js/jquery-3.3.1.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script>
        // Toggle sidebar
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const icon = document.querySelector('.toggle-sidebar i');
            sidebar.classList.toggle('collapsed');
            
            if (sidebar.classList.contains('collapsed')) {
                icon.className = 'fas fa-chevron-right';
            } else {
                icon.className = 'fas fa-chevron-left';
            }
        }

        // Toggle mobile sidebar
        function toggleMobileSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('show');
        }

        // Initialize chart with gradient
        const ctx = document.getElementById('productChart').getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, 'rgba(102, 126, 234, 0.8)');
        gradient.addColorStop(1, 'rgba(118, 75, 162, 0.8)');

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: [<?php echo implode(',', array_map(function($cat) { return "'" . addslashes($cat['name']) . "'"; }, $productByCategory)); ?>],
                datasets: [{
                    label: 'Nombre de Produits',
                    data: [<?php echo implode(',', array_map(function($cat) { return $cat['count']; }, $productByCategory)); ?>],
                    backgroundColor: gradient,
                    borderRadius: 10,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 12,
                        borderRadius: 8,
                        titleFont: {
                            size: 14,
                            weight: 'bold'
                        },
                        bodyFont: {
                            size: 13
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)',
                            drawBorder: false
                        },
                        ticks: {
                            font: {
                                size: 12
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false,
                            drawBorder: false
                        },
                        ticks: {
                            font: {
                                size: 12
                            }
                        }
                    }
                }
            }
        });

        // Close mobile menu when clicking outside
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const menuBtn = document.querySelector('.mobile-menu-btn');
            
            if (window.innerWidth <= 768 && sidebar.classList.contains('show')) {
                if (!sidebar.contains(event.target) && !menuBtn.contains(event.target)) {
                    sidebar.classList.remove('show');
                }
            }
        });
    </script>
</body>
</html>
<?php
ob_end_flush();
?>