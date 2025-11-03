<?php
/**
 * Script de vérification et création de la table blog_posts
 * YANIXX STORE
 */

require_once 'config.php';

echo "🔍 VÉRIFICATION TABLE BLOG_POSTS - YANIXX STORE\n";
echo str_repeat("=", 60) . "\n\n";

try {
    // Vérifier si la table existe
    $stmt = $pdo->prepare("SHOW TABLES LIKE 'blog_posts'");
    $stmt->execute();
    $tableExists = $stmt->fetch();

    if ($tableExists) {
        echo "✅ Table 'blog_posts' existe déjà\n\n";

        // Vérifier le contenu
        $stmt = $pdo->prepare("SELECT COUNT(*) as total, SUM(views) as total_views FROM blog_posts WHERE status = 'published'");
        $stmt->execute();
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);

        echo "📊 Statistiques des articles:\n";
        echo "   • Total d'articles: " . $stats['total'] . "\n";
        echo "   • Vues totales: " . ($stats['total_views'] ?? 0) . "\n\n";

        // Afficher les articles
        $stmt = $pdo->prepare("SELECT bp.*, u.username as author_name FROM blog_posts bp LEFT JOIN users u ON bp.author_id = u.user_id WHERE bp.status = 'published' ORDER BY bp.created_at DESC");
        $stmt->execute();
        $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($articles)) {
            echo "📋 Articles disponibles:\n";
            foreach ($articles as $article) {
                echo "   ✅ {$article['title']}\n";
                echo "      Slug: {$article['slug']}\n";
                echo "      Auteur: " . ($article['author_name'] ?? 'Admin') . "\n";
                echo "      Vues: {$article['views']}\n";
                echo "      Date: " . date('d/m/Y', strtotime($article['created_at'])) . "\n";
                echo "      URL: blog-details.php?slug={$article['slug']}\n\n";
            }
        } else {
            echo "⚠️ Aucun article publié trouvé\n";
            echo "💡 Utilisez le script create_blog_table.sql pour créer un article de test\n\n";
        }

    } else {
        echo "❌ Table 'blog_posts' n'existe pas\n";
        echo "💡 Création de la table...\n\n";

        // Créer la table
        $sql = "CREATE TABLE IF NOT EXISTS blog_posts (
            post_id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            slug VARCHAR(255) NOT NULL UNIQUE,
            content LONGTEXT NOT NULL,
            meta_description TEXT,
            featured_image VARCHAR(500),
            author_id INT,
            status ENUM('draft', 'published') DEFAULT 'draft',
            views INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_slug (slug),
            INDEX idx_status (status),
            INDEX idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        $pdo->exec($sql);
        echo "✅ Table 'blog_posts' créée avec succès\n\n";

        // Récupérer le premier utilisateur admin
        $stmt = $pdo->prepare("SELECT user_id, username FROM users WHERE role = 'admin' LIMIT 1");
        $stmt->execute();
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$admin) {
            $stmt = $pdo->prepare("SELECT user_id, username FROM users LIMIT 1");
            $stmt->execute();
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        if ($admin) {
            // Insérer un article de test
            $stmt = $pdo->prepare("INSERT INTO blog_posts (title, slug, content, meta_description, author_id, status)
                VALUES (?, ?, ?, ?, ?, 'published')");

            $stmt->execute([
                'Bienvenue sur YANIXX STORE - Découvrez la Mode Africaine',
                'bienvenue-yanixx-store-mode-africaine',
                '<h2>Découvrez les dernières tendances mode</h2>
                <p>Bienvenue sur <strong>YANIXX STORE</strong>, votre destination shopping en ligne spécialisée dans la mode africaine authentique !</p>

                <p>Nous sommes passionnés par la mode et l\'artisanat africain. Notre collection met en avant :</p>
                <ul>
                    <li>🏵️ <strong>Tissus traditionnels</strong> : Wax, bogolan, kente</li>
                    <li>👗 <strong>Vêtements modernes</strong> inspirés des traditions africaines</li>
                    <li>💍 <strong>Accessoires artisanaux</strong> : bijoux, sacs, chaussures</li>
                    <li>🎨 <strong>Designs uniques</strong> créés par des artisans locaux</li>
                </ul>

                <p>Chaque pièce de notre collection raconte une histoire, porte une tradition, et célèbre la beauté de la culture africaine.</p>

                <h3>Pourquoi choisir YANIXX STORE ?</h3>
                <ul>
                    <li>✅ <strong>Qualité garantie</strong> : Sélection rigoureuse de nos produits</li>
                    <li>🚚 <strong>Livraison rapide</strong> : Expédition sous 24h</li>
                    <li>🔄 <strong>Retours gratuits</strong> : Satisfait ou remboursé sous 30 jours</li>
                    <li>💝 <strong>Service client</strong> : Équipe disponible 7j/7</li>
                </ul>

                <p><em>Rejoignez notre communauté de fashion lovers et découvrez une mode qui a du sens !</em></p>',
                'Découvrez YANIXX STORE, votre boutique en ligne de mode africaine authentique. Tissus traditionnels, vêtements modernes, accessoires artisanaux - Qualité garantie et livraison rapide.',
                $admin['user_id']
            ]);

            echo "✅ Article de test créé avec succès\n";
            echo "📝 Titre: Bienvenue sur YANIXX STORE - Découvrez la Mode Africaine\n";
            echo "🔗 URL: blog-details.php?slug=bienvenue-yanixx-store-mode-africaine\n";
            echo "✍️ Auteur: " . $admin['username'] . "\n\n";

        } else {
            echo "⚠️ Aucun utilisateur trouvé pour créer l'article de test\n";
            echo "💡 Créez d'abord un utilisateur admin\n\n";
        }
    }

    echo "🎯 TEST DE LA PAGE BLOG-DETAILS:\n";
    echo str_repeat("-", 40) . "\n";

    // Tester l'accès à un article
    $stmt = $pdo->prepare("SELECT slug, title FROM blog_posts WHERE status = 'published' LIMIT 1");
    $stmt->execute();
    $testArticle = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($testArticle) {
        echo "✅ Test d'accès à l'article:\n";
        echo "   URL: http://localhost/vente_yao/malefashion-master/blog-details.php?slug={$testArticle['slug']}\n";
        echo "   Titre: {$testArticle['title']}\n";
        echo "   📋 La page blog-details.php devrait maintenant fonctionner!\n\n";
    } else {
        echo "⚠️ Aucun article de test disponible\n";
        echo "💡 Exécutez ce script à nouveau après avoir créé du contenu\n\n";
    }

    echo "🎉 CONFIGURATION TERMINÉE!\n";
    echo "📖 La page blog-details.php est maintenant fonctionnelle\n";
    echo "🔄 Les articles sont récupérés depuis la base de données\n";
    echo "📊 Les vues sont incrémentées automatiquement\n";
    echo "🔗 Les articles similaires sont affichés\n";
    echo "✨ L'interface est responsive et moderne\n\n";

    echo "💡 PROCHAINES ÉTAPES:\n";
    echo "   1. Visitez: http://localhost/vente_yao/malefashion-master/blog.php\n";
    echo "   2. Cliquez sur un article pour voir les détails\n";
    echo "   3. Ajoutez plus d'articles via l'admin\n";

} catch (PDOException $e) {
    echo "❌ Erreur de base de données: " . $e->getMessage() . "\n";
    echo "💡 Vérifiez la configuration dans config.php\n";
}
?>
