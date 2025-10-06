# 🔐 Système d'Authentification Complet - PHP + Flutter

Système d'authentification sécurisé avec API REST PHP et application mobile Flutter.

## 📋 Vue d'ensemble

Ce projet implémente un système d'authentification complet avec :

- **Backend** : API REST en PHP avec MySQL
- **Frontend** : Application mobile Flutter
- **Sécurité** : OTP email, rate limiting, Argon2ID, tokens sécurisés
- **Fonctionnalités** : Inscription, connexion, profil, réinitialisation mot de passe

## � Fonctionnalités

### Backend PHP
✅ 8 endpoints API RESTful  
✅ Vérification OTP par email (6 chiffres, 15 min)  
✅ Rate limiting intelligent (3 tentatives → blocage 15 min)  
✅ Hachage Argon2ID pour les mots de passe  
✅ Gestion des tokens d'authentification  
✅ Logs d'audit complets  
✅ Envoi d'emails via SMTP Gmail  

### Frontend Flutter
✅ Interface moderne et responsive  
✅ Navigation fluide entre écrans  
✅ Gestion d'état avec Provider  
✅ Stockage sécurisé des tokens  
✅ Auto-login au démarrage  
✅ Validation des formulaires  
✅ Gestion d'erreurs complète  

## 🏗️ Architecture

```
Athentification/
├── backend/                    # API PHP
│   ├── database/
│   │   └── schema.sql         # Structure BDD (5 tables)
│   ├── public/
│   │   └── index.php          # Point d'entrée + router
│   ├── src/
│   │   ├── Config/            # Configuration (DB, Mail)
│   │   ├── Models/            # Modèles (User, Token, RateLimit)
│   │   ├── Services/          # Logique métier
│   │   ├── Controllers/       # Contrôleurs API
│   │   └── helpers.php        # Fonctions utilitaires
│   ├── .env.example           # Template de configuration
│   └── composer.json          # Dépendances PHP
│
└── frontend/
    └── flutter_auth_app/       # Application mobile
        ├── lib/
        │   ├── config/         # Configuration app
        │   ├── models/         # Modèles de données
        │   ├── providers/      # Gestion d'état
        │   ├── screens/        # 8 écrans UI
        │   ├── services/       # Services (API, Storage, Auth)
        │   ├── widgets/        # Composants réutilisables
        │   └── main.dart       # Point d'entrée
        └── pubspec.yaml        # Dépendances Flutter
```

## � Installation

### 1️⃣ Backend PHP

```bash
cd backend

# Installer les dépendances
composer install

# Configurer l'environnement
cp .env.example .env
# Éditer .env avec vos paramètres (DB, SMTP)

# Créer la base de données
mysql -u root -p < database/schema.sql

# Démarrer le serveur
php -S localhost:8000 -t public
```

**Configuration `.env` requise :**

```env
# Base de données
DB_HOST=localhost
DB_NAME=auth_db
DB_USER=root
DB_PASS=votre_mot_de_passe

# SMTP Gmail
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=votre_email@gmail.com
MAIL_PASSWORD=votre_mot_de_passe_app
MAIL_FROM_NAME="Authentification App"
```

> ⚠️ **Gmail** : Utilisez un [mot de passe d'application](https://support.google.com/accounts/answer/185833)

### 2️⃣ Frontend Flutter

```bash
cd frontend/flutter_auth_app

# Installer les dépendances
flutter pub get

# Configurer l'URL de l'API
# Éditer lib/config/app_config.dart
# Remplacer localhost par l'IP de votre machine si test sur appareil

# Lancer l'application
flutter run
```

## � API Endpoints

| Méthode | Endpoint | Description |
|---------|----------|-------------|
| POST | `/api/register` | Inscription + envoi OTP |
| POST | `/api/verify-otp` | Vérification OTP inscription |
| POST | `/api/login` | Connexion utilisateur |
| POST | `/api/logout` | Déconnexion |
| GET | `/api/me` | Profil utilisateur (auth) |
| POST | `/api/request-password-reset` | Demande OTP reset |
| POST | `/api/verify-password-otp` | Vérification OTP reset |
| POST | `/api/reset-password` | Réinitialisation mot de passe |

## �️ Base de données

5 tables MySQL :

- **users** : Informations utilisateurs (email, password, status)
- **tokens** : Tokens d'authentification
- **rate_limits** : Tentatives de connexion
- **password_resets** : Demandes de réinitialisation
- **audit_logs** : Logs d'activité

## 🔒 Sécurité

### Backend
- **Hachage** : Argon2ID pour les mots de passe
- **OTP** : Codes à 6 chiffres, expiration 15 minutes
- **Rate Limiting** :
  - 3 échecs → Blocage 15 minutes
  - 10 échecs total → Blocage permanent
- **Tokens** : Durée de vie 7 jours, révocables
- **Validation** : Email et mot de passe (min 8 caractères)
- **CORS** : Configuration pour frontend

### Frontend
- **Stockage sécurisé** : `flutter_secure_storage`
- **Validation** : Formulaires avec `email_validator`
- **HTTPS** : Support production
- **Gestion erreurs** : Affichage user-friendly

## 📱 Écrans Flutter

1. **Splash Screen** - Auto-login au démarrage
2. **Login Screen** - Connexion email/mot de passe
3. **Register Screen** - Inscription avec validation
4. **OTP Screen** - Vérification code 6 chiffres (réutilisable)
5. **Home Screen** - Tableau de bord utilisateur
6. **Profile Screen** - Informations compte
7. **Forgot Password Screen** - Demande réinitialisation
8. **Reset Password Screen** - Nouveau mot de passe

## 🛠️ Technologies

### Backend
- PHP 8.0+
- MySQL/MariaDB
- PHPMailer 6.8
- phpdotenv 5.5
- PDO (connexion DB)

### Frontend
- Flutter 3.0+
- Dart 3.0+
- Dio (HTTP client)
- Provider (state management)
- flutter_secure_storage
- email_validator

## 🧪 Tests

### Backend

```bash
# Tester un endpoint avec curl
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"SecurePass123"}'
```

### Frontend

```bash
# Tests unitaires
flutter test

# Lancer sur émulateur
flutter run

# Build APK
flutter build apk --release
```

## � Flux d'authentification

### Inscription
1. Utilisateur entre email + mot de passe
2. Backend génère OTP → envoi email
3. Utilisateur entre OTP (6 chiffres)
4. Compte activé → Redirection login

### Connexion
1. Utilisateur entre email + mot de passe
2. Vérification rate limiting
3. Vérification credentials
4. Génération token → stockage sécurisé
5. Redirection accueil

### Réinitialisation
1. Utilisateur entre email
2. Backend génère OTP → envoi email
3. Vérification OTP
4. Utilisateur entre nouveau mot de passe
5. Mise à jour → Redirection login

## ⚙️ Configuration avancée

### Modifier les règles de sécurité

**Backend (`src/helpers.php`)** :
```php
function validatePassword($password) {
    return strlen($password) >= 8; // Changer ici
}
```

**Frontend (`lib/config/app_config.dart`)** :
```dart
static const int minPasswordLength = 8; // Synchroniser
static const int otpExpiryMinutes = 15;
```

### Personnaliser le thème Flutter

Éditer `lib/config/app_theme.dart` :
```dart
static const Color primaryColor = Color(0xFF667eea);
static const Color secondaryColor = Color(0xFF764ba2);
```

## � Résolution de problèmes

### Erreur connexion DB
- Vérifier `.env` (host, user, password)
- Vérifier que MySQL est démarré
- Vérifier que la BDD `auth_db` existe

### Erreur envoi email
- Utiliser un mot de passe d'application Gmail
- Vérifier SMTP activé dans compte Gmail
- Tester avec un autre service SMTP (Mailtrap, SendGrid)

### App Flutter ne se connecte pas à l'API
- Sur appareil physique : remplacer `localhost` par l'IP de votre machine
- Vérifier que le backend est démarré (`php -S localhost:8000 -t public`)
- Vérifier le firewall

## 📝 TODO / Améliorations

- [ ] Tests automatisés (PHPUnit, Flutter tests)
- [ ] Refresh tokens
- [ ] Authentification 2FA optionnelle
- [ ] OAuth (Google, Facebook)
- [ ] Dashboard admin
- [ ] Notifications push
- [ ] Mode sombre Flutter
- [ ] Internationalisation (i18n)

## 📄 Licence

MIT License - Libre d'utilisation

## 👨‍💻 Support

Pour toute question ou problème :
1. Vérifier la documentation dans `backend/README.md` et `frontend/flutter_auth_app/README.md`
2. Consulter les logs (backend : `error_log`, frontend : console debug)
3. Ouvrir une issue sur GitHub

---

**Développé avec ❤️ par GitHub Copilot**
