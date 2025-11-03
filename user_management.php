<?php
ob_start();
session_start();
require_once 'config.php';

// Vérifier si l'utilisateur est connecté et est admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Vérifier le paramètre de section
$section = $_GET['section'] ?? '';
if ($section !== 'gestion-users') {
    header("Location: dashboard.php");
    exit();
}

global $pdo;
try {
    if (!$pdo) {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    // Récupérer tous les utilisateurs
    $stmt = $pdo->query("SELECT user_id, username, email, role, created_at FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Gestion des actions
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        if (isset($_POST['add_user'])) {
            $username = trim($_POST['username']);
            $email = trim($_POST['email']);
            $role = trim($_POST['role']);
            $password = password_hash(trim($_POST['password']), PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("INSERT INTO users (username, email, role, password, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$username, $email, $role, $password]);
            header("Location: user_management.php?section=gestion-users&message=Utilisateur ajouté avec succès");
            exit;
        }
        if (isset($_POST['modify_user'])) {
            $user_id = intval($_POST['user_id']);
            $username = trim($_POST['username']);
            $email = trim($_POST['email']);
            $role = trim($_POST['role']);
            $password = $_POST['password'] ? password_hash(trim($_POST['password']), PASSWORD_DEFAULT) : null;

            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, role = ?, updated_at = NOW() " . ($password ? ", password = ?" : "") . " WHERE user_id = ?");
            $params = [$username, $email, $role, $user_id];
            if ($password) {
                array_splice($params, 3, 0, [$password]);
            }
            $stmt->execute($params);
            header("Location: user_management.php?section=gestion-users&message=Utilisateur modifié avec succès");
            exit;
        }
        if (isset($_POST['delete_user'])) {
            $user_id = intval($_POST['user_id']);
            $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ? AND user_id != ?"); // Empêche la suppression de l'admin connecté
            $stmt->execute([$user_id, $_SESSION['user_id']]);
            header("Location: user_management.php?section=gestion-users&message=Utilisateur supprimé");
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
    <title>Gestion des Utilisateurs - Male-Fashion</title>
    <meta name="description" content="Gérez les utilisateurs de votre e-commerce.">
    <meta name="keywords" content="gestion utilisateurs, admin, e-commerce">

    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <link rel="stylesheet" href="css/elegant-icons.css">
    <link rel="stylesheet" href="css/style.css">

    <style>
        body {
            background-color: #f4f6f9;
            font-family: 'Nunito Sans', sans-serif;
        }
        .container {
            padding: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border: 1px solid #ddd;
        }
        th {
            background-color: #f8f9fa;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .btn {
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Gestion des Utilisateurs</h2>
        <?php if (isset($_GET['message'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_GET['message']); ?></div>
        <?php endif; ?>

        <!-- Formulaire d'ajout d'utilisateur -->
        <h4>Ajouter un utilisateur</h4>
        <form method="post" class="mb-4">
            <div class="form-group">
                <label for="username">Nom d'utilisateur :</label>
                <input type="text" id="username" name="username" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="email">Email :</label>
                <input type="email" id="email" name="email" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="role">Rôle :</label>
                <select id="role" name="role" class="form-select" required>
                    <option value="user">Utilisateur</option>
                    <option value="admin">Administrateur</option>
                </select>
            </div>
            <div class="form-group">
                <label for="password">Mot de passe :</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>
            <button type="submit" name="add_user" class="btn btn-primary">Ajouter</button>
        </form>

        <!-- Liste des utilisateurs -->
        <h4>Liste des Utilisateurs</h4>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom d'utilisateur</th>
                    <th>Email</th>
                    <th>Rôle</th>
                    <th>Date de création</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo $user['user_id']; ?></td>
                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo htmlspecialchars($user['role']); ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?></td>
                        <td>
                            <form method="post" style="display:inline;" class="mb-2">
                                <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" class="form-control mb-2" placeholder="Nouveau nom">
                                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" class="form-control mb-2" placeholder="Nouvel email">
                                <select name="role" class="form-select mb-2">
                                    <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>Utilisateur</option>
                                    <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Administrateur</option>
                                </select>
                                <input type="password" name="password" class="form-control mb-2" placeholder="Nouveau mot de passe (laisser vide pour ne pas changer)">
                                <button type="submit" name="modify_user" class="btn btn-warning btn-sm">Modifier</button>
                            </form>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                <button type="submit" name="delete_user" class="btn btn-danger btn-sm" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?');">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/jquery-3.3.1.min.js"></script>
</body>
</html>
<?php
ob_end_flush();
?>