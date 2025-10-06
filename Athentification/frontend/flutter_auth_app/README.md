# Flutter Authentication App

Application mobile d'authentification sécurisée développée avec Flutter.

## 🚀 Fonctionnalités

✅ Inscription avec vérification OTP par email  
✅ Connexion sécurisée avec rate limiting  
✅ Gestion de profil utilisateur  
✅ Réinitialisation de mot de passe  
✅ Stockage sécurisé des tokens  
✅ Auto-login  
✅ Interface moderne et responsive  

## 📋 Prérequis

- Flutter SDK >= 3.0.0
- Dart >= 3.0.0
- Backend API PHP en cours d'exécution

## 📦 Installation

1. **Cloner le projet**
```bash
cd frontend/flutter_auth_app
```

2. **Installer les dépendances**
```bash
flutter pub get
```

3. **Configurer l'API**

Modifier l'URL de l'API dans `lib/config/app_config.dart` :

```dart
static const String baseUrl = 'http://VOTRE_IP:8000/api';
```

> ⚠️ Pour tester sur un appareil physique, remplacez `localhost` par l'adresse IP de votre machine.

4. **Lancer l'application**

```bash
# Sur émulateur/simulateur
flutter run

# Sur appareil physique
flutter run -d <device_id>
```

Pour voir les appareils disponibles :
```bash
flutter devices
```

## 🏗️ Structure du projet

```
lib/
├── config/
│   ├── app_config.dart       # Configuration globale
│   └── app_theme.dart         # Thème de l'application
├── models/
│   ├── user_model.dart        # Modèle utilisateur
│   └── api_response.dart      # Modèle de réponse API
├── providers/
│   └── auth_provider.dart     # Gestion d'état (Provider)
├── screens/
│   ├── splash_screen.dart     # Écran de démarrage
│   ├── login_screen.dart      # Connexion
│   ├── register_screen.dart   # Inscription
│   ├── otp_screen.dart        # Vérification OTP
│   ├── home_screen.dart       # Accueil
│   ├── profile_screen.dart    # Profil
│   ├── forgot_password_screen.dart
│   └── reset_password_screen.dart
├── services/
│   ├── api_service.dart       # Client HTTP (Dio)
│   ├── storage_service.dart   # Stockage sécurisé
│   └── auth_service.dart      # Services d'authentification
├── widgets/
│   ├── custom_text_field.dart
│   └── custom_button.dart
└── main.dart                  # Point d'entrée
```

## 🔐 Sécurité

- **Stockage sécurisé** : Utilisation de `flutter_secure_storage` pour les tokens
- **Validation** : Validation côté client avec `email_validator`
- **HTTPS** : Support HTTPS pour la production
- **Rate Limiting** : Gestion des erreurs de limitation côté serveur

## 🎨 Écrans

1. **Splash Screen** - Auto-login et redirection
2. **Login** - Connexion avec email/mot de passe
3. **Register** - Inscription avec envoi OTP
4. **OTP Verification** - Code à 6 chiffres avec compte à rebours
5. **Home** - Tableau de bord utilisateur
6. **Profile** - Informations et actions du compte
7. **Forgot Password** - Demande de réinitialisation
8. **Reset Password** - Nouveau mot de passe après OTP

## 📱 Navigation

Routes configurées dans `main.dart` :

- `/` → SplashScreen
- `/login` → LoginScreen
- `/register` → RegisterScreen
- `/otp` → OTPScreen
- `/home` → HomeScreen
- `/profile` → ProfileScreen
- `/forgot-password` → ForgotPasswordScreen
- `/reset-password` → ResetPasswordScreen

## 🔧 Dépendances principales

```yaml
dio: ^5.4.0                           # Client HTTP
provider: ^6.1.1                      # Gestion d'état
flutter_secure_storage: ^9.0.0        # Stockage sécurisé
email_validator: ^2.1.17              # Validation d'email
fluttertoast: ^8.2.4                  # Notifications toast
```

## 🧪 Tests

```bash
# Tests unitaires
flutter test

# Tests d'intégration
flutter drive --target=test_driver/app.dart
```

## 🐛 Débogage

Activer les logs Dio dans `api_service.dart` :

```dart
_dio.interceptors.add(LogInterceptor(
  requestBody: true,
  responseBody: true,
));
```

## 📝 Configuration avancée

### Changer le timeout des requêtes

Dans `lib/config/app_config.dart` :

```dart
static const Duration timeout = Duration(seconds: 30);
```

### Modifier les règles de validation

Dans `lib/config/app_config.dart` :

```dart
static const int minPasswordLength = 8;
static const int otpLength = 6;
static const int otpExpiryMinutes = 15;
```

## 🚢 Build pour production

### Android

```bash
flutter build apk --release
# ou
flutter build appbundle --release
```

### iOS

```bash
flutter build ios --release
```

## 📄 Licence

Ce projet est sous licence MIT.

## 👨‍💻 Auteur

Développé avec ❤️ par GitHub Copilot

## 🤝 Contribution

Les contributions sont les bienvenues ! N'hésitez pas à ouvrir une issue ou un pull request.
