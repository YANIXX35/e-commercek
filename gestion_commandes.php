<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

global $pdo;
try {
    if (!$pdo) {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    // Mettre à jour le statut d'une commande
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
        $orderId = intval($_POST['order_id']);
        $newStatus = $_POST['status'];
        
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
        $stmt->execute([$newStatus, $orderId]);
        
        $_SESSION['message'] = "Statut mis à jour avec succès.";
        header("Location: gestion_commandes.php");
        exit;
    }

    // Récupérer toutes les commandes
    $stmt = $pdo->prepare("
        SELECT 
            o.order_id,
            o.user_id,
            o.status,
            o.total_amount,
            o.created_at,
            o.payment_method,
            o.shipping_address,
            u.username,
            u.email,
            COUNT(oi.order_item_id) as nb_items
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.user_id
        LEFT JOIN order_items oi ON o.order_id = oi.order_id
        GROUP BY o.order_id
        ORDER BY o.created_at DESC
    ");
    $stmt->execute();
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Commandes - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <style>
        body {
            font-family: 'Nunito Sans', sans-serif;
            background: #f8f9fa;
            margin: 0;
            padding: 0;
        }
        .container-fluid { padding: 20px; }
        .page-title {
            text-align: center;
            margin: 30px 0;
            color: #333;
            font-weight: 700;
        }
        .card {
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 25px;
        }
        .card-header {
            background: #e7ab3c;
            color: white;
            padding: 18px 25px;
            font-weight: 600;
            font-size: 18px;
        }
        .table {
            margin-bottom: 0;
            font-size: 15px;
        }
        .table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #495057;
            border-top: none;
        }
        .table td {
            vertical-align: middle;
            padding: 15px 12px;
        }
        .status-badge {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-paid { background: #d4edda; color: #155724; }
        .status-shipped { background: #d1ecf1; color: #0c5460; }
        .status-delivered { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }

        .btn-sm {
            padding: 6px 12px;
            font-size: 13px;
            border-radius: 6px;
            margin: 2px;
        }
        .btn-info { background: #17a2b8; border: none; }
        .btn-warning { background: #ffc107; border: none; color: #212529; }
        .btn-info:hover { background: #138496; }
        .btn-warning:hover { background: #e0a800; }

        .alert {
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 600;
        }
        .no-orders {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
            font-size: 18px;
        }
        .footer {
            text-align: center;
            padding: 30px;
            color: #888;
            font-size: 14px;
            margin-top: 50px;
        }
    </style>
</head>
<body>

<div class="container-fluid">
    <h1 class="page-title">Gestion des Commandes</h1>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($_SESSION['message']); unset($_SESSION['message']); ?>
        </div>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
        <div class="card">
            <div class="card-body no-orders">
                Aucune commande pour le moment.
            </div>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-header">
                Toutes les commandes (<?php echo count($orders); ?>)
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>#ID</th>
                                <th>Client</th>
                                <th>Date</th>
                                <th>Articles</th>
                                <th>Total</th>
                                <th>Paiement</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                            <tr>
                                <td><strong>#<?php echo $order['order_id']; ?></strong></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($order['username']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($order['email']); ?></small><br>
                                    <div style="margin-top: 6px;">
                                        <a href="mailto:<?php echo urlencode($order['email']); ?>" 
                                           class="btn btn-sm btn-info" title="Envoyer un email">
                                            Email
                                        </a>
                                        <a href="order_details.php?order_id=<?php echo $order['order_id']; ?>" 
                                           class="btn btn-sm btn-warning" title="Voir les détails">
                                            Details
                                        </a>
                                    </div>
                                </td>
                                <td>
                                    <?php echo date('d/m/Y', strtotime($order['created_at'])); ?><br>
                                    <small class="text-muted"><?php echo date('H:i', strtotime($order['created_at'])); ?></small>
                                </td>
                                <td><?php echo $order['nb_items']; ?> article(s)</td>
                                <td><strong><?php echo number_format($order['total_amount'], 0, ',', ' '); ?> CFA</strong></td>
                                <td>
                                    <?php 
                                    $method = $order['payment_method'];
                                    echo ucfirst(str_replace('_', ' ', $method));
                                    ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $order['status']; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                        <select name="status" class="form-select form-select-sm" style="width:auto; display:inline-block;" onchange="this.form.submit()">
                                            <option value="pending" <?php echo $order['status']=='pending'?'selected':''; ?>>En attente</option>
                                            <option value="paid" <?php echo $order['status']=='paid'?'selected':''; ?>>Payé</option>
                                            <option value="shipped" <?php echo $order['status']=='shipped'?'selected':''; ?>>Expédié</option>
                                            <option value="delivered" <?php echo $order['status']=='delivered'?'selected':''; ?>>Livré</option>
                                            <option value="cancelled" <?php echo $order['status']=='cancelled'?'selected':''; ?>>Annulé</option>
                                        </select>
                                        <button type="submit" name="update_status" style="display:none;"></button>
                                    </form>
                                </td>
                            </tr>

                            <!-- Détails cachés (cliquables) -->
                            <tr class="collapse-row" id="details-<?php echo $order['order_id']; ?>" style="display:none; background:#f8f9fa;">
                                <td colspan="8" style="padding:20px;">
                                    <strong>Adresse de livraison :</strong><br>
                                    <p style="background:#fff; padding:12px; border-radius:8px; margin:10px 0;">
                                        <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?>
                                    </p>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="footer">
    YANIXX STORE - Admin Panel © <?php echo date('Y'); ?>
</div>

<script src="js/bootstrap.bundle.min.js"></script>
<script>
    // Toggle détails adresse
    document.querySelectorAll('a[href*="order_details"]').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const orderId = this.href.split('order_id=')[1];
            const row = document.getElementById('details-' + orderId);
            row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
        });
    });
</script>
</body>
</html>