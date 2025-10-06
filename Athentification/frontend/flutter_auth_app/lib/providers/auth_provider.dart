import 'package:flutter/material.dart';
import '../services/auth_service.dart';
import '../services/storage_service.dart';
import '../models/user_model.dart';

/// Provider pour l'authentification
class AuthProvider with ChangeNotifier {
  final AuthService _authService = AuthService();
  final StorageService _storageService = StorageService();
  
  User? _currentUser;
  bool _isLoading = false;
  String? _errorMessage;
  
  User? get currentUser => _currentUser;
  bool get isLoading => _isLoading;
  String? get errorMessage => _errorMessage;
  bool get isAuthenticated => _currentUser != null;
  
  /// Définir le chargement
  void setLoading(bool value) {
    _isLoading = value;
    notifyListeners();
  }
  
  /// Définir l'erreur
  void setError(String? message) {
    _errorMessage = message;
    notifyListeners();
  }
  
  /// Effacer l'erreur
  void clearError() {
    _errorMessage = null;
    notifyListeners();
  }
  
  /// Inscription
  Future<Map<String, dynamic>?> register(
    String email,
    String password, {
    String? nom,
    String? prenom,
  }) async {
    setLoading(true);
    clearError();
    
    try {
      final response = await _authService.register(
        email,
        password,
        nom: nom,
        prenom: prenom,
      );
      
      if (response.success) {
        return response.data;
      } else {
        setError(response.message);
        return null;
      }
    } catch (e) {
      setError(e.toString());
      return null;
    } finally {
      setLoading(false);
    }
  }
  
  /// Vérifier OTP inscription
  Future<bool> verifyOTP(int userId, String otp) async {
    setLoading(true);
    clearError();
    
    try {
      final response = await _authService.verifyOTP(userId, otp);
      
      if (!response.success) {
        setError(response.message);
      }
      
      return response.success;
    } catch (e) {
      setError(e.toString());
      return false;
    } finally {
      setLoading(false);
    }
  }
  
  /// Connexion
  Future<bool> login(String email, String password) async {
    setLoading(true);
    clearError();
    
    try {
      final response = await _authService.login(email, password);
      
      if (response.success && response.data != null) {
        _currentUser = User.fromJson(response.data!['user']);
        notifyListeners();
        return true;
      } else {
        setError(response.message);
        return false;
      }
    } catch (e) {
      setError(e.toString());
      return false;
    } finally {
      setLoading(false);
    }
  }
  
  /// Déconnexion
  Future<void> logout() async {
    setLoading(true);
    
    try {
      await _authService.logout();
      _currentUser = null;
      notifyListeners();
    } catch (e) {
      setError(e.toString());
    } finally {
      setLoading(false);
    }
  }
  
  /// Charger l'utilisateur courant
  Future<void> loadCurrentUser() async {
    setLoading(true);
    clearError();
    
    try {
      final response = await _authService.getCurrentUser();
      
      if (response.success && response.data != null) {
        _currentUser = response.data;
        notifyListeners();
      } else {
        _currentUser = null;
        notifyListeners();
      }
    } catch (e) {
      _currentUser = null;
      notifyListeners();
    } finally {
      setLoading(false);
    }
  }
  
  /// Auto-login
  Future<bool> autoLogin() async {
    setLoading(true);
    
    try {
      final success = await _authService.autoLogin();
      
      if (success) {
        await loadCurrentUser();
      }
      
      return success;
    } catch (e) {
      return false;
    } finally {
      setLoading(false);
    }
  }
  
  /// Demander réinitialisation de mot de passe
  Future<Map<String, dynamic>?> requestPasswordReset(String email) async {
    setLoading(true);
    clearError();
    
    try {
      final response = await _authService.requestPasswordReset(email);
      
      if (response.success) {
        return response.data;
      } else {
        setError(response.message);
        return null;
      }
    } catch (e) {
      setError(e.toString());
      return null;
    } finally {
      setLoading(false);
    }
  }
  
  /// Vérifier OTP réinitialisation
  Future<bool> verifyPasswordOTP(int userId, String otp) async {
    setLoading(true);
    clearError();
    
    try {
      final response = await _authService.verifyPasswordOTP(userId, otp);
      
      if (!response.success) {
        setError(response.message);
      }
      
      return response.success;
    } catch (e) {
      setError(e.toString());
      return false;
    } finally {
      setLoading(false);
    }
  }
  
  /// Réinitialiser le mot de passe
  Future<bool> resetPassword(int userId, String otp, String newPassword) async {
    setLoading(true);
    clearError();
    
    try {
      final response = await _authService.resetPassword(userId, otp, newPassword);
      
      if (!response.success) {
        setError(response.message);
      }
      
      return response.success;
    } catch (e) {
      setError(e.toString());
      return false;
    } finally {
      setLoading(false);
    }
  }
}
