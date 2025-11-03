# 📊 Guide des Dashboards - YANIXX STORE

## 🎯 Vue d'ensemble

Le système dispose maintenant de **deux dashboards distincts** avec des privilèges différenciés :

### 1. 👤 Dashboard Utilisateur (`user_dashboard.php`)
**Accès :** Utilisateurs normaux (role = 'user')

**Fonctionnalités :**
- ✅ Voir ses propres commandes
- ✅ Suivre le statut des commandes (en attente, complétées, annulées)
- ✅ Gérer son profil (modifier nom, email, mot de passe)
- ✅ Voir ses statistiques personnelles
- ✅ Accéder à son panier
- ✅ Gérer sa liste de favoris (wishlist)
- ✅ Accès direct à la boutique
- ✅ Contacter le support

**Statistiques affichées :**
- Nombre total de commandes
- Commandes en attente
- Commandes complétées
- Nombre de favoris

---

### 2. 🛡️ Dashboard Administrateur (`admin_dashboard.php`)
**Accès :** Administrateurs (role = 'admin')

**Fonctionnalités :**
- ✅ Vue d'ensemble complète du site
- ✅ Gestion des utilisateurs (créer, modifier, supprimer)
- ✅ Gestion des produits (ajouter, modifier, supprimer)
- ✅ Gestion des commandes (voir toutes les commandes, changer statuts)
- ✅ Gestion des catégories
- ✅ Gestion du blog
- ✅ Statistiques avancées avec graphiques
- ✅ Voir les produits les plus vendus
- ✅ Suivre les revenus totaux
- ✅ Monitorer les nouveaux utilisateurs

**Statistiques affichées :**
- Nombre total d'utilisateurs
- Produits actifs
- Commandes totales
- Commandes en attente
- Revenu total
- Nombre de catégories
- Nouveaux utilisateurs (7 derniers jours)
- Panier moyen

**Graphiques :**
- Répartition des produits par catégorie (graphique en barres)

---

## 🔐 Création du compte administrateur

### Méthode 1 : Via SQL direct

1. Ouvrez phpMyAdmin
2. Sélectionnez la base de données `vente`
3. Exécutez le fichier `insert_admin.sql` fourni

**OU** exécutez cette requête SQL :

```sql
INSERT INTO users (username, email, password, role, created_at, updated_at) 
VALUES (
    'admin',
    'admin@yanixxstore.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'admin',
    NOW(),
    NOW()
);
```

**Identifiants par défaut :**
- **Email/Username :** `admin@yanixxstore.com` ou `admin`
- **Mot de passe :** `password`

⚠️ **IMPORTANT :** Changez ce mot de passe immédiatement après la première connexion !

---

### Méthode 2 : Créer un admin avec mot de passe personnalisé

1. Ouvrez dans votre navigateur : `http://localhost/malefashion-master/hash_password.php`
2. Entrez votre mot de passe souhaité
3. Cliquez sur "Générer le Hash"
4. Copiez le hash généré
5. Utilisez cette requête SQL en remplaçant `VOTRE_HASH_ICI` :

```sql
INSERT INTO users (username, email, password, role, created_at, updated_at) 
VALUES (
    'superadmin',
    'superadmin@yanixxstore.com',
    'VOTRE_HASH_ICI',
    'admin',
    NOW(),
    NOW()
);
```

---

## 🚀 Connexion

### Pour les utilisateurs normaux :
1. Allez sur `http://localhost/malefashion-master/login.php`
2. Connectez-vous avec vos identifiants
3. Vous serez redirigé vers `user_dashboard.php`

### Pour les administrateurs :
1. Allez sur `http://localhost/malefashion-master/login.php`
2. Connectez-vous avec les identifiants admin
3. Vous serez redirigé vers `admin_dashboard.php`

---

## 📁 Structure des fichiers

```
malefashion-master/
├── user_dashboard.php          # Dashboard utilisateur
├── admin_dashboard.php         # Dashboard administrateur
├── dashboard.php               # Redirecteur automatique
├── login.php                   # Page de connexion
├── register.php                # Page d'inscription
├── gestion.php                 # Gestion des produits (admin)
├── user_management.php         # Gestion des utilisateurs (admin)
├── hash_password.php           # Générateur de hash
├── insert_admin.sql            # Script SQL pour créer admin
└── README_DASHBOARDS.md        # Ce fichier
```

---

## 🔄 Système de redirection automatique

Le fichier `dashboard.php` redirige automatiquement vers le bon dashboard selon le rôle :

```php
if ($_SESSION['role'] === 'admin') {
    header("Location: admin_dashboard.php");
} else {
    header("Location: user_dashboard.php");
}
```

---

## 🎨 Design et Interface

### Dashboard Utilisateur
- **Thème :** Gradient violet moderne
- **Style :** Cards avec effets hover
- **Responsive :** Adapté mobile et tablette
- **Couleurs principales :** #667eea, #764ba2

### Dashboard Administrateur
- **Thème :** Bleu professionnel
- **Style :** Sidebar fixe avec menu de navigation
- **Graphiques :** Chart.js pour visualisations
- **Couleurs principales :** #1e3a8a, #1e40af

---

## 🔧 Configuration requise

### Base de données
Assurez-vous que votre base de données `vente` contient ces tables :
- `users` (avec colonnes : user_id, username, email, password, role, created_at, updated_at)
- `products` (avec colonnes : product_id, name, description, price, stock, category_id, photo, deleted, created_at, updated_at)
- `orders` (avec colonnes : order_id, user_id, status, total_amount, created_at)
- `categories` (avec colonnes : category_id, name)
- `cart` (avec colonnes : cart_id, user_id, product_id)
- `wishlist` (avec colonnes : wishlist_id, user_id, product_id)
- `order_items` (avec colonnes : order_item_id, order_id, product_id)

### Fichiers PHP requis
- `config.php` - Configuration de la base de données
- `sendmail.php` - Système d'envoi d'emails

---

## 📝 Notes importantes

1. **Sécurité :**
   - Tous les mots de passe sont hashés avec `password_hash()`
   - Les sessions sont vérifiées sur chaque page
   - Protection contre les injections SQL avec PDO

2. **Emails :**
   - Un email de confirmation est envoyé à chaque connexion
   - Configurez `sendmail.php` pour activer cette fonctionnalité

3. **Privilèges :**
   - Les utilisateurs normaux ne peuvent voir que leurs propres données
   - Les admins ont accès à toutes les données du système

4. **Personnalisation :**
   - Vous pouvez modifier les couleurs dans les sections `<style>`
   - Les graphiques peuvent être personnalisés dans le code JavaScript

---

## 🆘 Dépannage

### Problème : "Erreur de connexion à la base de données"
**Solution :** Vérifiez les paramètres dans `config.php`

### Problème : "Accès refusé" après connexion
**Solution :** Vérifiez que le rôle est bien défini dans la table `users`

### Problème : Redirection infinie
**Solution :** Videz le cache du navigateur et les cookies

### Problème : Le hash du mot de passe ne fonctionne pas
**Solution :** Utilisez `hash_password.php` pour générer un nouveau hash

---

## 📞 Support

Pour toute question ou problème :
1. Vérifiez ce README
2. Consultez les commentaires dans le code
3. Vérifiez les logs d'erreur PHP

---

## ✅ Checklist de déploiement

- [ ] Base de données `vente` créée
- [ ] Tables créées avec les bonnes colonnes
- [ ] Fichier `config.php` configuré
- [ ] Compte admin créé via SQL
- [ ] Test de connexion utilisateur
- [ ] Test de connexion admin
- [ ] Vérification des redirections
- [ ] Test des fonctionnalités utilisateur
- [ ] Test des fonctionnalités admin
- [ ] Changement du mot de passe admin par défaut

---

**Version :** 1.0  
**Date :** 2025-10-05  
**Auteur :** Système YANIXX STORE
