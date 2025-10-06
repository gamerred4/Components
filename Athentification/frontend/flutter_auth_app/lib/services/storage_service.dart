import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import '../config/app_config.dart';

/// Service de stockage sécurisé
class StorageService {
  final FlutterSecureStorage _storage = const FlutterSecureStorage(
    aOptions: AndroidOptions(
      encryptedSharedPreferences: true,
    ),
    iOptions: IOSOptions(
      accessibility: KeychainAccessibility.first_unlock,
    ),
  );
  
  /// Sauvegarder le token
  Future<void> saveToken(String token) async {
    await _storage.write(key: AppConfig.tokenKey, value: token);
  }
  
  /// Obtenir le token
  Future<String?> getToken() async {
    return await _storage.read(key: AppConfig.tokenKey);
  }
  
  /// Supprimer le token
  Future<void> deleteToken() async {
    await _storage.delete(key: AppConfig.tokenKey);
  }
  
  /// Sauvegarder l'ID utilisateur
  Future<void> saveUserId(int userId) async {
    await _storage.write(key: AppConfig.userIdKey, value: userId.toString());
  }
  
  /// Obtenir l'ID utilisateur
  Future<int?> getUserId() async {
    final id = await _storage.read(key: AppConfig.userIdKey);
    return id != null ? int.tryParse(id) : null;
  }
  
  /// Sauvegarder l'email utilisateur
  Future<void> saveUserEmail(String email) async {
    await _storage.write(key: AppConfig.userEmailKey, value: email);
  }
  
  /// Obtenir l'email utilisateur
  Future<String?> getUserEmail() async {
    return await _storage.read(key: AppConfig.userEmailKey);
  }
  
  /// Sauvegarder les données utilisateur
  Future<void> saveUserData({
    required String token,
    required int userId,
    required String email,
  }) async {
    await saveToken(token);
    await saveUserId(userId);
    await saveUserEmail(email);
  }
  
  /// Effacer toutes les données
  Future<void> clearAll() async {
    await _storage.deleteAll();
  }
  
  /// Vérifier si l'utilisateur est connecté
  Future<bool> isLoggedIn() async {
    final token = await getToken();
    return token != null && token.isNotEmpty;
  }
}
