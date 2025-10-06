# 🚀 Guide de Démarrage Rapide

Guide d'installation et de lancement en **5 minutes** !

## ⚡ Prérequis

### Backend
- ✅ PHP 8.0+ installé
- ✅ Composer installé
- ✅ MySQL/MariaDB installé et démarré
- ✅ Compte Gmail avec mot de passe d'application

### Frontend
- ✅ Flutter SDK installé
- ✅ Émulateur ou appareil connecté

## 📦 Installation Backend (2 minutes)

### Étape 1 : Installation des dépendances

```powershell
cd backend
composer install
```

### Étape 2 : Configuration de l'environnement

```powershell
# Copier le template
copy .env.example .env

# Éditer .env avec Notepad
notepad .env
```

**Paramètres à configurer dans `.env` :**

```env
# Base de données
DB_HOST=localhost
DB_NAME=auth_db
DB_USER=root
DB_PASS=votre_mot_de_passe_mysql

# SMTP Gmail
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=votre_email@gmail.com
MAIL_PASSWORD=xxxx xxxx xxxx xxxx    # Mot de passe d'application
MAIL_FROM_NAME="Auth App"
```

> 💡 **Obtenir un mot de passe d'application Gmail** :  
> 1. Compte Google → Sécurité  
> 2. Validation en 2 étapes (activer si nécessaire)  
> 3. Mots de passe des applications → Générer

### Étape 3 : Créer la base de données

```powershell
# Se connecter à MySQL
mysql -u root -p

# Dans MySQL
CREATE DATABASE auth_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE auth_db;
source database/schema.sql;
exit;
```

**OU via un seul commande :**

```powershell
mysql -u root -p < database/schema.sql
```

### Étape 4 : Démarrer le serveur

```powershell
php -S localhost:8000 -t public
```

✅ **Backend prêt !** → Accessible sur `http://localhost:8000`

---

## 📱 Installation Frontend (2 minutes)

### Étape 1 : Installation des dépendances

```powershell
cd frontend/flutter_auth_app
flutter pub get
```

### Étape 2 : Configuration de l'API

**Si test sur émulateur** → Pas de modification nécessaire

**Si test sur appareil physique** → Modifier l'URL de l'API :

```powershell
# Obtenir votre IP locale
ipconfig | findstr IPv4

# Éditer lib/config/app_config.dart
notepad lib/config/app_config.dart
```

Remplacer :
```dart
static const String baseUrl = 'http://localhost:8000/api';
```

Par :
```dart
static const String baseUrl = 'http://VOTRE_IP:8000/api'; // Ex: 192.168.1.10
```

### Étape 3 : Lancer l'application

```powershell
# Vérifier les appareils disponibles
flutter devices

# Lancer sur l'appareil par défaut
flutter run

# OU lancer sur un appareil spécifique
flutter run -d <device_id>
```

✅ **Frontend prêt !** → Application lancée

---

## 🧪 Test Rapide

### 1. Tester l'API directement

```powershell
# Test inscription
curl -X POST http://localhost:8000/api/register `
  -H "Content-Type: application/json" `
  -d '{\"email\":\"test@example.com\",\"password\":\"Test1234\"}'
```

Réponse attendue :
```json
{
  "success": true,
  "message": "Inscription réussie. Vérifiez votre email pour le code OTP.",
  "data": {
    "user_id": 1,
    "email": "test@example.com"
  }
}
```

### 2. Tester l'application Flutter

1. **Écran d'accueil** → Cliquer sur "S'inscrire"
2. **Inscription** → Entrer email et mot de passe
3. **Vérification** → Vérifier votre email, entrer le code OTP
4. **Connexion** → Se connecter avec les identifiants
5. **Accueil** → Voir le profil utilisateur

---

## 🔧 Dépannage Rapide

### ❌ Erreur "Connection refused" (Flutter → API)

**Problème** : L'application ne peut pas se connecter au backend

**Solution** :
```powershell
# 1. Vérifier que le backend est démarré
# Terminal 1
cd backend
php -S localhost:8000 -t public

# 2. Si sur appareil physique, vérifier l'IP
ipconfig | findstr IPv4

# 3. Mettre à jour lib/config/app_config.dart avec la bonne IP
```

### ❌ Erreur "Access denied for user" (MySQL)

**Problème** : Identifiants MySQL incorrects

**Solution** :
```powershell
# Vérifier et corriger .env
notepad backend/.env

# Tester la connexion MySQL
mysql -u root -p
```

### ❌ Email OTP non reçu

**Problème** : Configuration SMTP incorrecte

**Solutions** :
1. Vérifier que le mot de passe Gmail est un **mot de passe d'application**
2. Vérifier SMTP Gmail : `smtp.gmail.com:587`
3. Tester avec Mailtrap (service de test email) :
   ```env
   MAIL_HOST=smtp.mailtrap.io
   MAIL_PORT=2525
   MAIL_USERNAME=votre_username_mailtrap
   MAIL_PASSWORD=votre_password_mailtrap
   ```

### ❌ Erreur "Target file not found" (Flutter)

**Problème** : Dépendances Flutter manquantes

**Solution** :
```powershell
cd frontend/flutter_auth_app
flutter clean
flutter pub get
flutter run
```

---

## 📝 Checklist de Vérification

### Backend ✅
- [ ] PHP 8.0+ installé (`php -v`)
- [ ] Composer installé (`composer -v`)
- [ ] MySQL démarré
- [ ] Base de données `auth_db` créée
- [ ] Fichier `.env` configuré
- [ ] Dépendances installées (`composer install`)
- [ ] Serveur démarré (`php -S localhost:8000 -t public`)

### Frontend ✅
- [ ] Flutter installé (`flutter doctor`)
- [ ] Dépendances installées (`flutter pub get`)
- [ ] URL API configurée (IP si appareil physique)
- [ ] Appareil/émulateur disponible (`flutter devices`)
- [ ] Application lancée (`flutter run`)

---

## 🎯 Prochaines Étapes

1. **Tester toutes les fonctionnalités** :
   - Inscription → OTP → Activation
   - Connexion → Home → Profil
   - Mot de passe oublié → OTP → Reset

2. **Personnaliser l'application** :
   - Changer les couleurs dans `lib/config/app_theme.dart`
   - Modifier le nom dans `lib/config/app_config.dart`
   - Adapter les validations selon vos besoins

3. **Déploiement** :
   - Backend → Hébergeur PHP (000webhost, Heroku, DigitalOcean)
   - Frontend → Build APK/IPA pour publication

---

## 📚 Documentation Complète

- **Backend** : `backend/README.md`
- **Frontend** : `frontend/flutter_auth_app/README.md`
- **Projet** : `README.md`

---

## 💡 Astuces

### Développement Backend

```powershell
# Voir les logs en temps réel
Get-Content -Path "backend/error_log" -Wait -Tail 50

# Tester tous les endpoints
cd backend/tests
php test_api.php
```

### Développement Frontend

```powershell
# Hot reload automatique
flutter run

# Mode debug avec logs
flutter run -v

# Build APK release
flutter build apk --release
```

---

**Besoin d'aide ?** Consultez la documentation complète ou les fichiers README spécifiques !
