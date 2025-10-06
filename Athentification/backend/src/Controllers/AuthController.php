<?php

namespace App\Controllers;

use App\Services\AuthService;

class AuthController
{
    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    /**
     * POST /api/register
     */
    public function register(): void
    {
        $data = getJsonInput();

        // Validation
        if (empty($data['email']) || empty($data['password'])) {
            jsonResponse([
                'success' => false,
                'message' => 'Email et mot de passe requis'
            ], 400);
        }

        $email = sanitizeString($data['email']);
        $password = $data['password'];
        
        // Paramètres optionnels : nom et prenom
        $nom = !empty($data['nom']) ? sanitizeString($data['nom']) : null;
        $prenom = !empty($data['prenom']) ? sanitizeString($data['prenom']) : null;

        // Valider l'email
        if (!validateEmail($email)) {
            jsonResponse([
                'success' => false,
                'message' => 'Email invalide'
            ], 400);
        }

        // Valider le mot de passe
        $passwordValidation = validatePassword($password);
        if (!$passwordValidation['valid']) {
            jsonResponse([
                'success' => false,
                'message' => 'Mot de passe invalide',
                'errors' => $passwordValidation['errors']
            ], 400);
        }

        // Inscription avec nom et prenom optionnels
        $result = $this->authService->register($email, $password, $nom, $prenom);
        $statusCode = $result['success'] ? 201 : 400;

        if ($result['success']) {
            logAction($result['data']['user_id'] ?? null, 'register', 'User registered');
        }

        jsonResponse($result, $statusCode);
    }

    /**
     * POST /api/verify-otp
     */
    public function verifyOTP(): void
    {
        $data = getJsonInput();

        if (empty($data['user_id']) || empty($data['otp'])) {
            jsonResponse([
                'success' => false,
                'message' => 'User ID et OTP requis'
            ], 400);
        }

        $userId = (int) $data['user_id'];
        $otp = sanitizeString($data['otp']);

        $result = $this->authService->verifyOTP($userId, $otp);
        $statusCode = $result['success'] ? 200 : 400;

        if ($result['success']) {
            logAction($userId, 'verify_otp', 'OTP verified successfully');
        }

        jsonResponse($result, $statusCode);
    }

    /**
     * POST /api/login
     */
    public function login(): void
    {
        $data = getJsonInput();

        if (empty($data['email']) || empty($data['password'])) {
            jsonResponse([
                'success' => false,
                'message' => 'Email et mot de passe requis'
            ], 400);
        }

        $email = sanitizeString($data['email']);
        $password = $data['password'];

        $result = $this->authService->login($email, $password);
        $statusCode = $result['success'] ? 200 : 401;

        if ($result['success']) {
            logAction($result['data']['user']['id'] ?? null, 'login', 'User logged in');
        } else {
            logAction(null, 'login_failed', "Failed login attempt for: {$email}");
        }

        jsonResponse($result, $statusCode);
    }

    /**
     * POST /api/logout
     */
    public function logout(): void
    {
        $token = getBearerToken();

        if (!$token) {
            jsonResponse([
                'success' => false,
                'message' => 'Token requis'
            ], 401);
        }

        $result = $this->authService->logout($token);
        logAction(null, 'logout', 'User logged out');
        jsonResponse($result);
    }

    /**
     * GET /api/me
     */
    public function me(): void
    {
        $token = getBearerToken();

        if (!$token) {
            jsonResponse([
                'success' => false,
                'message' => 'Token requis'
            ], 401);
        }

        $result = $this->authService->me($token);
        $statusCode = $result['success'] ? 200 : 401;

        jsonResponse($result, $statusCode);
    }

    /**
     * POST /api/request-password-reset
     */
    public function requestPasswordReset(): void
    {
        $data = getJsonInput();

        if (empty($data['email'])) {
            jsonResponse([
                'success' => false,
                'message' => 'Email requis'
            ], 400);
        }

        $email = sanitizeString($data['email']);

        if (!validateEmail($email)) {
            jsonResponse([
                'success' => false,
                'message' => 'Email invalide'
            ], 400);
        }

        $result = $this->authService->requestPasswordReset($email);
        
        logAction(null, 'request_password_reset', "Password reset requested for: {$email}");
        
        jsonResponse($result);
    }

    /**
     * POST /api/verify-password-otp
     */
    public function verifyPasswordOTP(): void
    {
        $data = getJsonInput();

        if (empty($data['user_id']) || empty($data['otp'])) {
            jsonResponse([
                'success' => false,
                'message' => 'User ID et OTP requis'
            ], 400);
        }

        $userId = (int) $data['user_id'];
        $otp = sanitizeString($data['otp']);

        $result = $this->authService->verifyPasswordOTP($userId, $otp);
        $statusCode = $result['success'] ? 200 : 400;

        if ($result['success']) {
            logAction($userId, 'verify_password_otp', 'Password reset OTP verified');
        }

        jsonResponse($result, $statusCode);
    }

    /**
     * POST /api/reset-password
     */
    public function resetPassword(): void
    {
        $data = getJsonInput();

        if (empty($data['user_id']) || empty($data['otp']) || empty($data['new_password'])) {
            jsonResponse([
                'success' => false,
                'message' => 'User ID, OTP et nouveau mot de passe requis'
            ], 400);
        }

        $userId = (int) $data['user_id'];
        $otp = sanitizeString($data['otp']);
        $newPassword = $data['new_password'];

        // Valider le nouveau mot de passe
        $passwordValidation = validatePassword($newPassword);
        if (!$passwordValidation['valid']) {
            jsonResponse([
                'success' => false,
                'message' => 'Mot de passe invalide',
                'errors' => $passwordValidation['errors']
            ], 400);
        }

        $result = $this->authService->resetPassword($userId, $newPassword, $otp);
        $statusCode = $result['success'] ? 200 : 400;

        if ($result['success']) {
            logAction($userId, 'reset_password', 'Password reset successfully');
        }

        jsonResponse($result, $statusCode);
    }
}
