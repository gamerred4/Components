# ✅ Installation Terminée - Prochaines Étapes

## 🎉 Ce qui est déjà fait

- ✅ **Composer installé** (version 2.8.12)
- ✅ **Dépendances PHP installées** (33 packages : PHPMailer, phpdotenv, PHPUnit, etc.)
- ✅ **Fichier `.env` créé** (copié depuis `.env.example`)
- ✅ **PHP 8.2.0 détecté** et opérationnel

## 📝 CE QU'IL RESTE À FAIRE

### 1️⃣ Configurer la Base de Données (5 minutes)

#### Option A : Via phpMyAdmin (RECOMMANDÉ)

1. **Ouvrir phpMyAdmin**
   - URL : http://localhost/phpmyadmin
   - Votre WAMP est installé, donc c'est accessible

2. **Créer la base de données**
   - Cliquer sur "Nouvelle base de données"
   - Nom : `auth_system`
   - Interclassement : `utf8mb4_unicode_ci`
   - Cliquer sur "Créer"

3. **Importer le schéma**
   - Sélectionner la base `auth_system`
   - Cliquer sur l'onglet "Importer"
   - Cliquer sur "Choisir un fichier"
   - Sélectionner : `c:\Users\redou\OneDrive\Bureau\Projet perso\Components\Athentification\backend\database\schema.sql`
   - Cliquer sur "Exécuter"
   - ✅ 5 tables créées : `users`, `tokens`, `rate_limits`, `password_resets`, `audit_logs`

#### Option B : Via ligne de commande

```powershell
# Ouvrir PowerShell et exécuter :
cd "c:\wamp64\bin\mysql\mysql8.0.31\bin"

# Créer la base
.\mysql.exe -u root -p -e "CREATE DATABASE auth_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Importer le schéma
.\mysql.exe -u root -p auth_system < "c:\Users\redou\OneDrive\Bureau\Projet perso\Components\Athentification\backend\database\schema.sql"
```

### 2️⃣ Configurer le Fichier `.env` (3 minutes)

Ouvrir le fichier : `backend\.env`

#### A. Configuration MySQL

Modifier ces lignes :
```env
DB_HOST=localhost
DB_PORT=3306
DB_NAME=auth_system
DB_USER=root
DB_PASS=          # ← Votre mot de passe MySQL (ou vide si pas de mot de passe)
```

#### B. Configuration Email (Gmail)

```env
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=votre-email@gmail.com                      # ← VOTRE EMAIL
SMTP_PASS=xxxx xxxx xxxx xxxx                        # ← MOT DE PASSE D'APPLICATION (voir ci-dessous)
SMTP_FROM=votre-email@gmail.com                      # ← VOTRE EMAIL
```

**🔑 Comment obtenir le mot de passe d'application Gmail :**

1. Aller sur : https://myaccount.google.com/security
2. **Activer la validation en 2 étapes** (si pas déjà fait)
   - Cliquer sur "Validation en 2 étapes"
   - Suivre les instructions
3. **Créer un mot de passe d'application**
   - Revenir sur https://myaccount.google.com/security
   - Chercher "Mots de passe des applications" (tout en bas)
   - Sélectionner "Autre (nom personnalisé)"
   - Nom : `Auth System API`
   - Cliquer sur "Générer"
   - **Copier le mot de passe** (16 caractères, format : xxxx xxxx xxxx xxxx)
   - Coller dans `SMTP_PASS` du fichier `.env`

#### C. Générer une Clé Secrète JWT

Exécuter dans PowerShell :
```powershell
php -r "echo bin2hex(random_bytes(32));"
```

Copier le résultat (64 caractères) et coller dans :
```env
JWT_SECRET=COLLER_ICI_LE_RESULTAT
```

Exemple :
```env
JWT_SECRET=a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2
```

### 3️⃣ Démarrer le Serveur (30 secondes)

```powershell
cd "c:\Users\redou\OneDrive\Bureau\Projet perso\Components\Athentification\backend"
php -S localhost:8000 -t public
```

**Sortie attendue :**
```
PHP 8.2.0 Development Server (http://localhost:8000) started
```

✅ **Le serveur API est maintenant accessible sur : http://localhost:8000**

### 4️⃣ Tester l'API (2 minutes)

#### Test 1 : Health Check

Ouvrir un **nouveau** PowerShell (laisser le serveur tourner) :

```powershell
Invoke-RestMethod -Uri "http://localhost:8000/api/health"
```

**Réponse attendue :**
```json
{
  "success": true,
  "message": "API is running"
}
```

#### Test 2 : Inscription avec nom/prenom

```powershell
$body = @{
    email = "test@example.com"
    password = "SecurePass123!"
    nom = "Test"
    prenom = "User"
} | ConvertTo-Json

Invoke-RestMethod -Uri "http://localhost:8000/api/register" `
    -Method POST `
    -ContentType "application/json" `
    -Body $body
```

**Réponse attendue :**
```json
{
  "success": true,
  "message": "Compte créé avec succès. Vérifiez votre email pour le code OTP",
  "data": {
    "user_id": 1,
    "email": "test@example.com"
  }
}
```

✅ **Vérifiez votre boîte email !** Vous devriez avoir reçu un email avec un code OTP à 6 chiffres.

#### Test 3 : Vérifier l'OTP

Récupérez le code OTP depuis votre email, puis :

```powershell
$body = @{
    user_id = 1
    otp = "123456"  # ← Remplacer par le code reçu
} | ConvertTo-Json

Invoke-RestMethod -Uri "http://localhost:8000/api/verify-otp" `
    -Method POST `
    -ContentType "application/json" `
    -Body $body
```

**Réponse attendue :**
```json
{
  "success": true,
  "message": "Compte activé avec succès"
}
```

#### Test 4 : Connexion

```powershell
$body = @{
    email = "test@example.com"
    password = "SecurePass123!"
} | ConvertTo-Json

$response = Invoke-RestMethod -Uri "http://localhost:8000/api/login" `
    -Method POST `
    -ContentType "application/json" `
    -Body $body

# Afficher le résultat
$response | ConvertTo-Json -Depth 10

# Sauvegarder le token pour les prochains tests
$token = $response.data.token
Write-Host "Token sauvegardé : $token"
```

**Réponse attendue :**
```json
{
  "success": true,
  "message": "Connexion réussie",
  "data": {
    "token": "eyJ0eXAiOi...",
    "user": {
      "id": 1,
      "email": "test@example.com",
      "nom": "Test",
      "prenom": "User",
      "status": "actif",
      "created_at": "2025-10-06 16:30:00"
    }
  }
}
```

#### Test 5 : Récupérer le Profil (avec token)

```powershell
$headers = @{
    Authorization = "Bearer $token"
}

Invoke-RestMethod -Uri "http://localhost:8000/api/me" `
    -Method GET `
    -Headers $headers | ConvertTo-Json
```

**✅ Si tous ces tests passent, votre backend est 100% opérationnel !**

### 5️⃣ Configurer Flutter (5 minutes)

#### A. Installer les dépendances

```powershell
cd "c:\Users\redou\OneDrive\Bureau\Projet perso\Components\Athentification\frontend\flutter_auth_app"
flutter pub get
```

#### B. Configurer l'URL de l'API

Le fichier `lib/config/app_config.dart` contient déjà :
```dart
static const String baseUrl = 'http://localhost:8000';
```

**Important :** Si vous testez sur un appareil Android physique (pas émulateur), modifier :
```dart
static const String baseUrl = 'http://VOTRE_IP_PC:8000';
// Exemple : 'http://192.168.1.10:8000'
```

Pour connaître votre IP :
```powershell
ipconfig
# Chercher "Adresse IPv4" de votre connexion WiFi/Ethernet
```

#### C. Lancer l'application

**Option 1 : Depuis VS Code**
1. Ouvrir le projet Flutter dans VS Code
2. Sélectionner un appareil (en bas à droite)
3. Appuyer sur `F5`

**Option 2 : Depuis PowerShell**
```powershell
flutter run
```

**Option 3 : Spécifier un appareil**
```powershell
# Lister les appareils
flutter devices

# Lancer sur un appareil spécifique
flutter run -d chrome         # Chrome
flutter run -d windows        # Windows Desktop
flutter run -d emulator-5554  # Émulateur Android
```

### 6️⃣ Tester l'Application Flutter

1. **Écran d'inscription**
   - Remplir : email, mot de passe, nom, prénom
   - Cliquer sur "S'inscrire"
   - ✅ Vous devriez recevoir un email avec un OTP

2. **Écran OTP**
   - Entrer le code à 6 chiffres reçu par email
   - ✅ Le compte est activé

3. **Écran de connexion**
   - Email et mot de passe
   - ✅ Connexion réussie

4. **Écran d'accueil**
   - Affiche : "Bienvenue Prénom Nom !"
   - ✅ Le nom complet est affiché

5. **Écran de profil**
   - Affiche toutes les infos : email, nom, prénom, statut
   - ✅ Les nouvelles fonctionnalités v2.0 fonctionnent

## 🧪 Tester la Règle des 3 Tentatives OTP

### Test : Compte supprimé après 3 échecs (inscription)

```powershell
# 1. Créer un nouveau compte
$body = @{
    email = "test.fail@example.com"
    password = "SecurePass123!"
} | ConvertTo-Json

$response = Invoke-RestMethod -Uri "http://localhost:8000/api/register" `
    -Method POST `
    -ContentType "application/json" `
    -Body $body

$userId = $response.data.user_id
Write-Host "User ID: $userId"

# 2. Essayer avec un MAUVAIS OTP (3 fois)
$body = @{
    user_id = $userId
    otp = "000000"  # Mauvais code
} | ConvertTo-Json

# Tentative 1
Write-Host "`n--- Tentative 1 ---"
try {
    Invoke-RestMethod -Uri "http://localhost:8000/api/verify-otp" `
        -Method POST `
        -ContentType "application/json" `
        -Body $body | ConvertTo-Json
} catch {
    $_.ErrorDetails.Message | ConvertFrom-Json | ConvertTo-Json
}
# → "Il vous reste 2 tentative(s)"

# Tentative 2
Write-Host "`n--- Tentative 2 ---"
try {
    Invoke-RestMethod -Uri "http://localhost:8000/api/verify-otp" `
        -Method POST `
        -ContentType "application/json" `
        -Body $body | ConvertTo-Json
} catch {
    $_.ErrorDetails.Message | ConvertFrom-Json | ConvertTo-Json
}
# → "Il vous reste 1 tentative(s)"

# Tentative 3 (COMPTE SUPPRIMÉ)
Write-Host "`n--- Tentative 3 (COMPTE SUPPRIMÉ) ---"
try {
    Invoke-RestMethod -Uri "http://localhost:8000/api/verify-otp" `
        -Method POST `
        -ContentType "application/json" `
        -Body $body | ConvertTo-Json
} catch {
    $_.ErrorDetails.Message | ConvertFrom-Json | ConvertTo-Json
}
# → "Votre compte a été supprimé après 3 tentatives échouées. Veuillez vous réinscrire."
```

## 📊 Vérifier les Logs dans la Base de Données

Via phpMyAdmin ou MySQL :

```sql
SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT 20;
```

Vous verrez :
- `register` - Inscription
- `otp_verified` - OTP correct
- `otp_failed` - Tentative OTP échouée
- `otp_failed_deleted` - Compte supprimé après 3 échecs
- `login_success` - Connexion réussie
- etc.

## ✅ Checklist Complète

- [ ] **Base de données créée** (`auth_system`)
- [ ] **Schéma importé** (5 tables)
- [ ] **Fichier `.env` configuré**
  - [ ] DB_NAME, DB_USER, DB_PASS
  - [ ] SMTP_USER, SMTP_PASS (mot de passe d'application Gmail)
  - [ ] JWT_SECRET généré
- [ ] **Serveur PHP démarré** (`php -S localhost:8000 -t public`)
- [ ] **API testée** (register, verify-otp, login, me)
- [ ] **Email OTP reçu**
- [ ] **Flutter configuré** (`flutter pub get`)
- [ ] **Application Flutter lancée** (`flutter run` ou F5)
- [ ] **Test complet réalisé** (inscription → OTP → connexion → profil)

## 🛑 Problèmes Courants

### ❌ "SQLSTATE[HY000] [1045] Access denied for user 'root'"
**Solution :** Vérifier `DB_USER` et `DB_PASS` dans `.env`

### ❌ "SQLSTATE[HY000] [1049] Unknown database 'auth_system'"
**Solution :** Créer la base de données dans phpMyAdmin ou MySQL

### ❌ "SMTP Error: Could not authenticate"
**Solutions :**
1. Vérifier que vous utilisez un **mot de passe d'application**, pas votre mot de passe Gmail
2. Activer la validation en 2 étapes sur votre compte Google
3. Vérifier que `SMTP_USER` et `SMTP_FROM` sont identiques

### ❌ Flutter : "SocketException: Connection refused"
**Solutions :**
- Sur **émulateur Android** : Utiliser `http://10.0.2.2:8000` au lieu de `localhost:8000`
- Sur **appareil physique** : Utiliser l'IP de votre PC (ex: `http://192.168.1.10:8000`)
- Vérifier que le serveur PHP est bien démarré

### ❌ "Class 'PHPMailer\PHPMailer\PHPMailer' not found"
**Solution :** 
```powershell
cd backend
composer install
```

## 🎉 Félicitations !

Si tous les tests passent, votre système d'authentification v2.0 est **100% opérationnel** avec :

✅ Backend PHP REST API  
✅ Base de données MySQL avec nouveaux champs (nom, prenom, nb_try_otp, is_change_password)  
✅ Envoi d'emails OTP via Gmail  
✅ Règle des 3 tentatives OTP (suppression/suspension)  
✅ Reset password en 2 étapes  
✅ Application Flutter fonctionnelle  
✅ Logs d'audit complets  

---

**📚 Documentation Complète :**
- `README.md` - Vue d'ensemble du projet
- `NOUVELLES_FONCTIONNALITES.md` - Détails techniques v2.0
- `MIGRATION_COMPLETE.md` - Guide de migration
- `CHANGELOG.md` - Historique des modifications
- `QUICKSTART.md` - Guide de démarrage rapide

**Bon développement ! 🚀**
