/// Configuration de l'application
class AppConfig {
  // URL de l'API backend
  static const String apiBaseUrl = 'http://localhost:8000/api';
  
  // Timeout des requêtes (en millisecondes)
  static const int requestTimeout = 30000;
  
  // Nom de l'application
  static const String appName = 'Auth System';
  
  // Clé de stockage du token
  static const String tokenKey = 'auth_token';
  static const String userIdKey = 'user_id';
  static const String userEmailKey = 'user_email';
  
  // Configuration OTP
  static const int otpLength = 6;
  static const int otpExpiryMinutes = 15;
  
  // Règles de validation
  static const int minPasswordLength = 8;
  
  // Messages
  static const String errorNetworkMessage = 'Erreur de connexion réseau';
  static const String errorServerMessage = 'Erreur serveur';
}
