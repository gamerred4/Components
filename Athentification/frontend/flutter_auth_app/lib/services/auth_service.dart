import 'package:dio/dio.dart';
import 'api_service.dart';
import 'storage_service.dart';
import '../models/user_model.dart';
import '../models/api_response.dart';

/// Service d'authentification
class AuthService {
  final ApiService _apiService = ApiService();
  final StorageService _storageService = StorageService();
  
  /// Inscription
  Future<ApiResponse> register(
    String email,
    String password, {
    String? nom,
    String? prenom,
  }) async {
    try {
      final data = {
        'email': email,
        'password': password,
      };
      
      if (nom != null && nom.isNotEmpty) {
        data['nom'] = nom;
      }
      
      if (prenom != null && prenom.isNotEmpty) {
        data['prenom'] = prenom;
      }
      
      final response = await _apiService.post('/register', data: data);
      
      return ApiResponse.fromJson(response.data);
    } catch (e) {
      return ApiResponse(
        success: false,
        message: _apiService.handleError(e),
      );
    }
  }
  
  /// Vérifier OTP inscription
  Future<ApiResponse> verifyOTP(int userId, String otp) async {
    try {
      final response = await _apiService.post(
        '/verify-otp',
        data: {
          'user_id': userId,
          'otp': otp,
        },
      );
      
      return ApiResponse.fromJson(response.data);
    } catch (e) {
      return ApiResponse(
        success: false,
        message: _apiService.handleError(e),
      );
    }
  }
  
  /// Connexion
  Future<ApiResponse<Map<String, dynamic>>> login(String email, String password) async {
    try {
      final response = await _apiService.post(
        '/login',
        data: {
          'email': email,
          'password': password,
        },
      );
      
      final apiResponse = ApiResponse<Map<String, dynamic>>.fromJson(response.data);
      
      // Sauvegarder les données si succès
      if (apiResponse.success && apiResponse.data != null) {
        final token = apiResponse.data!['token'] as String;
        final user = User.fromJson(apiResponse.data!['user']);
        
        await _storageService.saveUserData(
          token: token,
          userId: user.id,
          email: user.email,
        );
        
        _apiService.setAuthToken(token);
      }
      
      return apiResponse;
    } catch (e) {
      return ApiResponse(
        success: false,
        message: _apiService.handleError(e),
      );
    }
  }
  
  /// Déconnexion
  Future<ApiResponse> logout() async {
    try {
      final token = await _storageService.getToken();
      
      if (token != null) {
        _apiService.setAuthToken(token);
        await _apiService.post('/logout');
      }
      
      await _storageService.clearAll();
      _apiService.removeAuthToken();
      
      return ApiResponse(
        success: true,
        message: 'Déconnexion réussie',
      );
    } catch (e) {
      // Même en cas d'erreur, on nettoie le stockage local
      await _storageService.clearAll();
      _apiService.removeAuthToken();
      
      return ApiResponse(
        success: true,
        message: 'Déconnexion réussie',
      );
    }
  }
  
  /// Obtenir les informations de l'utilisateur connecté
  Future<ApiResponse<User>> getCurrentUser() async {
    try {
      final token = await _storageService.getToken();
      
      if (token == null) {
        return ApiResponse(
          success: false,
          message: 'Non connecté',
        );
      }
      
      _apiService.setAuthToken(token);
      
      final response = await _apiService.get('/me');
      final apiResponse = ApiResponse<Map<String, dynamic>>.fromJson(response.data);
      
      if (apiResponse.success && apiResponse.data != null) {
        final user = User.fromJson(apiResponse.data!);
        return ApiResponse(
          success: true,
          message: apiResponse.message,
          data: user,
        );
      }
      
      return ApiResponse(
        success: false,
        message: apiResponse.message,
      );
    } catch (e) {
      return ApiResponse(
        success: false,
        message: _apiService.handleError(e),
      );
    }
  }
  
  /// Demander réinitialisation de mot de passe
  Future<ApiResponse> requestPasswordReset(String email) async {
    try {
      final response = await _apiService.post(
        '/request-password-reset',
        data: {'email': email},
      );
      
      return ApiResponse.fromJson(response.data);
    } catch (e) {
      return ApiResponse(
        success: false,
        message: _apiService.handleError(e),
      );
    }
  }
  
  /// Vérifier OTP réinitialisation
  Future<ApiResponse> verifyPasswordOTP(int userId, String otp) async {
    try {
      final response = await _apiService.post(
        '/verify-password-otp',
        data: {
          'user_id': userId,
          'otp': otp,
        },
      );
      
      return ApiResponse.fromJson(response.data);
    } catch (e) {
      return ApiResponse(
        success: false,
        message: _apiService.handleError(e),
      );
    }
  }
  
  /// Réinitialiser le mot de passe
  Future<ApiResponse> resetPassword(int userId, String otp, String newPassword) async {
    try {
      final response = await _apiService.post(
        '/reset-password',
        data: {
          'user_id': userId,
          'otp': otp,
          'new_password': newPassword,
        },
      );
      
      return ApiResponse.fromJson(response.data);
    } catch (e) {
      return ApiResponse(
        success: false,
        message: _apiService.handleError(e),
      );
    }
  }
  
  /// Auto-login au démarrage
  Future<bool> autoLogin() async {
    final isLoggedIn = await _storageService.isLoggedIn();
    
    if (!isLoggedIn) {
      return false;
    }
    
    // Vérifier la validité du token
    final response = await getCurrentUser();
    return response.success;
  }
}
