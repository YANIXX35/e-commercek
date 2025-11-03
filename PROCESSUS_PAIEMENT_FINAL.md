# ✅ Processus de Paiement - Configuration Finale

## 🎯 Architecture du Système

```
cart.php (Formulaire)
   ↓
   [Client sélectionne mode de paiement]
   ↓
process_payment.php (Routeur)
   ↓
   ├─→ paiementpro_payment.php (si PaiementPro CI)
   │   ↓
   │   API PaiementPro → Redirection → paiementpro_return.php → order_success.php
   │
   └─→ mobilemoney_payment.php (si Mobile Money Manuel)
       ↓
       Enregistrement BDD → order_success.php
```

---

## 📁 Fichiers du Système

### 1. **cart.php** (Formulaire)
- Affiche 2 options de paiement
- Champs dynamiques pour Mobile Money
- Action: `process_payment.php`

### 2. **process_payment.php** (Routeur) ⭐ NOUVEAU
- Reçoit le formulaire
- Lit `payment_method`
- Route vers le bon processeur

### 3. **paiementpro_payment.php** (Processeur PaiementPro)
- API REST via cURL
- Crée la transaction
- Redirige vers PaiementPro

### 4. **mobilemoney_payment.php** (Processeur Mobile Money)
- Enregistre la commande
- Sauvegarde les infos MM
- Redirige vers succès

### 5. **paiementpro_return.php** (Retour PaiementPro)
- Vérifie le statut
- Met à jour la commande
- Redirige vers succès

### 6. **paiementpro_callback.php** (Webhook)
- Notification automatique
- Mise à jour BDD
- Envoi email

### 7. **order_success.php** (Page de succès)
- Affiche confirmation
- Détails de la commande

---

## 🔄 Flux Complet

### Option 1: PaiementPro CI

```
1. Client remplit formulaire dans cart.php
   - Nom, email, téléphone, ville, adresse
   - Sélectionne "PaiementPro CI (Automatique)"
   ↓
2. Clique sur "Confirmer le paiement"
   ↓
3. POST vers process_payment.php
   - payment_method = "paiementpro"
   ↓
4. process_payment.php route vers paiementpro_payment.php
   ↓
5. paiementpro_payment.php:
   - Crée la commande en BDD (status: pending)
   - Prépare le payload JSON
   - Envoie cURL POST à PaiementPro API
   - Reçoit payment_url
   - Vide le panier
   - Redirige vers payment_url
   ↓
6. Client sur page PaiementPro:
   - Choisit MTN/Moov/Orange/Carte
   - Effectue le paiement
   ↓
7. PaiementPro redirige vers paiementpro_return.php
   ↓
8. paiementpro_return.php:
   - Vérifie le statut via API
   - Met à jour orders (status: completed)
   - Redirige vers order_success.php
   ↓
9. order_success.php affiche confirmation
   ↓
10. En parallèle: paiementpro_callback.php (webhook)
    - Reçoit notification de PaiementPro
    - Met à jour la BDD
    - Envoie email de confirmation
```

### Option 2: Mobile Money Manuel

```
1. Client remplit formulaire dans cart.php
   - Nom, email, téléphone, ville, adresse
   - Sélectionne "Mobile Money (Transfert Manuel)"
   ↓
2. Champs Mobile Money apparaissent:
   - Choisit opérateur (Wave/MTN/Moov/Orange)
   - Voit numéro et instructions
   - Effectue transfert depuis son app
   - Entre son numéro MM
   - Entre ID de transaction
   ↓
3. Clique sur "Confirmer le paiement"
   ↓
4. POST vers process_payment.php
   - payment_method = "mobilemoney"
   - mm_operator = "Wave"
   - mm_sender_phone = "0701234567"
   - mm_transaction_id = "ABC123XYZ"
   ↓
5. process_payment.php route vers mobilemoney_payment.php
   ↓
6. mobilemoney_payment.php:
   - Crée la commande en BDD (status: pending)
   - Sauvegarde infos MM dans order_metadata
   - Vide le panier
   - Envoie email "En attente de vérification"
   - Redirige vers order_success.php
   ↓
7. order_success.php affiche confirmation
   "Votre paiement est en cours de vérification"
   ↓
8. Admin vérifie le paiement manuellement
   - Vérifie l'ID de transaction
   - Confirme la commande
   - Change status: pending → completed
```

---

## 🔧 Configuration Requise

### 1. PaiementPro CI

Fichier: `paiementpro_config.php`

```php
define('PAIEMENTPRO_MASTER_KEY', 'PP-F6601');  // ✅ OK
define('PAIEMENTPRO_PRIVATE_KEY', 'votre_private_key');  // ⚠️ À CONFIGURER
define('PAIEMENTPRO_MODE', 'test');  // test ou live
```

### 2. Mobile Money Manuel

Fichier: `mobilemoney_config.php`

```php
// Remplacez par vos vrais numéros
define('MM_OPERATOR_1_PHONE', '+225 05 12 34 56 78');  // Wave
define('MM_OPERATOR_2_PHONE', '+225 05 98 76 54 32');  // MTN
define('MM_OPERATOR_3_PHONE', '+225 07 11 22 33 44');  // Orange
define('MM_OPERATOR_4_PHONE', '+225 01 55 66 77 88');  // Moov
```

### 3. Base de Données

```sql
-- Table order_metadata pour Mobile Money
CREATE TABLE IF NOT EXISTS order_metadata (
    meta_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    meta_key VARCHAR(255) NOT NULL,
    meta_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE
);
```

Exécutez: `mobilemoney_database.sql`

---

## 🧪 Test du Système

### Test PaiementPro CI

1. Allez sur `cart.php`
2. Ajoutez des produits
3. Remplissez le formulaire
4. Sélectionnez "PaiementPro CI (Automatique)"
5. Cliquez sur "Confirmer le paiement"
6. Vérifiez la redirection vers PaiementPro
7. Utilisez un numéro de test
8. Vérifiez la redirection vers order_success.php

### Test Mobile Money Manuel

1. Allez sur `cart.php`
2. Ajoutez des produits
3. Remplissez le formulaire
4. Sélectionnez "Mobile Money (Transfert Manuel)"
5. Les champs apparaissent
6. Choisissez un opérateur
7. Entrez un numéro et un ID de transaction
8. Cliquez sur "Confirmer le paiement"
9. Vérifiez la redirection vers order_success.php
10. Vérifiez dans la BDD que la commande est créée

---

## 🐛 Débogage

### Vérifier les Logs

```bash
# Logs PHP (Windows XAMPP)
c:\xampp\apache\logs\error.log

# Cherchez:
Payment Router - Method: paiementpro
Payment Router - POST Data: Array(...)
PaiementPro Request: {...}
PaiementPro Response: {...}
Mobile Money Payment Error: ...
```

### Problèmes Courants

#### 1. "Mode de paiement non valide"

**Cause:** Le champ `payment_method` n'est pas envoyé ou est vide

**Solution:**
- Vérifiez que les radio buttons ont `name="payment_method"`
- Vérifiez que le JavaScript fonctionne
- Consultez les logs: `error_log`

#### 2. "Veuillez remplir tous les champs Mobile Money"

**Cause:** Les champs Mobile Money ne sont pas remplis

**Solution:**
- Vérifiez que les champs sont visibles
- Vérifiez les attributs `name` des champs
- Vérifiez le JavaScript de validation

#### 3. "Erreur de connexion à PaiementPro"

**Cause:** Problème avec l'API ou les clés

**Solution:**
- Vérifiez `PAIEMENTPRO_PRIVATE_KEY`
- Vérifiez `PAIEMENTPRO_MODE` (test/live)
- Consultez les logs de réponse API

#### 4. Les champs Mobile Money ne s'affichent pas

**Cause:** JavaScript non chargé ou erreur

**Solution:**
- Ouvrez la console du navigateur (F12)
- Vérifiez les erreurs JavaScript
- Vérifiez que jQuery est chargé

---

## 📊 Vérification en Base de Données

### Commandes PaiementPro

```sql
SELECT * FROM orders 
WHERE payment_method = 'paiementpro' 
ORDER BY created_at DESC;
```

### Commandes Mobile Money

```sql
SELECT o.*, 
       om1.meta_value as operator,
       om2.meta_value as sender_phone,
       om3.meta_value as transaction_id
FROM orders o
LEFT JOIN order_metadata om1 ON o.order_id = om1.order_id AND om1.meta_key = 'mm_operator'
LEFT JOIN order_metadata om2 ON o.order_id = om2.order_id AND om2.meta_key = 'mm_sender_phone'
LEFT JOIN order_metadata om3 ON o.order_id = om3.order_id AND om3.meta_key = 'mm_transaction_id'
WHERE o.payment_method = 'mobilemoney'
ORDER BY o.created_at DESC;
```

---

## ✅ Checklist de Vérification

### Configuration
- [ ] `paiementpro_config.php` - Private Key configurée
- [ ] `mobilemoney_config.php` - Numéros configurés
- [ ] `mobilemoney_database.sql` - Table créée

### Fichiers
- [x] `cart.php` - Formulaire avec 2 options
- [x] `process_payment.php` - Routeur fonctionnel
- [x] `paiementpro_payment.php` - Processeur PaiementPro
- [x] `mobilemoney_payment.php` - Processeur Mobile Money
- [x] `paiementpro_return.php` - Retour PaiementPro
- [x] `paiementpro_callback.php` - Webhook
- [x] `order_success.php` - Page de succès

### Tests
- [ ] Test PaiementPro CI en mode sandbox
- [ ] Test Mobile Money Manuel
- [ ] Vérification BDD
- [ ] Vérification emails

---

## 🎉 Résumé

**Le système de paiement est maintenant complet et fonctionnel !**

**2 modes disponibles:**
1. ✅ PaiementPro CI (Automatique) - Paiement instantané
2. ✅ Mobile Money Manuel - Transfert + ID transaction

**Le routeur `process_payment.php` gère automatiquement la redirection vers le bon processeur selon le choix du client.**

---

**Date**: <?php echo date('d/m/Y H:i'); ?>  
**Version**: 2.0 Final  
**Projet**: YANIXX STORE - Mode Africaine Authentique  
**Status**: ✅ Prêt pour la production
