<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Vous devez être connecté']);
    exit();
}

global $pdo;
if (!$pdo) {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
}

$userId = $_SESSION['user_id'];

// LIKE/UNLIKE un article
if (isset($_POST['action']) && $_POST['action'] === 'toggle_like') {
    $postId = intval($_POST['post_id']);
    
    // Vérifier si l'utilisateur a déjà liké
    $stmt = $pdo->prepare("SELECT like_id FROM blog_likes WHERE post_id = ? AND user_id = ?");
    $stmt->execute([$postId, $userId]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Unlike
        $stmt = $pdo->prepare("DELETE FROM blog_likes WHERE post_id = ? AND user_id = ?");
        $stmt->execute([$postId, $userId]);
        
        $stmt = $pdo->prepare("UPDATE blog_posts SET likes_count = likes_count - 1 WHERE post_id = ?");
        $stmt->execute([$postId]);
        
        $liked = false;
    } else {
        // Like
        $stmt = $pdo->prepare("INSERT INTO blog_likes (post_id, user_id) VALUES (?, ?)");
        $stmt->execute([$postId, $userId]);
        
        $stmt = $pdo->prepare("UPDATE blog_posts SET likes_count = likes_count + 1 WHERE post_id = ?");
        $stmt->execute([$postId]);
        
        $liked = true;
    }
    
    // Récupérer le nouveau nombre de likes
    $stmt = $pdo->prepare("SELECT likes_count FROM blog_posts WHERE post_id = ?");
    $stmt->execute([$postId]);
    $likesCount = $stmt->fetchColumn();
    
    echo json_encode(['success' => true, 'liked' => $liked, 'likes_count' => $likesCount]);
    exit();
}

// AJOUTER un commentaire
if (isset($_POST['action']) && $_POST['action'] === 'add_comment') {
    $postId = intval($_POST['post_id']);
    $comment = trim($_POST['comment']);
    
    if (empty($comment)) {
        echo json_encode(['success' => false, 'message' => 'Le commentaire ne peut pas être vide']);
        exit();
    }
    
    $stmt = $pdo->prepare("INSERT INTO blog_comments (post_id, user_id, comment) VALUES (?, ?, ?)");
    $stmt->execute([$postId, $userId, $comment]);
    
    $stmt = $pdo->prepare("UPDATE blog_posts SET comments_count = comments_count + 1 WHERE post_id = ?");
    $stmt->execute([$postId]);
    
    // Récupérer le commentaire avec le nom de l'utilisateur
    $stmt = $pdo->prepare("SELECT bc.*, u.username FROM blog_comments bc LEFT JOIN users u ON bc.user_id = u.user_id WHERE bc.comment_id = ?");
    $stmt->execute([$pdo->lastInsertId()]);
    $newComment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'comment' => $newComment]);
    exit();
}

echo json_encode(['success' => false, 'message' => 'Action invalide']);
?>
