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

// Rediriger vers le nouveau dashboard moderne
header("Location: user_dashboard_modern.php");
exit();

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

    // Récupérer les informations du profil
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$userId]);
    $userInfo = $stmt->fetch(PDO::FETCH_ASSOC);

    // Gestion de la mise à jour du profil
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
        $newUsername = trim($_POST['username']);
        $newEmail = trim($_POST['email']);
        $newPassword = trim($_POST['new_password']);

        if (!empty($newPassword)) {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, password = ?, updated_at = NOW() WHERE user_id = ?");
            $stmt->execute([$newUsername, $newEmail, $hashedPassword, $userId]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, updated_at = NOW() WHERE user_id = ?");
            $stmt->execute([$newUsername, $newEmail, $userId]);
        }
        $_SESSION['username'] = $newUsername;
        $_SESSION['email'] = $newEmail;
        header("Location: user_dashboard.php?message=Profil mis à jour avec succès");
        exit;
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
    <title>Mon Tableau de Bord - YANIXX STORE</title>
    <meta name="description" content="Tableau de bord utilisateur pour gérer vos commandes et votre profil.">
    
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <link rel="stylesheet" href="css/elegant-icons.css">
    <link rel="stylesheet" href="css/style.css">

    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Nunito Sans', sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }
        .dashboard-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }
        .dashboard-header {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .dashboard-header h1 {
            color: #667eea;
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
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            text-align: center;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.2);
        }
        .stat-card i {
            font-size: 40px;
            margin-bottom: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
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
        }
        .content-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .content-section h2 {
            color: #667eea;
            font-weight: 700;
            margin-bottom: 20px;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
        }
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        .action-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            text-decoration: none;
            text-align: center;
            font-weight: 600;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
            color: white;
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            transition: border-color 0.3s ease;
        }
        .form-group input:focus {
            border-color: #667eea;
            outline: none;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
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
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .quick-actions {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <h1>Bienvenue, <?php echo htmlspecialchars($userName); ?> ! 👋</h1>
            <p>Dernière connexion: <?php echo $dateTime; ?></p>
        </div>

        <?php if (isset($_GET['message'])): ?>
            <div class="success-message"><?php echo htmlspecialchars($_GET['message']); ?></div>
        <?php endif; ?>

        <!-- Actions rapides -->
        <div class="quick-actions">
            <a href="shop.php" class="action-btn">
                <i class="fa fa-shopping-bag"></i> Boutique
            </a>
            <a href="cart.php" class="action-btn">
                <i class="fa fa-shopping-cart"></i> Mon Panier
            </a>
            <a href="wishlist.php" class="action-btn">
                <i class="fa fa-heart"></i> Mes Favoris
            </a>
            <a href="contact.php" class="action-btn">
                <i class="fa fa-envelope"></i> Contact
            </a>
            <a href="logout.php" class="action-btn" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);">
                <i class="fa fa-sign-out"></i> Déconnexion
            </a>
        </div>

        <!-- Statistiques -->
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fa fa-shopping-cart"></i>
                <h3><?php echo $totalOrders; ?></h3>
                <p>Commandes Totales</p>
            </div>
            <div class="stat-card">
                <i class="fa fa-clock-o"></i>
                <h3><?php echo $pendingOrders; ?></h3>
                <p>En Attente</p>
            </div>
            <div class="stat-card">
                <i class="fa fa-check-circle"></i>
                <h3><?php echo $completedOrders; ?></h3>
                <p>Complétées</p>
            </div>
            <div class="stat-card">
                <i class="fa fa-heart"></i>
                <h3><?php echo $wishlistCount; ?></h3>
                <p>Favoris</p>
            </div>
        </div>

        <!-- Mes commandes récentes -->
        <div class="content-section">
            <h2><i class="fa fa-list"></i> Mes Commandes Récentes</h2>
            <?php if (empty($orders)): ?>
                <p>Vous n'avez pas encore passé de commande.</p>
                <a href="shop.php" class="action-btn" style="display: inline-block; width: auto;">Commencer vos achats</a>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>N° Commande</th>
                            <th>Date</th>
                            <th>Montant</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>#<?php echo str_pad($order['order_id'], 6, '0', STR_PAD_LEFT); ?></td>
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

        <!-- Mon profil -->
        <div class="content-section">
            <h2><i class="fa fa-user"></i> Mon Profil</h2>
            <form method="post">
                <div class="form-group">
                    <label for="username">Nom d'utilisateur</label>
                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($userInfo['username']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($userInfo['email']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="new_password">Nouveau mot de passe (laisser vide pour ne pas changer)</label>
                    <input type="password" id="new_password" name="new_password" placeholder="Nouveau mot de passe">
                </div>
                <button type="submit" name="update_profile" class="btn-primary">
                    <i class="fa fa-save"></i> Mettre à jour mon profil
                </button>
            </form>
        </div>
    </div>

    <script src="js/jquery-3.3.1.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
</body>
</html>
<?php
ob_end_flush();
?>
