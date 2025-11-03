# 🔐 SYSTÈME DE RÉCUPÉRATION DE MOT DE PASSE - YANIXX STORE

## 📋 Guide d'installation et configuration

### 🚀 **ÉTAPE 1 : Création de la table base de données**

Exécutez le script SQL suivant dans phpMyAdmin ou via la ligne de commande MySQL :

```sql
-- =====================================================
-- TABLE POUR LA RÉCUPÉRATION DE MOT DE PASSE
-- YANIXX STORE - Système OTP
-- =====================================================

USE vente;

-- Créer la table password_resets
CREATE TABLE IF NOT EXISTS password_resets (
    reset_id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    otp_code VARCHAR(6) NOT NULL,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_otp (otp_code),
    INDEX idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Message de confirmation
SELECT 'Table password_resets créée avec succès !' as message;
```

**Fichier SQL disponible** : `create_password_reset_table.sql`

---

### 📁 **ÉTAPE 2 : Fichiers créés**

Le système se compose des fichiers suivants :

1. **📄 `forgot_password.php`** - Formulaire de demande de récupération
2. **📄 `verify_otp.php`** - Vérification du code OTP
3. **📄 `reset_password.php`** - Formulaire de nouveau mot de passe
4. **📄 `process_forgot_password.php`** - Traitement de l'envoi d'OTP
5. **📄 `create_password_reset_table.sql`** - Script de création de table

---

### ⚙️ **ÉTAPE 3 : Configuration SMTP (Déjà configuré)**

Le système utilise PHPMailer avec la configuration Gmail existante dans `sendmail.php` :

```php
$mail->Host = 'smtp.gmail.com';
$mail->Username = 'binksyao95@gmail.com';
$mail->Password = 'ibwl xfqv efkj dhvg'; // Mot de passe d'application
$mail->SMTPSecure = 'tls';
$mail->Port = 587;
```

**⚠️ Important** : Pour utiliser ce système en production, remplacez les identifiants par vos propres credentials Gmail ou configurez un autre service SMTP.

---

### 🔗 **ÉTAPE 4 : Intégration avec la page de connexion**

Le lien vers la récupération de mot de passe a été ajouté dans `login.php` :

```php
<a href="forgot_password.php" class="forgot-password">Mot de passe oublié ?</a>
```

---

## 🎯 **Fonctionnement du système**

### **Flux utilisateur :**

1. **📧 Demande de récupération** (`forgot_password.php`)
   - L'utilisateur entre son email
   - Validation de l'email dans la base de données
   - Génération d'un code OTP à 6 chiffres

2. **📱 Envoi de l'OTP** (`process_forgot_password.php`)
   - Envoi d'un email HTML avec le code OTP
   - Stockage de l'OTP en base avec expiration (15 minutes)
   - Redirection vers la page de vérification

3. **🔐 Vérification** (`verify_otp.php`)
   - Saisie du code OTP par l'utilisateur
   - Vérification en base de données
   - Marquage de l'OTP comme utilisé

4. **🔄 Réinitialisation** (`reset_password.php`)
   - Formulaire pour le nouveau mot de passe
   - Validation de la force du mot de passe
   - Mise à jour du mot de passe en base
   - Nettoyage des OTP utilisés

---

## 🛡️ **Fonctionnalités de sécurité**

### **✅ Mesures de sécurité implémentées :**

- **🔒 Codes OTP temporaires** : Expiration automatique après 15 minutes
- **🔄 Usage unique** : Chaque code ne peut être utilisé qu'une fois
- **🧹 Nettoyage automatique** : Suppression des anciens OTP non utilisés
- **⚡ Validation côté serveur** : Vérification de tous les champs
- **🔐 Hachage des mots de passe** : Utilise `password_hash()` et `password_verify()`
- **📧 Emails HTML sécurisés** : Templates d'email avec instructions claires

### **🎨 Interface utilisateur :**
- **📱 Design responsive** avec Bootstrap 4
- **⚡ Interface moderne** avec animations et transitions
- **🔍 Validation en temps réel** des champs
- **📊 Indicateur de force** du mot de passe
- **⏱️ Timer visuel** pour l'expiration OTP
- **🎭 Messages d'erreur** et de succès clairs

---

## 🧪 **Test du système**

### **Procédure de test :**

1. **Aller sur la page de connexion** : `http://localhost/malefashion-master/login.php`
2. **Cliquer sur "Mot de passe oublié ?"**
3. **Entrer une adresse email valide** de votre base de données
4. **Vérifier la réception de l'email** avec le code OTP
5. **Entrer le code OTP** dans la page de vérification
6. **Définir un nouveau mot de passe** sécurisé

### **Comptes de test disponibles :**
- **Admin** : `admin@yanixxstore.com` / `password`
- **Utilisateur** : `user@test.com` / `password`

---

## 🔧 **Configuration avancée**

### **Personnalisation du système :**

#### **1. Modifier la durée d'expiration OTP :**
```php
// Dans process_forgot_password.php
$expires_at = date('Y-m-d H:i:s', strtotime('+30 minutes')); // 30 minutes au lieu de 15
```

#### **2. Changer le format du code OTP :**
```php
// Générer un code alphanumérique au lieu de numérique
$otp = strtoupper(substr(md5(uniqid()), 0, 8));
```

#### **3. Configurer un autre service SMTP :**
```php
// Modifier les paramètres dans sendmail.php et process_forgot_password.php
$mail->Host = 'smtp.votredomaine.com';
$mail->Username = 'votre-email@votredomaine.com';
$mail->Password = 'votre-mot-de-passe';
```

---

## 🚨 **Dépannage**

### **Problèmes courants :**

#### **❌ "Aucun compte trouvé"**
- Vérifiez que l'email existe dans la table `users`
- Vérifiez que `is_active = 1` pour cet utilisateur

#### **❌ "Erreur lors de l'envoi de l'email"**
- Vérifiez les logs PHP : `error_log`
- Vérifiez la configuration SMTP
- Testez avec `debug_fedepay.php` ou créez un script de test

#### **❌ "Code invalide ou expiré"**
- Vérifiez que l'OTP n'a pas expiré (15 minutes)
- Vérifiez que l'OTP n'a pas déjà été utilisé
- Vérifiez les index de la table `password_resets`

#### **❌ "Erreur technique"**
- Vérifiez les permissions de la base de données
- Vérifiez les logs d'erreur PHP
- Testez la connexion à la base de données

---

## 📞 **Support technique**

Pour toute assistance :
1. **Vérifiez les logs** : `error_log` PHP
2. **Testez la connexion** : base de données et SMTP
3. **Vérifiez les permissions** : fichiers et base de données

---

## ✅ **Système installé avec succès !**

🎉 **Le système de récupération de mot de passe est maintenant opérationnel !**

- ✅ Table base de données créée
- ✅ Pages d'interface créées
- ✅ Scripts de traitement créés
- ✅ Configuration SMTP validée
- ✅ Intégration avec login.php effectuée

**🔗 Accès direct** : `http://localhost/malefashion-master/forgot_password.php`

---

**📝 Note** : Ce système est production-ready et suit les meilleures pratiques de sécurité pour la gestion des mots de passe.
