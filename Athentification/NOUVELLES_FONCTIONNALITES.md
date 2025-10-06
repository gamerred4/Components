# 🆕 Nouvelles Fonctionnalités - Version 2.0

## 📌 Résumé des Modifications

Tous les fichiers ont été mis à jour pour intégrer les exigences supplémentaires de Masa. Aucun fichier V2 n'a été conservé.

## ✨ Nouveautés

### 1. Champs Utilisateur Supplémentaires

**Nouveaux champs dans la table `users`:**
- `nom` (VARCHAR 100, optionnel) - Nom de famille
- `prenom` (VARCHAR 100, optionnel) - Prénom
- `nb_try_otp` (INT, défaut: 0) - Compteur de tentatives OTP
- `is_change_password` (TINYINT, défaut: 0) - Flag pour autoriser le changement de mot de passe

**API d'inscription mise à jour:**
```json
POST /api/register
{
  "email": "user@example.com",
  "password": "SecurePass123!",
  "nom": "Dupont",          // OPTIONNEL
  "prenom": "Jean"          // OPTIONNEL
}
```

**Réponse de l'API `/me` et `/login` inclut maintenant:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "email": "user@example.com",
    "nom": "Dupont",
    "prenom": "Jean",
    "status": "actif"
  }
}
```

### 2. Sécurité Renforcée - Règle des 3 Tentatives OTP

#### Lors de l'inscription (compte `en_attente`)

**Comportement:**
- ❌ 1ère tentative échouée → `{"attempts_left": 2}`
- ❌ 2ème tentative échouée → `{"attempts_left": 1}`
- ❌ 3ème tentative échouée → **SUPPRESSION DU COMPTE**

**Réponse après 3 échecs:**
```json
{
  "success": false,
  "message": "Code OTP incorrect. Votre compte a été supprimé après 3 tentatives échouées. Veuillez vous réinscrire.",
  "account_deleted": true
}
```

**Log créé:** `otp_failed_deleted` - "Compte supprimé après 3 tentatives OTP échouées"

---

#### Lors du reset password (compte `actif`)

**Comportement:**
- ❌ 1ère tentative échouée → `{"attempts_left": 2}`
- ❌ 2ème tentative échouée → `{"attempts_left": 1}`
- ❌ 3ème tentative échouée → **SUSPENSION DU COMPTE** (status devient `suspendue`)

**Réponse après 3 échecs:**
```json
{
  "success": false,
  "message": "Code OTP incorrect. Votre compte a été suspendu après 3 tentatives échouées. Contactez le support.",
  "account_suspended": true
}
```

**Log créé:** `otp_failed_suspended` - "Compte suspendu après 3 tentatives OTP échouées"

### 3. Reset Password en 2 Étapes (Plus Sécurisé)

#### Ancienne Méthode (1 étape)
```
1. /api/request-password-reset → Envoie OTP
2. /api/reset-password → Vérifier OTP + Changer password
```

#### Nouvelle Méthode (2 étapes - IMPLÉMENTÉE)
```
1. /api/request-password-reset → Envoie OTP
2. /api/verify-password-otp → Vérifier OTP (is_change_password=1)
3. /api/reset-password → Changer password (is_change_password=0)
```

**Workflow détaillé:**

**Étape 1 : Demander le reset**
```bash
POST /api/request-password-reset
{
  "email": "user@example.com"
}
```
- Génère un OTP
- Réinitialise `nb_try_otp = 0`
- Envoie l'OTP par email

**Étape 2 : Vérifier l'OTP**
```bash
POST /api/verify-password-otp
{
  "user_id": 1,
  "otp": "123456"
}
```
- Vérifie l'OTP
- Si 3 échecs → Suspend le compte
- Si OK → Active `is_change_password = 1`

**Étape 3 : Changer le mot de passe**
```bash
POST /api/reset-password
{
  "user_id": 1,
  "otp": "123456",
  "new_password": "NewSecure123!"
}
```
- Vérifie que `is_change_password = 1`
- Change le mot de passe
- Remet `is_change_password = 0`
- Révoque tous les tokens

## 🔧 Modifications Techniques

### Fichiers Backend Modifiés

**1. `schema.sql`**
```sql
-- Nouveaux champs
nom VARCHAR(100),
prenom VARCHAR(100),
nb_try_otp INT DEFAULT 0,
is_change_password TINYINT(1) DEFAULT 0,

-- Nouveaux indexes
INDEX idx_nb_try_otp (nb_try_otp),
INDEX idx_is_change_password (is_change_password)
```

**2. `User.php` - Nouvelles méthodes**
```php
// Créer utilisateur avec nom/prenom
public function create(string $email, string $password, 
                       ?string $nom = null, ?string $prenom = null): ?int

// Vérifier OTP avec gestion des tentatives
public function verifyOTP(int $userId, string $otp): array
// Retourne : ['success' => bool, 'message' => string, 
//             'account_deleted' => bool, 'account_suspended' => bool,
//             'attempts_left' => int]

// Incrémenter/réinitialiser les tentatives
private function incrementOTPAttempts(int $userId): void
private function resetOTPAttempts(int $userId): void

// Gestion du flag is_change_password
public function enablePasswordChange(int $userId): bool
public function canChangePassword(int $userId): bool

// Supprimer un utilisateur
public function deleteUser(int $userId): bool

// updatePassword() remet is_change_password=0 automatiquement
```

**3. `AuthService.php` - Méthodes mises à jour**
```php
// Inscription avec nom/prenom
public function register(string $email, string $password, 
                        ?string $nom = null, ?string $prenom = null): array

// Vérifier OTP d'inscription (avec suppression si 3 échecs)
public function verifyOTP(int $userId, string $otp): array

// NOUVEAU : Vérifier OTP de reset password (avec suspension si 3 échecs)
public function verifyPasswordOTP(int $userId, string $otp): array

// Reset password (nécessite is_change_password=1)
public function resetPassword(int $userId, string $newPassword, string $otp): array
```

**4. `AuthController.php`**
```php
// register() extrait nom et prenom des données POST
$nom = !empty($data['nom']) ? sanitizeString($data['nom']) : null;
$prenom = !empty($data['prenom']) ? sanitizeString($data['prenom']) : null;

// Passe les paramètres à AuthService
$result = $this->authService->register($email, $password, $nom, $prenom);
```

### Fichiers Frontend Modifiés

**1. `user_model.dart`**
```dart
class UserModel {
  final String? nom;      // NOUVEAU
  final String? prenom;   // NOUVEAU
  
  // Getter pour nom complet
  String get fullName => 
    (prenom != null && nom != null) ? '$prenom $nom' : '';
}
```

**2. `auth_service.dart`**
```dart
Future<ApiResponse> register({
  required String email,
  required String password,
  String? nom,      // NOUVEAU
  String? prenom,   // NOUVEAU
})
```

**3. `register_screen.dart`**
- Ajout de 2 `CustomTextField` pour nom et prenom
- Validation optionnelle des champs

**4. `profile_screen.dart` et `home_screen.dart`**
- Affichage du `fullName` de l'utilisateur

## 📊 Logs d'Audit Enrichis

**Nouveaux types de logs:**
- `otp_failed` - Tentative OTP échouée avec nombre de tentatives restantes
- `otp_failed_deleted` - Compte supprimé après 3 tentatives OTP (inscription)
- `otp_failed_suspended` - Compte suspendu après 3 tentatives OTP (reset password)
- `password_otp_verified` - OTP de reset password vérifié avec succès

**Format du log:**
```
[2024-01-15 10:30:45] User ID: 5 | Action: otp_failed_deleted | 
Description: Compte supprimé après 3 tentatives OTP échouées | IP: 192.168.1.1
```

## 🧪 Scénarios de Test

### Test 1: Inscription avec nom/prenom
```bash
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{
    "email": "jean.dupont@example.com",
    "password": "SecurePass123!",
    "nom": "Dupont",
    "prenom": "Jean"
  }'

# Réponse attendue:
# {"success": true, "message": "...", "data": {"user_id": 1, "email": "..."}}
```

### Test 2: 3 Échecs OTP → Suppression (Inscription)
```bash
# Tentative 1
curl -X POST http://localhost:8000/api/verify-otp \
  -H "Content-Type: application/json" \
  -d '{"user_id": 1, "otp": "000000"}'
# → {"success": false, "message": "Il vous reste 2 tentative(s)", "attempts_left": 2}

# Tentative 2
curl -X POST http://localhost:8000/api/verify-otp \
  -H "Content-Type: application/json" \
  -d '{"user_id": 1, "otp": "000000"}'
# → {"success": false, "message": "Il vous reste 1 tentative(s)", "attempts_left": 1}

# Tentative 3 (COMPTE SUPPRIMÉ)
curl -X POST http://localhost:8000/api/verify-otp \
  -H "Content-Type: application/json" \
  -d '{"user_id": 1, "otp": "000000"}'
# → {"success": false, "message": "Votre compte a été supprimé...", "account_deleted": true}
```

### Test 3: Reset Password 2 Étapes
```bash
# Étape 1: Demander reset
curl -X POST http://localhost:8000/api/request-password-reset \
  -H "Content-Type: application/json" \
  -d '{"email": "user@example.com"}'

# Étape 2: Vérifier OTP (avec BON code)
curl -X POST http://localhost:8000/api/verify-password-otp \
  -H "Content-Type: application/json" \
  -d '{"user_id": 2, "otp": "123456"}'
# → {"success": true, "message": "Code vérifié. Vous pouvez maintenant..."}

# Étape 3: Changer password
curl -X POST http://localhost:8000/api/reset-password \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 2,
    "otp": "123456",
    "new_password": "NewPass123!"
  }'
# → {"success": true, "message": "Mot de passe modifié avec succès"}
```

### Test 4: 3 Échecs OTP → Suspension (Reset Password)
```bash
# 1. Demander reset pour compte ACTIF
curl -X POST http://localhost:8000/api/request-password-reset \
  -H "Content-Type: application/json" \
  -d '{"email": "active@example.com"}'

# 2. 3 mauvaises tentatives
curl -X POST http://localhost:8000/api/verify-password-otp \
  -H "Content-Type: application/json" \
  -d '{"user_id": 3, "otp": "000000"}'
# (Répéter 3 fois)

# Après 3ème tentative:
# → {"success": false, "message": "Votre compte a été suspendu...", "account_suspended": true}
```

## 🔍 Points d'Attention

### Sécurité
- ✅ Le compteur `nb_try_otp` est réinitialisé à 0 après un OTP correct
- ✅ Le compteur `nb_try_otp` est réinitialisé à 0 quand un nouvel OTP est généré
- ✅ Les comptes supprimés ne peuvent plus se connecter (entrée supprimée de la BDD)
- ✅ Les comptes suspendus peuvent être réactivés manuellement par un admin

### Migration
- ⚠️ **IMPORTANT** : La base de données doit être créée avec le nouveau `schema.sql`
- ⚠️ Si vous avez déjà une base existante, vous devez ajouter les nouveaux champs manuellement :
  ```sql
  ALTER TABLE users ADD COLUMN nom VARCHAR(100);
  ALTER TABLE users ADD COLUMN prenom VARCHAR(100);
  ALTER TABLE users ADD COLUMN nb_try_otp INT DEFAULT 0;
  ALTER TABLE users ADD COLUMN is_change_password TINYINT(1) DEFAULT 0;
  ALTER TABLE users ADD INDEX idx_nb_try_otp (nb_try_otp);
  ALTER TABLE users ADD INDEX idx_is_change_password (is_change_password);
  ```

### Compatibilité
- ✅ Les champs `nom` et `prenom` sont optionnels dans l'API
- ✅ Le frontend peut omettre ces champs à l'inscription
- ✅ Rétrocompatible avec les anciennes inscriptions sans nom/prenom
- ✅ Le endpoint `/api/me` retourne toujours `nom` et `prenom` (peuvent être null)

## 📚 Documentation Complémentaire

- `MIGRATION_COMPLETE.md` - Guide complet de migration
- `CHANGELOG.md` - Historique détaillé des changements
- `UPDATE_SUMMARY.md` - Résumé technique des mises à jour
- `README.md` - Documentation générale du projet
- `QUICKSTART.md` - Guide de démarrage rapide

---

**Version:** 2.0  
**Date:** 2024  
**Status:** ✅ Production Ready
