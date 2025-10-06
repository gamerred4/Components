# Backend - API d'Authentification PHP

## 📦 Installation

### Prérequis
- PHP >= 8.0
- MySQL/MariaDB
- Composer
- Extension PHP: PDO, JSON, mbstring

### Étapes d'installation

1. **Installer les dépendances**
```bash
composer install
```

2. **Configurer l'environnement**
```bash
cp .env.example .env
# Éditer .env avec vos paramètres
```

3. **Créer la base de données**
```bash
mysql -u root -p < database/schema.sql
```

4. **Configuration Gmail SMTP**

Pour utiliser Gmail pour l'envoi d'emails OTP:

1. Activer l'authentification à deux facteurs sur votre compte Gmail
2. Générer un mot de passe d'application:
   - Aller sur https://myaccount.google.com/security
   - Sélectionner "Mots de passe des applications"
   - Générer un nouveau mot de passe
3. Utiliser ce mot de passe dans `.env` pour `SMTP_PASS`

5. **Lancer le serveur**
```bash
php -S localhost:8000 -t public
```

## 🔌 Endpoints API

### 1. Inscription
```http
POST /api/register
Content-Type: application/json

{
  "email": "user@example.com",
  "password": "Password123"
}
```

**Réponse:**
```json
{
  "success": true,
  "message": "Compte créé avec succès. Vérifiez votre email pour le code OTP",
  "data": {
    "user_id": 1,
    "email": "user@example.com"
  }
}
```

### 2. Vérification OTP (Inscription)
```http
POST /api/verify-otp
Content-Type: application/json

{
  "user_id": 1,
  "otp": "123456"
}
```

### 3. Connexion
```http
POST /api/login
Content-Type: application/json

{
  "email": "user@example.com",
  "password": "Password123"
}
```

**Réponse:**
```json
{
  "success": true,
  "message": "Connexion réussie",
  "data": {
    "token": "abc123...",
    "user": {
      "id": 1,
      "email": "user@example.com",
      "status": "actif"
    }
  }
}
```

### 4. Informations utilisateur
```http
GET /api/me
Authorization: Bearer {token}
```

### 5. Déconnexion
```http
POST /api/logout
Authorization: Bearer {token}
```

### 6. Demander réinitialisation mot de passe
```http
POST /api/request-password-reset
Content-Type: application/json

{
  "email": "user@example.com"
}
```

### 7. Vérifier OTP réinitialisation
```http
POST /api/verify-password-otp
Content-Type: application/json

{
  "user_id": 1,
  "otp": "123456"
}
```

### 8. Réinitialiser mot de passe
```http
POST /api/reset-password
Content-Type: application/json

{
  "user_id": 1,
  "otp": "123456",
  "new_password": "NewPassword123"
}
```

## 🔒 Sécurité

- Mots de passe hachés avec **Argon2ID**
- OTP 6 chiffres avec expiration (15 min)
- Rate limiting sur connexions
- Blocage après tentatives multiples
- Tokens sécurisés pour sessions
- CORS configuré
- Logs d'audit

## 📊 Statuts utilisateur

- `en_attente` : En attente de vérification email
- `actif` : Compte actif et vérifié
- `inactif` : Compte désactivé
- `blocked` : Bloqué après 10 tentatives de connexion
- `suspendue` : Suspendu après 3 OTP incorrects

## 🧪 Tests

```bash
composer test
```

## 📝 Structure du projet

```
backend/
├── public/
│   └── index.php          # Point d'entrée
├── src/
│   ├── Config/
│   │   ├── Database.php   # Configuration BDD
│   │   └── Mail.php       # Configuration email
│   ├── Controllers/
│   │   └── AuthController.php
│   ├── Models/
│   │   ├── User.php
│   │   ├── Token.php
│   │   └── RateLimit.php
│   ├── Services/
│   │   └── AuthService.php
│   └── helpers.php        # Fonctions utilitaires
├── database/
│   └── schema.sql         # Schéma de la BDD
├── .env.example
└── composer.json
```

## 🐛 Débogage

Les logs d'erreur sont stockés dans le fichier de log PHP par défaut.

Pour activer le mode debug, dans `.env`:
```
APP_DEBUG=true
```

## 📄 Licence

MIT
