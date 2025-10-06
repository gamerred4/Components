/// Modèle utilisateur
class User {
  final int id;
  final String email;
  final String? nom;
  final String? prenom;
  final String status;
  final String? createdAt;
  
  User({
    required this.id,
    required this.email,
    this.nom,
    this.prenom,
    required this.status,
    this.createdAt,
  });
  
  factory User.fromJson(Map<String, dynamic> json) {
    return User(
      id: json['id'] as int,
      email: json['email'] as String,
      nom: json['nom'] as String?,
      prenom: json['prenom'] as String?,
      status: json['status'] as String,
      createdAt: json['created_at'] as String?,
    );
  }
  
  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'email': email,
      'nom': nom,
      'prenom': prenom,
      'status': status,
      'created_at': createdAt,
    };
  }
  
  /// Obtenir le nom complet
  String get fullName {
    if (nom != null && prenom != null) {
      return '$prenom $nom';
    } else if (nom != null) {
      return nom!;
    } else if (prenom != null) {
      return prenom!;
    }
    return email;
  }
  
  /// Vérifier si le compte est actif
  bool get isActive => status == 'actif';
  
  /// Vérifier si le compte est bloqué
  bool get isBlocked => status == 'blocked';
  
  /// Vérifier si le compte est suspendu
  bool get isSuspended => status == 'suspendue';
  
  /// Vérifier si le compte est en attente
  bool get isPending => status == 'en_attente';
  
  /// Obtenir le badge de statut
  String get statusBadge {
    switch (status) {
      case 'actif':
        return '✅ Actif';
      case 'en_attente':
        return '⏳ En attente';
      case 'blocked':
        return '🚫 Bloqué';
      case 'suspendue':
        return '⚠️ Suspendu';
      case 'inactif':
        return '💤 Inactif';
      default:
        return status;
    }
  }
}
