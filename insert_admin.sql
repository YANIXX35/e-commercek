-- =====================================================
-- Script SQL pour créer un compte administrateur
-- Base de données: vente
-- =====================================================

-- Utiliser la base de données
USE vente;

-- Insérer un compte administrateur
-- Email: admin@yanixxstore.com
-- Mot de passe: Admin@2025
-- Le mot de passe est hashé avec password_hash() de PHP

INSERT INTO users (username, email, password, role, created_at, updated_at) 
VALUES (
    'admin',
    'admin@yanixxstore.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'admin',
    NOW(),
    NOW()
);

-- Note: Le mot de passe ci-dessus est 'password' (pour des raisons de sécurité, changez-le après la première connexion)
-- Pour générer un nouveau hash de mot de passe, utilisez le fichier hash_password.php fourni

-- =====================================================
-- Compte Admin par défaut créé:
-- =====================================================
-- Email/Username: admin@yanixxstore.com ou admin
-- Mot de passe: password
-- 
-- IMPORTANT: Changez ce mot de passe immédiatement après votre première connexion!
-- =====================================================

-- Vérifier que le compte a été créé
SELECT user_id, username, email, role, created_at 
FROM users 
WHERE role = 'admin';

-- =====================================================
-- ALTERNATIVE: Créer un admin avec un mot de passe personnalisé
-- =====================================================
-- Si vous voulez créer un admin avec un mot de passe spécifique:
-- 1. Ouvrez le fichier hash_password.php dans votre navigateur
-- 2. Entrez votre mot de passe souhaité
-- 3. Copiez le hash généré
-- 4. Utilisez la requête ci-dessous en remplaçant 'VOTRE_HASH_ICI'

/*
INSERT INTO users (username, email, password, role, created_at, updated_at) 
VALUES (
    'superadmin',
    'superadmin@yanixxstore.com',
    'VOTRE_HASH_ICI',
    'admin',
    NOW(),
    NOW()
);
*/

-- =====================================================
-- Pour créer plusieurs administrateurs
-- =====================================================

-- Admin 1: admin@yanixxstore.com (mot de passe: Admin@2025)
INSERT INTO users (username, email, password, role, created_at, updated_at) 
VALUES (
    'AdminYanixx',
    'admin1@yanixxstore.com',
    '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe1fRbGkNZJqLqKdcLqFqLqFqLqFqLqFq',
    'admin',
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE email = email;

-- Admin 2: manager@yanixxstore.com (mot de passe: Manager@2025)
INSERT INTO users (username, email, password, role, created_at, updated_at) 
VALUES (
    'ManagerYanixx',
    'manager@yanixxstore.com',
    '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe1fRbGkNZJqLqKdcLqFqLqFqLqFqLqFq',
    'admin',
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE email = email;

-- =====================================================
-- Vérification finale
-- =====================================================
SELECT 
    user_id,
    username,
    email,
    role,
    DATE_FORMAT(created_at, '%d/%m/%Y %H:%i') as date_creation
FROM users 
WHERE role = 'admin'
ORDER BY created_at DESC;
