<?php

namespace App\Services;

use App\Models\User;
use App\Models\Token;
use App\Models\RateLimit;
use App\Config\Mail;

/**
 * Service d'authentification - VERSION MISE À JOUR
 * Inclut : nom, prenom, nb_try_otp, is_change_password
 * Logique : 3 tentatives OTP => suppression si pending, suspension si actif
 */
class AuthService
{
    private User $userModel;
    private Token $tokenModel;
    private RateLimit $rateLimitModel;

    public function __construct()
    {
        $this->userModel = new User();
        $this->tokenModel = new Token();
        $this->rateLimitModel = new RateLimit();
    }

    /**
     * Inscription d'un nouvel utilisateur
     */
    public function register(string $email, string $password, ?string $nom = null, ?string $prenom = null): array
    {
        // Vérifier si l'email existe déjà
        if ($this->userModel->findByEmail($email)) {
            return [
                'success' => false,
                'message' => 'Cet email est déjà utilisé'
            ];
        }

        // Créer l'utilisateur avec nom et prenom
        $userId = $this->userModel->create($email, $password, $nom, $prenom);

        if (!$userId) {
            return [
                'success' => false,
                'message' => 'Erreur lors de la création du compte'
            ];
        }

        // Générer et envoyer l'OTP
        $otp = $this->generateOTP();
        $this->userModel->updateOTP($userId, $otp);

        if (!Mail::sendOTPEmail($email, $otp, 'inscription')) {
            return [
                'success' => false,
                'message' => 'Erreur lors de l\'envoi de l\'email de vérification'
            ];
        }

        logAction($userId, 'register', "Inscription - Email: $email");

        return [
            'success' => true,
            'message' => 'Compte créé avec succès. Vérifiez votre email pour le code OTP',
            'data' => [
                'user_id' => $userId,
                'email' => $email
            ]
        ];
    }

    /**
     * Vérification de l'OTP d'inscription
     * Si 3 tentatives échouées et status = 'en_attente' => SUPPRIMER le compte
     */
    public function verifyOTP(int $userId, string $otp): array
    {
        $user = $this->userModel->findById($userId);

        if (!$user) {
            return [
                'success' => false,
                'message' => 'Utilisateur introuvable'
            ];
        }

        if ($user['status'] !== 'en_attente') {
            return [
                'success' => false,
                'message' => 'Compte déjà vérifié'
            ];
        }

        // Vérifier l'OTP avec gestion des tentatives (retourne un array détaillé)
        $result = $this->userModel->verifyOTP($userId, $otp);

        if (!$result['success']) {
            // Compte supprimé ou suspendu
            if (isset($result['account_deleted'])) {
                logAction($userId, 'otp_failed_deleted', 'Compte supprimé après 3 tentatives OTP échouées');
            } elseif (isset($result['account_suspended'])) {
                logAction($userId, 'otp_failed_suspended', 'Compte suspendu après 3 tentatives OTP échouées');
            } else {
                logAction($userId, 'otp_failed', "Tentative OTP échouée. Reste: " . ($result['attempts_left'] ?? 0));
            }

            return $result;
        }

        // Activer le compte
        $this->userModel->activateAccount($userId);

        logAction($userId, 'otp_verified', 'OTP vérifié - Compte activé');

        return [
            'success' => true,
            'message' => 'Compte activé avec succès'
        ];
    }

    /**
     * Connexion de l'utilisateur
     */
    public function login(string $email, string $password): array
    {
        // Vérifier le rate limiting par IP
        if ($this->rateLimitModel->isBlocked(null, $_SERVER['REMOTE_ADDR'])) {
            return [
                'success' => false,
                'message' => 'Trop de tentatives. Réessayez plus tard'
            ];
        }

        // Trouver l'utilisateur
        $user = $this->userModel->findByEmail($email);

        if (!$user) {
            $this->rateLimitModel->recordAttempt(null, $_SERVER['REMOTE_ADDR']);
            return [
                'success' => false,
                'message' => 'Email ou mot de passe incorrect'
            ];
        }

        // Vérifier si l'utilisateur est bloqué
        if ($this->rateLimitModel->isBlocked($user['id'])) {
            return [
                'success' => false,
                'message' => 'Compte temporairement bloqué. Réessayez plus tard'
            ];
        }

        // Vérifier le statut du compte
        if ($user['status'] === 'blocked') {
            return [
                'success' => false,
                'message' => 'Votre compte a été bloqué'
            ];
        }

        if ($user['status'] === 'suspendue') {
            return [
                'success' => false,
                'message' => 'Votre compte est suspendu. Contactez le support'
            ];
        }

        if ($user['status'] !== 'actif') {
            return [
                'success' => false,
                'message' => 'Veuillez d\'abord activer votre compte'
            ];
        }

        // Vérifier le mot de passe
        if (!$this->userModel->verifyPassword($user, $password)) {
            $rateLimitInfo = $this->rateLimitModel->recordAttempt($user['id']);

            // Bloquer définitivement après 10 tentatives
            $totalAttempts = $rateLimitInfo['attempts'];
            if ($totalAttempts >= (int) ($_ENV['MAX_TOTAL_ATTEMPTS'] ?? 10)) {
                $this->userModel->updateStatus($user['id'], 'blocked');
                logAction($user['id'], 'login_failed_blocked', 'Compte bloqué après 10 tentatives');
                return [
                    'success' => false,
                    'message' => 'Compte bloqué définitivement suite à de multiples tentatives'
                ];
            }

            logAction($user['id'], 'login_failed', "Tentative de connexion échouée. Total: $totalAttempts");

            return [
                'success' => false,
                'message' => 'Email ou mot de passe incorrect',
                'data' => [
                    'attempts' => $totalAttempts,
                    'blocked' => $rateLimitInfo['blocked']
                ]
            ];
        }

        // Réinitialiser le rate limit
        $this->rateLimitModel->reset($user['id']);

        // Créer un token
        $token = $this->tokenModel->create($user['id']);

        logAction($user['id'], 'login_success', 'Connexion réussie');

        return [
            'success' => true,
            'message' => 'Connexion réussie',
            'data' => [
                'token' => $token,
                'user' => $this->userModel->getPublicInfo($user)
            ]
        ];
    }

    /**
     * Déconnexion
     */
    public function logout(string $token): array
    {
        $tokenData = $this->tokenModel->verify($token);
        if ($tokenData) {
            logAction($tokenData['user_id'], 'logout', 'Déconnexion');
        }

        $this->tokenModel->revoke($token);

        return [
            'success' => true,
            'message' => 'Déconnexion réussie'
        ];
    }

    /**
     * Obtenir les informations de l'utilisateur connecté
     */
    public function me(string $token): array
    {
        $tokenData = $this->tokenModel->verify($token);

        if (!$tokenData) {
            return [
                'success' => false,
                'message' => 'Token invalide ou expiré'
            ];
        }

        $user = $this->userModel->findById($tokenData['user_id']);

        return [
            'success' => true,
            'data' => $this->userModel->getPublicInfo($user)
        ];
    }

    /**
     * Demander une réinitialisation de mot de passe
     */
    public function requestPasswordReset(string $email): array
    {
        $user = $this->userModel->findByEmail($email);

        if (!$user) {
            // Ne pas révéler si l'email existe ou non
            return [
                'success' => true,
                'message' => 'Si cet email existe, vous recevrez un code de vérification'
            ];
        }

        if ($user['status'] !== 'actif') {
            return [
                'success' => false,
                'message' => 'Votre compte doit être actif pour réinitialiser le mot de passe'
            ];
        }

        // Générer et envoyer l'OTP
        $otp = $this->generateOTP();
        $this->userModel->updateOTP($user['id'], $otp, 10);

        if (!Mail::sendOTPEmail($email, $otp, 'reset_password')) {
            return [
                'success' => false,
                'message' => 'Erreur lors de l\'envoi de l\'email'
            ];
        }

        logAction($user['id'], 'password_reset_requested', 'Demande de réinitialisation');

        return [
            'success' => true,
            'message' => 'Code de vérification envoyé par email',
            'data' => [
                'user_id' => $user['id']
            ]
        ];
    }

    /**
     * Vérifier l'OTP de réinitialisation de mot de passe
     * Si 3 tentatives échouées et status = 'actif' => SUSPENDRE le compte
     * Si OK => Activer is_change_password = 1
     */
    public function verifyPasswordOTP(int $userId, string $otp): array
    {
        $user = $this->userModel->findById($userId);

        if (!$user) {
            return [
                'success' => false,
                'message' => 'Utilisateur introuvable'
            ];
        }

        // Vérifier l'OTP avec gestion des tentatives (retourne un array détaillé)
        $result = $this->userModel->verifyOTP($userId, $otp);

        if (!$result['success']) {
            // Compte suspendu si actif après 3 tentatives
            if (isset($result['account_suspended'])) {
                logAction($userId, 'password_otp_failed_suspended', 'Compte suspendu après 3 tentatives OTP reset password');
            } else {
                logAction($userId, 'password_otp_failed', "Tentative OTP reset échouée. Reste: " . ($result['attempts_left'] ?? 0));
            }

            return $result;
        }

        // OTP correct => Activer le mode changement de mot de passe
        $this->userModel->enablePasswordChange($userId);

        logAction($userId, 'password_otp_verified', 'OTP reset password vérifié');

        return [
            'success' => true,
            'message' => 'Code vérifié. Vous pouvez maintenant changer votre mot de passe'
        ];
    }

    /**
     * Réinitialiser le mot de passe
     * Nécessite is_change_password = 1
     */
    public function resetPassword(int $userId, string $newPassword, string $otp): array
    {
        $user = $this->userModel->findById($userId);

        if (!$user) {
            return [
                'success' => false,
                'message' => 'Utilisateur introuvable'
            ];
        }

        // Vérifier que l'utilisateur peut changer son mot de passe
        if (!$this->userModel->canChangePassword($userId)) {
            return [
                'success' => false,
                'message' => 'Vous devez d\'abord vérifier le code OTP'
            ];
        }

        // Mettre à jour le mot de passe (remet is_change_password à 0 automatiquement)
        if (!$this->userModel->updatePassword($userId, $newPassword)) {
            return [
                'success' => false,
                'message' => 'Erreur lors de la mise à jour du mot de passe'
            ];
        }

        // Révoquer tous les tokens existants
        $this->tokenModel->revokeAllByUser($userId);

        // Envoyer un email de confirmation
        Mail::sendPasswordChangedEmail($user['email']);

        logAction($userId, 'password_reset_success', 'Mot de passe réinitialisé');

        return [
            'success' => true,
            'message' => 'Mot de passe modifié avec succès'
        ];
    }

    /**
     * Générer un code OTP
     */
    private function generateOTP(int $length = 6): string
    {
        return str_pad((string) random_int(0, 999999), $length, '0', STR_PAD_LEFT);
    }
}
