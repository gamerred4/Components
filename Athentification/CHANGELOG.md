# 🔄 MISE À JOUR - Nouvelles Fonctionnalités

## 📋 Résumé des Changements

Mise à jour du système d'authentification selon les nouvelles exigences :

### ✅ Nouveaux Champs Table `users`

| Champ | Type | Description | Défaut |
|-------|------|-------------|--------|
| `nom` | VARCHAR(100) | Nom de famille | NULL |
| `prenom` | VARCHAR(100) | Prénom | NULL |
| `nb_try_otp` | INT | Compteur de tentatives OTP | 0 |
| `is_change_password` | TINYINT(1) | Flag changement mot de passe | 0 |

### ✅ Nouvelles Règles de Sécurité

#### 1. **Vérification OTP Inscription** (`status = 'en_attente'`)
- ❌ **3 tentatives échouées** → **SUPPRESSION du compte**
- Le compteur `nb_try_otp` est incrémenté à chaque erreur
- Message : *"Votre compte a été supprimé après 3 tentatives échouées"*

#### 2. **Vérification OTP Reset Password** (`status = 'actif'`)
- ❌ **3 tentatives échouées** → **SUSPENSION du compte** (`status = 'suspendue'`)
- Message : *"Votre compte a été suspendu après 3 tentatives échouées"*

#### 3. **Reset Password en 2 étapes**
- **Étape 1** : Vérification OTP → `is_change_password = 1`
- **Étape 2** : Changement mot de passe → `is_change_password = 0`
- ⚠️ Le changement de mot de passe nécessite `is_change_password = 1`

---

## 🗄️ Migration Base de Données

### Option 1 : Nouveau Schéma Complet

```bash
# Supprimer l'ancienne base (⚠️ perte de données)
mysql -u root -p -e "DROP DATABASE IF EXISTS auth_system;"

# Créer avec le nouveau schéma
mysql -u root -p < backend/database/schema_complete.sql
```

### Option 2 : Migration (Garder les données)

```bash
# Ajouter les nouveaux champs
mysql -u root -p < backend/database/migration_add_user_fields.sql
```

**SQL de Migration :**
```sql
USE auth_system;

ALTER TABLE users
ADD COLUMN nom VARCHAR(100) DEFAULT NULL AFTER email,
ADD COLUMN prenom VARCHAR(100) DEFAULT NULL AFTER nom,
ADD COLUMN nb_try_otp INT NOT NULL DEFAULT 0 AFTER otp_expires_at,
ADD COLUMN is_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER nb_try_otp;
```

---

## 📁 Nouveaux Fichiers

### Backend

1. **`backend/database/schema_complete.sql`**
   - Schéma complet avec tous les nouveaux champs

2. **`backend/database/migration_add_user_fields.sql`**
   - Migration pour ajouter les champs

3. **`backend/src/Models/UserV2.php`**
   - Modèle User mis à jour
   - Nouvelles méthodes :
     - `create()` avec `nom` et `prenom`
     - `incrementOTPTries()`
     - `resetOTPTries()`
     - `enablePasswordChange()`
     - `canChangePassword()`
     - `deleteUser()`
     - `verifyOTP()` retourne tableau détaillé

4. **`backend/src/Services/AuthServiceV2.php`**
   - Service Auth mis à jour
   - Gestion suppression/suspension après 3 tentatives
   - Workflow reset password en 2 étapes

5. **`backend/src/Controllers/AuthControllerV2.php`**
   - Controller mis à jour
   - Validation `nom` et `prenom` optionnels

---

## 🔄 Flux Mis à Jour

### 1️⃣ Inscription avec Nom/Prénom

```
POST /api/register
{
  "email": "user@example.com",
  "password": "SecurePass123",
  "nom": "Dupont",          // NOUVEAU (optionnel)
  "prenom": "Jean"          // NOUVEAU (optionnel)
}

→ Compte créé avec status='en_attente'
→ OTP envoyé par email
→ nb_try_otp = 0
```

### 2️⃣ Vérification OTP Inscription

```
POST /api/verify-otp
{
  "user_id": 1,
  "otp": "123456"
}

SCÉNARIOS :

✅ OTP Correct :
→ nb_try_otp = 0
→ status = 'actif'
→ Réponse : "Compte activé avec succès"

❌ OTP Incorrect (1ère ou 2ème tentative) :
→ nb_try_otp++
→ Réponse : "Code incorrect. Il vous reste X tentative(s)"

❌ OTP Incorrect (3ème tentative) :
→ COMPTE SUPPRIMÉ (status='en_attente')
→ Réponse : "Votre compte a été supprimé. Veuillez vous réinscrire"
```

### 3️⃣ Reset Password - Étape 1 : OTP

```
POST /api/request-password-reset
{
  "email": "user@example.com"
}

→ OTP envoyé
→ nb_try_otp = 0


POST /api/verify-password-otp
{
  "user_id": 1,
  "otp": "654321"
}

SCÉNARIOS :

✅ OTP Correct :
→ nb_try_otp = 0
→ is_change_password = 1  ← NOUVEAU
→ Réponse : "Vous pouvez maintenant changer votre mot de passe"

❌ OTP Incorrect (3ème tentative, status='actif') :
→ status = 'suspendue'
→ Réponse : "Compte suspendu après 3 tentatives. Contactez le support"
```

### 4️⃣ Reset Password - Étape 2 : Nouveau Mot de Passe

```
POST /api/reset-password
{
  "user_id": 1,
  "otp": "654321",
  "new_password": "NewSecurePass456"
}

VALIDATION :

⚠️ Vérifie is_change_password = 1
   Si 0 → Erreur : "Vous devez d'abord vérifier le code OTP"

✅ Si is_change_password = 1 :
→ Mot de passe mis à jour
→ is_change_password = 0  ← Remis à zéro
→ nb_try_otp = 0
→ status = 'actif'
→ Tous les tokens révoqués
→ Email de confirmation envoyé
```

---

## 🔧 Utilisation des Nouvelles Versions

### Remplacer les Anciens Fichiers

Pour utiliser les nouvelles versions, mettez à jour votre `composer.json` ou vos imports :

**Avant :**
```php
use App\Models\User;
use App\Services\AuthService;
use App\Controllers\AuthController;
```

**Après :**
```php
use App\Models\UserV2 as User;
use App\Services\AuthServiceV2 as AuthService;
use App\Controllers\AuthControllerV2 as AuthController;
```

**OU** renommez les fichiers :
```bash
# Sauvegarder les anciens
mv backend/src/Models/User.php backend/src/Models/User_OLD.php
mv backend/src/Services/AuthService.php backend/src/Services/AuthService_OLD.php
mv backend/src/Controllers/AuthController.php backend/src/Controllers/AuthController_OLD.php

# Renommer les nouveaux
mv backend/src/Models/UserV2.php backend/src/Models/User.php
mv backend/src/Services/AuthServiceV2.php backend/src/Services/AuthService.php
mv backend/src/Controllers/AuthControllerV2.php backend/src/Controllers/AuthController.php
```

---

## 🧪 Tests

### Test 1 : Inscription avec Nom/Prénom

```bash
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{
    "email": "test@example.com",
    "password": "Test1234",
    "nom": "Dupont",
    "prenom": "Jean"
  }'
```

### Test 2 : 3 Tentatives OTP Échouées (Inscription)

```bash
# Tentative 1
curl -X POST http://localhost:8000/api/verify-otp \
  -d '{"user_id": 1, "otp": "000000"}'

# Tentative 2
curl -X POST http://localhost:8000/api/verify-otp \
  -d '{"user_id": 1, "otp": "000000"}'

# Tentative 3 → COMPTE SUPPRIMÉ
curl -X POST http://localhost:8000/api/verify-otp \
  -d '{"user_id": 1, "otp": "000000"}'

# Réponse :
{
  "success": false,
  "message": "Votre compte a été supprimé après 3 tentatives échouées",
  "account_deleted": true
}
```

### Test 3 : Workflow Reset Password Complet

```bash
# 1. Demander reset
curl -X POST http://localhost:8000/api/request-password-reset \
  -d '{"email": "user@example.com"}'

# 2. Vérifier OTP (active is_change_password)
curl -X POST http://localhost:8000/api/verify-password-otp \
  -d '{"user_id": 1, "otp": "123456"}'

# 3. Changer le mot de passe
curl -X POST http://localhost:8000/api/reset-password \
  -d '{
    "user_id": 1,
    "otp": "123456",
    "new_password": "NewPassword123"
  }'
```

---

## 📊 Comparaison Ancien vs Nouveau

| Fonctionnalité | Ancien | Nouveau |
|----------------|--------|---------|
| Champs utilisateur | email, password, otp | + nom, prenom, nb_try_otp, is_change_password |
| OTP inscription échoué (3×) | Aucune action | **SUPPRESSION** du compte |
| OTP reset échoué (3×) | Aucune action | **SUSPENSION** du compte |
| Reset password | 1 étape | **2 étapes** (OTP → flag → changement) |
| Compteur tentatives | Non tracké | Tracké dans `nb_try_otp` |

---

## ⚠️ Points d'Attention

1. **Migration BDD** : Exécuter `migration_add_user_fields.sql` avant de déployer le code

2. **Comptes Existants** : Les anciens comptes auront `nom`, `prenom` à NULL → OK

3. **Logs d'Audit** : Les suppressions/suspensions sont loggées dans `audit_logs`

4. **Email** : Informer l'utilisateur par email quand son compte est supprimé/suspendu

5. **Frontend Flutter** : Mettre à jour les modèles pour inclure `nom` et `prenom`

---

## 🎯 Prochaines Étapes

- [x] Migration base de données
- [ ] Mettre à jour Frontend Flutter (models User)
- [ ] Tests unitaires complets
- [ ] Email de notification (compte supprimé/suspendu)
- [ ] Interface admin pour gérer comptes suspendus

---

**Date de mise à jour** : 6 octobre 2025  
**Version** : 2.0
