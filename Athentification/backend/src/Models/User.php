<?php

namespace App\Models;

use App\Config\Database;
use PDO;

/**
 * Modèle User - Gestion des utilisateurs
 * MISE À JOUR : nom, prenom, nb_try_otp, is_change_password
 */
class User
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Créer un nouvel utilisateur
     */
    public function create(string $email, string $password, ?string $nom = null, ?string $prenom = null): ?int
    {
        $passwordHash = password_hash($password, PASSWORD_ARGON2ID);

        $stmt = $this->db->prepare("
            INSERT INTO users (email, nom, prenom, password_hash, status, nb_try_otp, is_change_password) 
            VALUES (:email, :nom, :prenom, :password_hash, 'en_attente', 0, 0)
        ");

        $stmt->execute([
            'email' => $email,
            'nom' => $nom,
            'prenom' => $prenom,
            'password_hash' => $passwordHash
        ]);

        return (int) $this->db->lastInsertId() ?: null;
    }

    /**
     * Trouver un utilisateur par email
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    /**
     * Trouver un utilisateur par ID
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    /**
     * Mettre à jour l'OTP de l'utilisateur
     */
    public function updateOTP(int $userId, string $otp, int $expiryMinutes = 15): bool
    {
        $expiresAt = date('Y-m-d H:i:s', time() + ($expiryMinutes * 60));

        $stmt = $this->db->prepare("
            UPDATE users 
            SET otp = :otp, 
                otp_expires_at = :expires_at,
                nb_try_otp = 0
            WHERE id = :id
        ");

        return $stmt->execute([
            'otp' => $otp,
            'expires_at' => $expiresAt,
            'id' => $userId
        ]);
    }

    /**
     * Vérifier l'OTP de l'utilisateur
     * NOUVELLE LOGIQUE :
     * - Si 3 tentatives échouées ET status = 'en_attente' => SUPPRIMER le compte
     * - Si 3 tentatives échouées ET status = 'actif' => SUSPENDRE le compte
     */
    public function verifyOTP(int $userId, string $otp): array
    {
        $user = $this->findById($userId);

        if (!$user || !$user['otp']) {
            return ['success' => false, 'message' => 'Code OTP introuvable'];
        }

        // Vérifier l'expiration
        if (strtotime($user['otp_expires_at']) < time()) {
            return ['success' => false, 'message' => 'Le code OTP a expiré'];
        }

        // Vérifier le code
        if ($user['otp'] !== $otp) {
            // Incrémenter les tentatives
            $this->incrementOTPAttempts($userId);
            
            $attemptsLeft = 3 - ($user['nb_try_otp'] + 1);
            
            // Vérifier si on a atteint 3 tentatives
            if ($user['nb_try_otp'] + 1 >= 3) {
                if ($user['status'] === 'en_attente') {
                    // SUPPRIMER le compte si en attente
                    $this->deleteUser($userId);
                    return [
                        'success' => false,
                        'message' => 'Code OTP incorrect. Votre compte a été supprimé après 3 tentatives échouées. Veuillez vous réinscrire.',
                        'account_deleted' => true
                    ];
                } else {
                    // SUSPENDRE le compte si actif
                    $this->updateStatus($userId, 'suspendue');
                    return [
                        'success' => false,
                        'message' => 'Code OTP incorrect. Votre compte a été suspendu après 3 tentatives échouées. Contactez le support.',
                        'account_suspended' => true
                    ];
                }
            }
            
            return [
                'success' => false,
                'message' => "Code OTP incorrect. Il vous reste $attemptsLeft tentative(s).",
                'attempts_left' => $attemptsLeft
            ];
        }

        // OTP correct : réinitialiser les tentatives
        $this->resetOTPAttempts($userId);
        return ['success' => true, 'message' => 'Code OTP vérifié avec succès'];
    }

    /**
     * Incrémenter les tentatives OTP
     */
    private function incrementOTPAttempts(int $userId): void
    {
        $stmt = $this->db->prepare("
            UPDATE users 
            SET nb_try_otp = nb_try_otp + 1 
            WHERE id = :id
        ");
        $stmt->execute(['id' => $userId]);
    }

    /**
     * Réinitialiser les tentatives OTP
     */
    private function resetOTPAttempts(int $userId): void
    {
        $stmt = $this->db->prepare("
            UPDATE users 
            SET nb_try_otp = 0 
            WHERE id = :id
        ");
        $stmt->execute(['id' => $userId]);
    }

    /**
     * Activer le compte utilisateur après vérification OTP
     */
    public function activateAccount(int $userId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE users 
            SET status = 'actif',
                otp = NULL,
                otp_expires_at = NULL,
                nb_try_otp = 0
            WHERE id = :id
        ");

        return $stmt->execute(['id' => $userId]);
    }

    /**
     * Mettre à jour le statut de l'utilisateur
     */
    public function updateStatus(int $userId, string $status): bool
    {
        $validStatuses = ['en_attente', 'actif', 'inactif', 'blocked', 'suspendue'];

        if (!in_array($status, $validStatuses)) {
            return false;
        }

        $stmt = $this->db->prepare("UPDATE users SET status = :status WHERE id = :id");
        return $stmt->execute(['status' => $status, 'id' => $userId]);
    }

    /**
     * Activer le mode changement de mot de passe
     * Appelé après vérification OTP de reset password
     */
    public function enablePasswordChange(int $userId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE users 
            SET is_change_password = 1 
            WHERE id = :id
        ");

        return $stmt->execute(['id' => $userId]);
    }

    /**
     * Vérifier si l'utilisateur peut changer son mot de passe
     */
    public function canChangePassword(int $userId): bool
    {
        $user = $this->findById($userId);
        return $user && $user['is_change_password'] == 1;
    }

    /**
     * Mettre à jour le mot de passe
     * Réinitialise is_change_password à 0
     */
    public function updatePassword(int $userId, string $newPassword): bool
    {
        $passwordHash = password_hash($newPassword, PASSWORD_ARGON2ID);

        $stmt = $this->db->prepare("
            UPDATE users 
            SET password_hash = :password_hash,
                otp = NULL,
                otp_expires_at = NULL,
                nb_try_otp = 0,
                is_change_password = 0,
                status = 'actif'
            WHERE id = :id
        ");

        return $stmt->execute([
            'password_hash' => $passwordHash,
            'id' => $userId
        ]);
    }

    /**
     * Vérifier le mot de passe
     */
    public function verifyPassword(array $user, string $password): bool
    {
        return password_verify($password, $user['password_hash']);
    }

    /**
     * Supprimer un utilisateur
     * Utilisé quand un compte en_attente échoue 3 fois l'OTP
     */
    public function deleteUser(int $userId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM users WHERE id = :id");
        return $stmt->execute(['id' => $userId]);
    }

    /**
     * Obtenir les informations publiques de l'utilisateur
     */
    public function getPublicInfo(array $user): array
    {
        return [
            'id' => $user['id'],
            'email' => $user['email'],
            'nom' => $user['nom'] ?? null,
            'prenom' => $user['prenom'] ?? null,
            'status' => $user['status'],
            'created_at' => $user['created_at']
        ];
    }
}

