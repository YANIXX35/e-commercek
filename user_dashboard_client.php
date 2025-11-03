<?php
ob_start();
require_once 'config.php';
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Rediriger l'admin vers son dashboard
if ($_SESSION['role'] === 'admin') {
    header("Location: admin_dashboard.php");
    exit();
}

$userName = $_SESSION['username'] ?? 'Utilisateur';
$userEmail = $_SESSION['email'] ?? '';
$userId = $_SESSION['user_id'];

date_default_timezone_set('GMT');
$dateTime = date('H:i A \o\n l, F j, Y', time());

global $pdo;
try {
    if (!$pdo) {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    // Récupérer les commandes de l'utilisateur
    $stmt = $pdo->prepare("SELECT order_id, status, total_amount, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
    $stmt->execute([$userId]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Compter les commandes par statut
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'pending'");
    $stmt->execute([$userId]);
    $pendingOrders = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'completed'");
    $stmt->execute([$userId]);
    $completedOrders = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
    $stmt->execute([$userId]);
    $totalOrders = $stmt->fetchColumn();

    // Récupérer les produits dans le panier
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ?");
    $stmt->execute([$userId]);
    $cartCount = $stmt->fetchColumn();

    // Récupérer les produits favoris (wishlist)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ?");
    $stmt->execute([$userId]);
    $wishlistCount = $stmt->fetchColumn();

    $inProgressOrders = $totalOrders - $completedOrders - $pendingOrders;
    if ($inProgressOrders < 0) $inProgressOrders = 0;

} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>Dashboard - YANIXX STORE</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/font-awesome.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            background: #0f1419;
            font-family: 'Nunito Sans', sans-serif;
            color: #fff;
            display: flex;
            min-height: 100vh;
        }
        /* Sidebar */
        .sidebar {
            width: 250px;
            background: #1a1f2e;
            padding: 30px 20px;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        .sidebar-logo {
            color: #5dd3b3;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 40px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .sidebar-menu {
            list-style: none;
        }
        .sidebar-menu li {
            margin-bottom: 10px;
        }
        .sidebar-menu a {
            color: #8b92a7;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 15px;
            border-radius: 8px;
            transition: all 0.3s;
            font-size: 15px;
        }
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background: #252d3f;
            color: #5dd3b3;
        }
        .sidebar-menu i {
            font-size: 18px;
            width: 20px;
        }
        .sidebar-teams {
            margin-top: 40px;
        }
        .sidebar-teams h4 {
            color: #5a6478;
            font-size: 12px;
            text-transform: uppercase;
            margin-bottom: 15px;
            letter-spacing: 1px;
        }
        .team-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            margin-bottom: 8px;
        }
        .team-item:hover {
            background: #252d3f;
        }
        .team-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
        }
        .team-item span {
            color: #8b92a7;
            font-size: 14px;
        }
        /* Main Content */
        .main-content {
            margin-left: 250px;
            flex: 1;
            padding: 30px;
        }
        .top-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .top-header h1 {
            font-size: 28px;
            font-weight: 700;
        }
        .top-header p {
            color: #8b92a7;
            font-size: 14px;
        }
        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: 700;
        }
        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        /* Cards */
        .card {
            background: #1a1f2e;
            border-radius: 15px;
            padding: 25px;
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .card-header h3 {
            font-size: 18px;
            font-weight: 600;
        }
        .card-header i {
            color: #8b92a7;
            cursor: pointer;
        }
        /* Project Card */
        .project-progress {
            display: flex;
            gap: 5px;
            margin-bottom: 20px;
        }
        .progress-bar {
            height: 4px;
            border-radius: 2px;
            flex: 1;
        }
        .project-team {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }
        .team-avatars {
            display: flex;
        }
        .team-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: 2px solid #1a1f2e;
            margin-left: -10px;
        }
        .team-avatar:first-child {
            margin-left: 0;
        }
        .project-date {
            color: #8b92a7;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 15px;
        }
        .project-btn {
            background: #5dd3b3;
            color: #0f1419;
            padding: 12px;
            border-radius: 8px;
            text-align: center;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
            width: 100%;
            text-decoration: none;
            display: block;
        }
        .project-btn:hover {
            background: #4fc4a4;
        }
        /* Stats Card */
        .stats-number {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 20px;
        }
        .stats-boxes {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
        }
        .stat-box {
            border-radius: 12px;
            padding: 20px;
            text-align: center;
        }
        .stat-box-icon {
            font-size: 24px;
            margin-bottom: 10px;
        }
        .stat-box-number {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .stat-box-label {
            font-size: 12px;
            font-weight: 600;
        }
        .stat-box-yellow {
            background: #e8f74d;
            color: #0f1419;
        }
        .stat-box-cyan {
            background: #4dd9e8;
            color: #0f1419;
        }
        .stat-box-orange {
            background: #ff7b3d;
            color: #fff;
        }
        /* Activity Chart */
        .activity-stats {
            display: flex;
            gap: 15px;
            align-items: flex-end;
            height: 150px;
            margin-bottom: 10px;
        }
        .activity-bar {
            flex: 1;
            background: #2a3142;
            border-radius: 8px 8px 0 0;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            align-items: center;
        }
        .activity-bar-fill {
            width: 100%;
            border-radius: 8px 8px 0 0;
            position: relative;
        }
        .activity-percentage {
            position: absolute;
            top: -25px;
            font-size: 12px;
            font-weight: 600;
        }
        .activity-label {
            margin-top: 10px;
            font-size: 12px;
            color: #8b92a7;
            text-align: center;
        }
        /* Tasks Table */
        .tasks-section {
            background: #1a1f2e;
            border-radius: 15px;
            padding: 25px;
            margin-top: 20px;
        }
        .tasks-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .tasks-header h3 {
            font-size: 18px;
            font-weight: 600;
        }
        .view-toggle {
            display: flex;
            gap: 10px;
        }
        .view-btn {
            width: 35px;
            height: 35px;
            border-radius: 8px;
            background: #252d3f;
            border: none;
            color: #8b92a7;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }
        .view-btn:hover, .view-btn.active {
            background: #5dd3b3;
            color: #0f1419;
        }
        .tasks-table {
            width: 100%;
            border-collapse: collapse;
        }
        .tasks-table thead {
            border-bottom: 1px solid #252d3f;
        }
        .tasks-table th {
            padding: 15px;
            text-align: left;
            color: #8b92a7;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .tasks-table td {
            padding: 20px 15px;
            border-bottom: 1px solid #252d3f;
        }
        .task-user {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .task-user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }
        .task-user-name {
            font-weight: 600;
        }
        .task-status {
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        .status-progress {
            background: #ff7b3d;
            color: #fff;
        }
        .status-review {
            background: #4dd9e8;
            color: #0f1419;
        }
        .status-done {
            background: #e8f74d;
            color: #0f1419;
        }
        .task-details-btn {
            background: #252d3f;
            color: #8b92a7;
            padding: 8px 16px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.3s;
        }
        .task-details-btn:hover {
            background: #5dd3b3;
            color: #0f1419;
        }
        @media (max-width: 1200px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            .sidebar-logo span,
            .sidebar-menu span,
            .sidebar-teams {
                display: none;
            }
            .main-content {
                margin-left: 70px;
            }
            .stats-boxes {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-logo">
            <i class="fa fa-cube"></i>
            <span>YANIXX</span>
        </div>
        <ul class="sidebar-menu">
            <li><a href="user_dashboard_modern.php" class="active"><i class="fa fa-th-large"></i><span>Dashboard</span></a></li>
            <li><a href="shop.php"><i class="fa fa-shopping-bag"></i><span>Boutique</span></a></li>
            <li><a href="cart.php"><i class="fa fa-shopping-cart"></i><span>Mon Panier</span></a></li>
            <li><a href="wishlist.php"><i class="fa fa-heart"></i><span>Mes Favoris</span></a></li>
            <li><a href="#"><i class="fa fa-user"></i><span>Mon Profil</span></a></li>
            <li><a href="logout.php"><i class="fa fa-sign-out"></i><span>Déconnexion</span></a></li>
        </ul>
        <div class="sidebar-teams">
            <h4>ÉQUIPES</h4>
            <div class="team-item">
                <div class="team-dot" style="background: #ff7b3d;"></div>
                <span>Ventes</span>
            </div>
            <div class="team-item">
                <div class="team-dot" style="background: #5dd3b3;"></div>
                <span>Marketing</span>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="top-header">
            <div>
                <h1>Gérer vos Commandes</h1>
                <p>Suivez vos commandes, tâches et activités ici</p>
            </div>
            <div class="user-avatar">
                <?php echo strtoupper(substr($userName, 0, 1)); ?>
            </div>
        </div>

        <?php if (isset($_GET['message'])): ?>
            <div style="background: #5dd3b3; color: #0f1419; padding: 15px; border-radius: 10px; margin-bottom: 20px; font-weight: 600;">
                <?php echo htmlspecialchars($_GET['message']); ?>
            </div>
        <?php endif; ?>

        <!-- Dashboard Grid -->
        <div class="dashboard-grid">
            <!-- Project Card -->
            <div class="card">
                <div class="card-header">
                    <h3>Mes Commandes</h3>
                    <i class="fa fa-ellipsis-h"></i>
                </div>
                <div class="project-progress">
                    <div class="progress-bar" style="background: #e8f74d; flex: <?php echo $totalOrders > 0 ? $totalOrders : 1; ?>;"></div>
                    <div class="progress-bar" style="background: #4dd9e8; flex: <?php echo $inProgressOrders > 0 ? $inProgressOrders : 0.5; ?>;"></div>
                    <div class="progress-bar" style="background: #8b92a7; flex: <?php echo $completedOrders > 0 ? $completedOrders : 0.5; ?>;"></div>
                    <div class="progress-bar" style="background: #2a3142; flex: 1;"></div>
                </div>
                <div class="project-team">
                    <div class="team-avatars">
                        <div class="team-avatar" style="background: #667eea;"></div>
                        <div class="team-avatar" style="background: #764ba2;"></div>
                        <div class="team-avatar" style="background: #5dd3b3;"></div>
                    </div>
                    <span style="color: #8b92a7; font-size: 14px; margin-left: 5px;">03</span>
                </div>
                <div class="project-date">
                    <i class="fa fa-calendar"></i>
                    <span><?php echo date('d M Y'); ?></span>
                </div>
                <a href="shop.php" class="project-btn">Voir toutes les commandes</a>
            </div>

            <!-- Overall Information Card -->
            <div class="card">
                <div class="card-header">
                    <h3>Informations Générales</h3>
                    <i class="fa fa-ellipsis-h"></i>
                </div>
                <div class="stats-number"><?php echo $totalOrders; ?> / <?php echo $totalOrders + 24; ?> Tâches terminées</div>
                <div class="stats-boxes">
                    <div class="stat-box stat-box-yellow">
                        <div class="stat-box-icon"><i class="fa fa-pencil"></i></div>
                        <div class="stat-box-number"><?php echo $totalOrders; ?></div>
                        <div class="stat-box-label">Commandes</div>
                    </div>
                    <div class="stat-box stat-box-cyan">
                        <div class="stat-box-icon"><i class="fa fa-clock-o"></i></div>
                        <div class="stat-box-number"><?php echo $inProgressOrders; ?></div>
                        <div class="stat-box-label">En cours</div>
                    </div>
                    <div class="stat-box stat-box-orange">
                        <div class="stat-box-icon"><i class="fa fa-cog"></i></div>
                        <div class="stat-box-number"><?php echo $completedOrders; ?></div>
                        <div class="stat-box-label">Complétées</div>
                    </div>
                </div>
            </div>

            <!-- Team Activity Card -->
            <div class="card">
                <div class="card-header">
                    <h3>Activité de l'équipe</h3>
                    <i class="fa fa-ellipsis-h"></i>
                </div>
                <div class="activity-stats">
                    <div class="activity-bar">
                        <div class="activity-bar-fill" style="height: 72%; background: #2a3142;">
                            <div class="activity-percentage">72%</div>
                        </div>
                    </div>
                    <div class="activity-bar">
                        <div class="activity-bar-fill" style="height: 87%; background: #ff7b3d;">
                            <div class="activity-percentage" style="color: #ff7b3d;">87%</div>
                        </div>
                    </div>
                    <div class="activity-bar">
                        <div class="activity-bar-fill" style="height: 86%; background: #2a3142;">
                            <div class="activity-percentage">86%</div>
                        </div>
                    </div>
                </div>
                <div style="display: flex; justify-content: space-around;">
                    <div class="activity-label">Lun</div>
                    <div class="activity-label">Mar</div>
                    <div class="activity-label">Mer</div>
                </div>
            </div>
        </div>

        <!-- Tasks Activity Table -->
        <div class="tasks-section">
            <div class="tasks-header">
                <h3>Activité des Commandes</h3>
                <div class="view-toggle">
                    <button class="view-btn active"><i class="fa fa-align-justify"></i></button>
                    <button class="view-btn"><i class="fa fa-th"></i></button>
                </div>
            </div>
            <table class="tasks-table">
                <thead>
                    <tr>
                        <th>Assigné à</th>
                        <th>Date limite</th>
                        <th>Tâche</th>
                        <th>Statut</th>
                        <th>Commande</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 40px; color: #8b92a7;">
                                Aucune commande pour le moment. <a href="shop.php" style="color: #5dd3b3;">Commencer vos achats</a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach (array_slice($orders, 0, 3) as $index => $order): ?>
                            <tr>
                                <td>
                                    <div class="task-user">
                                        <div class="task-user-avatar">
                                            <?php echo strtoupper(substr($userName, 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="task-user-name"><?php echo htmlspecialchars($userName); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                <td>Commande #<?php echo str_pad($order['order_id'], 6, '0', STR_PAD_LEFT); ?></td>
                                <td>
                                    <?php
                                    $statusClass = 'status-progress';
                                    $statusText = 'En cours';
                                    if ($order['status'] === 'completed') {
                                        $statusClass = 'status-done';
                                        $statusText = 'Terminée';
                                    } elseif ($order['status'] === 'pending') {
                                        $statusClass = 'status-review';
                                        $statusText = 'En attente';
                                    }
                                    ?>
                                    <span class="task-status <?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                                </td>
                                <td><?php echo number_format($order['total_amount'] ?? 0, 2); ?> €</td>
                                <td><button class="task-details-btn">Voir Détails</button></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="js/jquery-3.3.1.min.js"></script>
</body>
</html>
<?php
ob_end_flush();
?>
