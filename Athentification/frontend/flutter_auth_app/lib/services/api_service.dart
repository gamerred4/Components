import 'package:dio/dio.dart';
import '../config/app_config.dart';

/// Service HTTP pour les appels API
class ApiService {
  late Dio _dio;
  
  ApiService() {
    _dio = Dio(
      BaseOptions(
        baseUrl: AppConfig.apiBaseUrl,
        connectTimeout: const Duration(milliseconds: AppConfig.requestTimeout),
        receiveTimeout: const Duration(milliseconds: AppConfig.requestTimeout),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
      ),
    );
    
    // Intercepteur pour les logs (développement)
    _dio.interceptors.add(
      LogInterceptor(
        requestBody: true,
        responseBody: true,
        error: true,
      ),
    );
  }
  
  /// Définir le token d'authentification
  void setAuthToken(String token) {
    _dio.options.headers['Authorization'] = 'Bearer $token';
  }
  
  /// Retirer le token d'authentification
  void removeAuthToken() {
    _dio.options.headers.remove('Authorization');
  }
  
  /// POST request
  Future<Response> post(String path, {Map<String, dynamic>? data}) async {
    try {
      return await _dio.post(path, data: data);
    } catch (e) {
      rethrow;
    }
  }
  
  /// GET request
  Future<Response> get(String path, {Map<String, dynamic>? queryParameters}) async {
    try {
      return await _dio.get(path, queryParameters: queryParameters);
    } catch (e) {
      rethrow;
    }
  }
  
  /// PUT request
  Future<Response> put(String path, {Map<String, dynamic>? data}) async {
    try {
      return await _dio.put(path, data: data);
    } catch (e) {
      rethrow;
    }
  }
  
  /// DELETE request
  Future<Response> delete(String path) async {
    try {
      return await _dio.delete(path);
    } catch (e) {
      rethrow;
    }
  }
  
  /// Gérer les erreurs API
  String handleError(dynamic error) {
    if (error is DioException) {
      switch (error.type) {
        case DioExceptionType.connectionTimeout:
        case DioExceptionType.sendTimeout:
        case DioExceptionType.receiveTimeout:
          return 'Délai de connexion dépassé';
        
        case DioExceptionType.badResponse:
          final statusCode = error.response?.statusCode;
          final message = error.response?.data['message'];
          
          if (statusCode == 401) {
            return 'Non autorisé. Veuillez vous reconnecter';
          } else if (statusCode == 404) {
            return 'Ressource non trouvée';
          } else if (statusCode == 500) {
            return 'Erreur serveur';
          }
          
          return message ?? 'Erreur: $statusCode';
        
        case DioExceptionType.cancel:
          return 'Requête annulée';
        
        case DioExceptionType.connectionError:
          return 'Erreur de connexion réseau';
        
        default:
          return 'Une erreur est survenue';
      }
    }
    
    return error.toString();
  }
}
