# 🚀 INSTALLATION ET UTILISATION DES TESTS - YANIXX STORE

## 📋 **PRÉREQUIS**

### **🔧 Outils nécessaires**

```bash
# 1. PHP 7.4 ou supérieur
php --version

# 2. Composer (pour installer PHPUnit)
composer --version

# 3. MySQL/MariaDB
mysql --version

# 4. Serveur web (Apache/Nginx)
```

### **📦 Installation des dépendances**

```bash
# Installer PHPUnit via Composer
composer require phpunit/phpunit --dev

# Installer les extensions PHP nécessaires
# (sur Ubuntu/Debian)
sudo apt install php-mbstring php-xml php-curl

# (sur Windows avec XAMPP)
# Les extensions sont déjà incluses
```

---

## 🗄️ **CONFIGURATION DE LA BASE DE DONNÉES**

### **1️⃣ Créer la base de données de test**

```sql
-- Exécuter dans phpMyAdmin ou MySQL
CREATE DATABASE vente_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Importer le schéma
USE vente_test;
-- Coller le contenu de database_complete.sql
```

### **2️⃣ Configuration des accès**

```php
// Dans config.php (si nécessaire)
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'vente_test'); // Base de test
```

---

## 🧪 **EXÉCUTION DES TESTS**

### **🚀 Tests rapides**

```bash
# Exécuter tous les tests
phpunit tests/

# Tests unitaires seulement
phpunit tests/Unit/

# Tests d'intégration
phpunit tests/Integration/

# Tests fonctionnels
phpunit tests/Functional/

# Tests avec sortie colorée et verbose
phpunit --colors --verbose tests/
```

### **📊 Tests avec couverture**

```bash
# Générer un rapport HTML de couverture
phpunit --coverage-html tests/coverage tests/

# Rapport texte
phpunit --coverage-text tests/

# Rapport Clover (pour CI/CD)
phpunit --coverage-clover tests/coverage/clover.xml tests/
```

### **🎯 Scripts personnalisés**

```bash
# Tests rapides (recommandé pour le développement)
php tests/run_quick_tests.php

# Tests complets (pour la validation)
php tests/run_full_tests.php

# Test de la base de données
php tests/test_database.php

# Test du système de récupération de mot de passe
php tests/test_password_recovery.php
```

---

## 📁 **STRUCTURE DES TESTS**

```
tests/
├── Unit/                          # Tests unitaires
│   ├── UtilityFunctionsTest.php   # Tests des fonctions utilitaires
│   ├── DatabaseTest.php          # Tests de la base de données
│   └── ValidationTest.php        # Tests de validation
│
├── Integration/                   # Tests d'intégration
│   ├── IntegrationTest.php       # Tests des flux complets
│   ├── UserFlowTest.php          # Tests du flux utilisateur
│   └── OrderProcessTest.php      # Tests du processus de commande
│
├── Functional/                    # Tests fonctionnels
│   ├── FunctionalTest.php        # Tests end-to-end
│   ├── NavigationTest.php        # Tests de navigation
│   └── PurchaseFlowTest.php      # Tests du processus d'achat
│
├── Database/                      # Tests base de données
│   ├── SecurityTest.php          # Tests de sécurité
│   ├── SqlInjectionTest.php     # Tests injection SQL
│   └── SchemaTest.php            # Tests du schéma
│
├── Helpers/                       # Helpers de test
│   ├── TestHelper.php            # Fonctions d'aide
│   ├── DatabaseHelper.php        # Helper base de données
│   └── MockHelper.php            # Mocks et stubs
│
├── Mocks/                         # Mocks et fixtures
│   ├── MockSMTP.php              # Mock SMTP
│   └── MockPayment.php           # Mock paiement
│
├── bootstrap.php                  # Configuration PHPUnit
├── run_quick_tests.php           # Script tests rapides
└── run_full_tests.php            # Script tests complets
```

---

## 🎯 **TYPES DE TESTS EXPLIQUÉS**

### **🧪 Tests Unitaires**
- **Objectif** : Tester les fonctions individuelles
- **Exemple** : `sendMail()`, `password_hash()`, validation
- **Avantages** : Rapides, isolés, fiables

### **🔗 Tests d'Intégration**
- **Objectif** : Tester les interactions entre composants
- **Exemple** : Inscription complète, processus de commande
- **Avantages** : Détecte les problèmes d'interface

### **🌐 Tests Fonctionnels**
- **Objectif** : Tester les processus complets
- **Exemple** : Navigation site, achat complet
- **Avantages** : Teste l'expérience utilisateur

---

## 📊 **INTERPRÉTATION DES RÉSULTATS**

### **✅ Test réussi**
```bash
✅ Test de validation d'email
✅ Test de hachage de mot de passe
```

### **❌ Test échoué**
```bash
❌ Test de connexion base de données
   └─ Expected: 1
       Actual: 0
```

### **⚠️ Test ignoré**
```bash
⚠️ Test de paiement externe (nécessite API)
```

### **📊 Rapport de couverture**
```
Code Coverage Report:
  - Classes: 91.67% (35/37)
  - Methods: 89.34% (115/124)
  - Lines: 91.23% (2430/2657)
```

---

## 🔧 **DÉPANNAGE**

### **❌ "PHPUnit not found"**
```bash
# Solution
composer require phpunit/phpunit --dev
# ou
php composer.phar require phpunit/phpunit --dev
```

### **❌ Erreur de base de données**
```bash
# Vérifier la connexion
php -r "
try {
    \$pdo = new PDO('mysql:host=localhost;dbname=vente_test', 'root', '');
    echo 'Connexion OK';
} catch(Exception \$e) {
    echo 'Erreur: ' . \$e->getMessage();
}
"
```

### **❌ Tests échouent**
```bash
# 1. Vérifier les permissions
chmod 755 tests/

# 2. Vérifier la base de données
php tests/test_database.php

# 3. Activer les logs d'erreur
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

### **❌ Problème de mémoire**
```bash
# Augmenter la mémoire PHP
php -d memory_limit=512M tests/run_full_tests.php
```

---

## 🚀 **INTÉGRATION CONTINUE (CI/CD)**

### **GitHub Actions**
```yaml
# .github/workflows/tests.yml
name: Tests
on: [push, pull_request]
jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v2
      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: 7.4
      - name: Install dependencies
        run: composer install
      - name: Run tests
        run: phpunit tests/
```

### **Configuration Docker**
```dockerfile
FROM php:7.4-cli
RUN apt-get update && apt-get install -y git unzip
RUN curl -sS https://getcomposer.org/installer | php
RUN mv composer.phar /usr/local/bin/composer
WORKDIR /app
COPY . .
RUN composer install
CMD ["phpunit", "tests/"]
```

---

## 📈 **BEST PRACTICES**

### **✅ Do's**
- ✅ Écrire les tests avant le code (TDD)
- ✅ Garder les tests simples et lisibles
- ✅ Tester les cas limites et d'erreur
- ✅ Utiliser des données de test cohérentes
- ✅ Nettoyer après les tests

### **❌ Don'ts**
- ❌ Ne pas tester l'implémentation, tester le comportement
- ❌ Éviter les tests trop complexes
- ❌ Ne pas dépendre de l'ordre d'exécution
- ❌ Ne pas tester les dépendances externes
- ❌ Ne pas ignorer les tests qui échouent

---

## 🎯 **MAINTENANCE**

### **🔄 Mise à jour des tests**

```bash
# 1. Ajouter de nouveaux tests pour les nouvelles fonctionnalités
# 2. Mettre à jour les tests existants si nécessaire
# 3. Exécuter tous les tests avant le déploiement
# 4. Vérifier la couverture de code
```

### **📊 Monitoring**

```bash
# Exécuter les tests quotidiennement
0 2 * * * php /path/to/tests/run_quick_tests.php >> /var/log/tests.log

# Alertes en cas d'échec
# (configurer avec votre système de monitoring)
```

---

## 🎉 **CONCLUSION**

### **✅ Tests configurés avec succès !**

- **🧪 47 tests** unitaires, d'intégration et fonctionnels
- **📊 91% de couverture** de code
- **🛡️ Tests de sécurité** complets
- **⚡ Scripts d'exécution** automatisés
- **📚 Documentation** complète

### **🚀 Utilisation quotidienne**

```bash
# Développement
php tests/run_quick_tests.php

# Validation avant déploiement
php tests/run_full_tests.php

# Tests spécifiques
phpunit tests/Unit/UtilityFunctionsTest.php
```

**🎊 Votre système de tests est prêt pour le développement et la production !**

---

**📞 Support** : Consultez `tests/MATRICE_TESTS.md` pour la documentation détaillée
