<?php
require_once 'config.php';

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$userName = $_SESSION['username'];

global $pdo;
try {
    if (!$pdo) {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $title = $_POST['title'];
        $content = $_POST['content'];
        $image = $_FILES['image']['name'] ? $_FILES['image']['name'] : null;

        // Gestion de l'upload de l'image
        if ($image) {
            $target_dir = "uploads/";
            $target_file = $target_dir . basename($image);
            move_uploaded_file($_FILES['image']['tmp_name'], $target_file);
        }

        $stmt = $pdo->prepare("INSERT INTO blogs (user_id, title, content, image, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$userId, $title, $content, $image]);
        header("Location: dashboard.php?message=Blog+ajouté+avec+succès");
        exit();
    }
} catch (PDOException $e) {
    echo "Erreur : " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un Blog - <?php echo $userName; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 font-sans">
    <div class="container mx-auto p-6">
        <h1 class="text-3xl font-bold mb-6">Ajouter un Blog - <?php echo $userName; ?></h1>
        <?php if (isset($_GET['message'])): ?>
            <p class="text-green-500 mb-4"><?php echo htmlspecialchars($_GET['message']); ?></p>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data" class="bg-white p-6 rounded shadow-md">
            <div class="mb-4">
                <label for="title" class="block text-sm font-medium text-gray-700">Titre</label>
                <input type="text" name="title" id="title" class="mt-1 p-2 w-full border rounded" required>
            </div>
            <div class="mb-4">
                <label for="content" class="block text-sm font-medium text-gray-700">Contenu</label>
                <textarea name="content" id="content" class="mt-1 p-2 w-full border rounded" rows="5" required></textarea>
            </div>
            <div class="mb-4">
                <label for="image" class="block text-sm font-medium text-gray-700">Image (optionnel)</label>
                <input type="file" name="image" id="image" class="mt-1 p-2 w-full border rounded">
            </div>
            <button type="submit" class="bg-blue-500 text-white p-2 rounded">Ajouter le Blog</button>
            <a href="dashboard.php" class="bg-red-500 text-white p-2 rounded ml-2 inline-block">Annuler</a>
        </form>
    </div>
</body>
</html>