<?php
ob_start();
require_once 'config.php';

session_start();

// Vérifier si l'utilisateur est connecté et est admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Gérer l'absence de clés dans la session
$userName = $_SESSION['username'] ?? 'Admin';
date_default_timezone_set('GMT');
$dateTime = date('H:i A \o\n l, F j, Y');

global $pdo;
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// === GESTION DES ACTIONS ===
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Mettre à jour le statut d'une commande
    if (isset($_POST['update_status'])) {
        $orderId = intval($_POST['order_id']);
        $newStatus = $_POST['status']; // 'pending' ou 'completed'
        
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
        $stmt->execute([$newStatus, $orderId]);
        
        $_SESSION['message'] = "Statut mis à jour avec succès.";
        header("Location: gestion.php?section=gestion-commandes");
        exit;
    }

    // === PRODUITS (INCHANGÉ) ===
    if (isset($_POST['add_product'])) {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $price = floatval($_POST['price']);
        $stock = intval($_POST['stock']);
        $category_id = intval($_POST['category_id']);
        $photo = '';

        if (!is_dir('Uploads')) mkdir('Uploads', 0777, true);
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
            $uploadDir = 'Uploads/';
            $photo = $uploadDir . uniqid() . '_' . basename($_FILES['photo']['name']);
            move_uploaded_file($_FILES['photo']['tmp_name'], $photo);
        }

        $stmt = $pdo->prepare("INSERT INTO products (name, description, price, stock, category_id, user_id, photo, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$name, $description, $price, $stock, $category_id, $_SESSION['user_id'], $photo]);
        header("Location: gestion.php?section=gestion-produits&message=Produit ajouté");
        exit;
    }
}

// === CHARGER LES DONNÉES ===
$products = $categories = $users = $orders = [];

// Gestion Produits
if (!isset($_GET['section']) || $_GET['section'] === 'gestion-produits') {
    $query = "SELECT p.*, c.name as category_name, u.username as user_username 
              FROM products p 
              LEFT JOIN categories c ON p.category_id = c.category_id 
              LEFT JOIN users u ON p.user_id = u.user_id 
              WHERE p.deleted = 0";
    $params = [];
    
    if (isset($_GET['filter']) && $_GET['filter'] === 'deleted') {
        $query = str_replace("p.deleted = 0", "p.deleted = 1", $query);
    }
    if (isset($_GET['user']) && is_numeric($_GET['user'])) {
        $query .= " AND p.user_id = ?";
        $params[] = $_GET['user'];
    }
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query("SELECT user_id, username FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query("SELECT category_id, name FROM categories");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Gestion Commandes
if (isset($_GET['section']) && $_GET['section'] === 'gestion-commandes') {
    $stmt = $pdo->query("
        SELECT 
            o.order_id,
            o.customer_name,
            o.customer_email,
            o.customer_phone,
            o.total_amount,
            o.payment_method,
            o.created_at,
            o.status,
            u.username,
            u.email AS user_email,
            u.phone AS user_phone
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.user_id
        ORDER BY o.created_at DESC
    ");
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Admin - Male-Fashion</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <style>
        body { background: #f4f6f9; font-family: 'Nunito Sans', sans-serif; margin: 0; padding: 0; }
        .sidebar { width: 250px; position: fixed; top: 0; left: 0; height: 100vh; background: linear-gradient(135deg, #1e3a8a, #2a5298); color: white; padding-top: 20px; z-index: 1000; }
        .sidebar a { color: white; padding: 12px 15px; display: flex; align-items: center; text-decoration: none; gap: 10px; border-radius: 5px; }
        .sidebar a:hover { background: #3b82f6; }
        .content { margin-left: 250px; padding: 30px; }
        .dashboard-header h2 { color: #1e3a8a; font-weight: 700; }
        .success { background: #d1fae5; color: #10b981; padding: 10px; border-radius: 5px; margin-bottom: 15px; text-align: center; }

        /* === STYLE COMMANDES === */
        .page-title { background: #2c3e50; color: white; padding: 15px 20px; font-weight: 700; font-size: 16px; border-radius: 8px 8px 0 0; margin: 0; }
        .card { border: none; border-radius: 0 0 8px 8px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .table th { background: #f8f9fa; font-weight: 600; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; padding: 14px 12px; }
        .table td { padding: 16px 12px; vertical-align: middle; }
        .order-id { font-weight: 700; color: #2c3e50; }
        .total-amount { font-weight: 800; color: #2c3e50; }
        .badge-payment { background: #ffc107; color: #212529; padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 700; }
        .btn-details { background: #17a2b8; color: white; padding: 6px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; text-decoration: none; }
        .btn-details:hover { background: #138496; }
        .client-name { font-weight: 600; color: #2c3e50; }
        .client-email, .client-phone { font-size: 13px; color: #6c757d; }

        /* === BOUTONS OK / ANNULER === */
        .btn-ok { background: #28a745; color: white; border: none; padding: 6px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; }
        .btn-cancel { background: #dc3545; color: white; border: none; padding: 6px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; }
        .status-validated { background: #28a745; color: white; padding: 6px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h4 class="text-center">Menu Admin</h4>
        <a href="dashboard.php">Accueil</a>
        <a href="gestion.php?section=gestion-produits">Gestion Produits</a>
        <a href="gestion.php?section=gestion-commandes">Gestion Commandes</a>
        <a href="logout.php">Déconnexion</a>
    </div>

    <div class="content">
        <div class="dashboard-header">
            <h2>
                <?php echo (isset($_GET['section']) && $_GET['section'] === 'gestion-commandes') ? 'Gestion des Commandes' : 'Gestion des Produits'; ?>
                - <?php echo htmlspecialchars($userName); ?>
            </h2>
            <p class="text-muted">Dernière mise à jour: <?php echo $dateTime; ?></p>
        </div>

        <?php if (isset($_GET['message'])): ?>
            <div class="success"><?php echo htmlspecialchars($_GET['message']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['message'])): ?>
            <div class="success"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></div>
        <?php endif; ?>

        <!-- =================================== -->
        <!-- === SECTION GESTION COMMANDES === -->
        <!-- =================================== -->
        <?php if (isset($_GET['section']) && $_GET['section'] === 'gestion-commandes'): ?>
            <div class="page-title">Toutes les Commandes</div>
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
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
                                <td><span class="order-id">#<?php echo $order['order_id']; ?></span></td>
                                <td><div class="client-name"><?php echo htmlspecialchars($order['username'] ?? $order['customer_name'] ?? 'Anonyme'); ?></div></td>
                                <td><div class="client-email"><?php echo htmlspecialchars($order['user_email'] ?? $order['customer_email'] ?? '—'); ?></div></td>
                                <td><div class="client-phone"><?php echo htmlspecialchars($order['user_phone'] ?? $order['customer_phone'] ?? '—'); ?></div></td>
                                <td><span class="total-amount"><?php echo number_format($order['total_amount'], 0, ',', ' '); ?> CFA</span></td>
                                <td><span class="badge-payment"><?php echo htmlspecialchars($order['payment_method']); ?></span></td>
                                <td><?php echo date('d/m H:i', strtotime($order['created_at'])); ?></td>

                                <!-- === STATUT AVEC BOUTONS OK / ANNULER === -->
                                <td>
                                    <?php if ($order['status'] === 'completed'): ?>
                                        <span class="status-validated">Validée</span>
                                    <?php else: ?>
                                        <div style="display:flex; gap:5px; align-items:center;">
                                            <form method="post" style="display:inline; margin:0;">
                                                <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                                <input type="hidden" name="status" value="completed">
                                                <button type="submit" name="update_status" class="btn-ok">OK</button>
                                            </form>
                                            <form method="post" style="display:inline; margin:0;">
                                                <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                                <input type="hidden" name="status" value="pending">
                                                <button type="submit" name="update_status" class="btn-cancel">Annuler</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <a href="order_details.php?order_id=<?php echo $order['order_id']; ?>" class="btn-details">Détails</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($orders)): ?>
                            <tr><td colspan="9" class="text-center text-muted py-4">Aucune commande</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php else: ?>
            <!-- =================================== -->
            <!-- === SECTION GESTION PRODUITS === -->
            <!-- =================================== -->
            <h3>Gestion des Produits</h3>
            <div class="row mb-3">
                <div class="col-md-6">
                    <select class="form-select">
                        <option>Tous les statuts</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <select class="form-select">
                        <option>Tous les utilisateurs</option>
                    </select>
                </div>
            </div>

            <div class="card p-4 mb-4">
                <h4>Ajouter un Produit</h4>
                <form method="post" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6 mb-3"><label>Nom :</label><input type="text" name="name" class="form-control" required></div>
                        <div class="col-md-6 mb-3"><label>Prix :</label><input type="number" step="0.01" name="price" class="form-control" required></div>
                    </div>
                    <div class="mb-3"><label>Description :</label><textarea name="description" class="form-control" rows="3"></textarea></div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label>Stock :</label><input type="number" name="stock" class="form-control" required></div>
                        <div class="col-md-6 mb-3"><label>Catégorie :</label>
                            <select name="category_id" class="form-select" required>
                                <option value="">-- Choisir --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['category_id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3"><label>Photo :</label><input type="file" name="photo" class="form-control"></div>
                    <button type="submit" name="add_product" class="btn btn-primary">Ajouter</button>
                </form>
            </div>

            <h4>Produits Existants</h4>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr><th>ID</th><th>Nom</th><th>Prix</th><th>Stock</th><th>Catégorie</th><th>Photo</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                        <tr>
                            <td><?php echo $p['product_id']; ?></td>
                            <td><?php echo htmlspecialchars($p['name']); ?></td>
                            <td><?php echo number_format($p['price'], 2); ?> €</td>
                            <td><?php echo $p['stock']; ?></td>
                            <td><?php echo htmlspecialchars($p['category_name'] ?? '—'); ?></td>
                            <td><?php if ($p['photo']) echo "<img src='{$p['photo']}' width='50' class='img-thumbnail'>"; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php ob_end_flush(); ?>