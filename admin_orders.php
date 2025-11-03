<?php
ob_start();
require_once 'config.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

global $pdo;
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die("Erreur de connexion.");
}

// CHANGER LE STATUT
if (isset($_POST['update_status'])) {
    $orderId = $_POST['order_id'];
    $newStatus = $_POST['status'];
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
    $stmt->execute([$newStatus, $orderId]);
    $success = "Statut mis à jour !";
}

// RÉCUPÉRER TOUTES LES COMMANDES
$stmt = $pdo->query("
    SELECT o.*, u.username 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.user_id 
    ORDER BY o.created_at DESC
");
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Commandes - YANIXX ADMIN</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <style>
        :root {
            --primary: #e7ab3c;
            --dark: #2c3e50;
            --light: #f8f9fa;
            --success: #28a745;
            --warning: #ffc107;
        }
        body { font-family: 'Nunito Sans', sans-serif; background: #ecf0f1; margin: 0; }
        .sidebar { position: fixed; left: 0; top: 0; width: 260px; height: 100%; background: var(--dark); color: white; padding: 20px; box-shadow: 2px 0 10px rgba(0,0,0,0.1); z-index: 1000; }
        .sidebar h3 { margin: 0 0 30px; font-weight: 800; color: var(--primary); }
        .sidebar a { display: block; color: #bdc3c7; padding: 12px 15px; margin: 5px 0; border-radius: 8px; text-decoration: none; transition: all 0.3s; }
        .sidebar a:hover, .sidebar a.active { background: var(--primary); color: white; }
        .main-content { margin-left: 260px; padding: 30px; }
        .header { background: white; padding: 20px 30px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { margin: 0; color: var(--dark); font-size: 24px; font-weight: 700; }
        .card { background: white; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); overflow: hidden; margin-bottom: 25px; }
        .card-header { background: var(--dark); color: white; padding: 15px 25px; font-weight: 700; }
        .table th { background: #f8f9fa; font-weight: 600; }
        .badge { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge-warning { background: var(--warning); color: #212529; }
        .badge-success { background: var(--success); color: white; }
        .success-msg { background: #d4edda; color: #155724; padding: 15px; border-radius: 10px; margin-bottom: 20px; text-align: center; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
    </style>
</head>
<body>

    <!-- SIDEBAR -->
    <div class="sidebar">
        <h3>YANIXX ADMIN</h3>
        <a href="dashboard.php"><i class="fa fa-dashboard"></i> Tableau de bord</a>
        <a href="admin_products.php"><i class="fa fa-shopping-bag"></i> Produits</a>
        <a href="admin_orders.php" class="active"><i class="fa fa-truck"></i> Commandes</a>
        <a href="admin_users.php"><i class="fa fa-users"></i> Utilisateurs</a>
        <a href="admin_categories.php"><i class="fa fa-tags"></i> Catégories</a>
        <a href="index.php" target="_blank"><i class="fa fa-external-link"></i> Voir la Boutique</a>
        <a href="logout.php" style="margin-top: auto; border-top: 1px solid #34495e; padding-top: 20px; color: #e74c3c;">
            <i class="fa fa-sign-out"></i> Déconnexion
        </a>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="header">
            <h1>Gestion des Commandes</h1>
            <div>
                <i class="fa fa-user"></i> <?php echo htmlspecialchars($_SESSION['username']); ?>
                <span style="margin-left:15px; color:#95a5a6;"><?php echo date('H:i - d/m/Y'); ?></span>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="success-msg"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                Toutes les Commandes
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Client</th>
                                <th>Email</th>
                                <th>Téléphone</th>
                                <th>Total</th>
                                <th>Paiement</th>
                                <th>Date</th>
                                <th>Statut</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><strong>#<?php echo $order['order_id']; ?></strong></td>
                                <td><?php echo htmlspecialchars($order['customer_name'] ?: $order['username']); ?></td>
                                <td><?php echo htmlspecialchars($order['customer_email']); ?></td>
                                <td><?php echo htmlspecialchars($order['customer_phone']); ?></td>
                                <td><strong><?php echo number_format($order['total_amount'], 0, ',', ' '); ?> CFA</strong></td>
                                <td>
                                    <span class="badge badge-warning"><?php echo htmlspecialchars($order['payment_method']); ?></span>
                                </td>
                                <td><?php echo date('d/m H:i', strtotime($order['created_at'])); ?></td>
                                <td>
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                        <select name="status" onchange="this.form.submit()" class="form-control form-control-sm d-inline" style="width:auto;">
                                            <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>En attente</option>
                                            <option value="completed" <?php echo $order['status'] === 'completed' ? 'selected' : ''; ?>>Validée</option>
                                        </select>
                                        <input type="hidden" name="update_status" value="1">
                                    </form>
                                </td>
                                <td>
                                    <a href="order_details.php?order_id=<?php echo $order['order_id']; ?>" class="btn btn-sm btn-info">
                                        Détails
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="js/jquery-3.3.1.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
</body>
</html>
<?php ob_end_flush(); ?>