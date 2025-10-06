<?php

require_once __DIR__ . '/../vendor/autoload.php';

// Charger les variables d'environnement
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

// Gérer CORS
handleCORS();

// Requérir HTTPS en production (optionnel)
// requireHTTPS();

// Routage simple
$requestUri = $_SERVER['REQUEST_URI'];
$requestMethod = $_SERVER['REQUEST_METHOD'];

// Retirer le préfixe /public si présent
$requestUri = str_replace('/public', '', $requestUri);

// Parser l'URI
$uri = parse_url($requestUri, PHP_URL_PATH);
$uri = trim($uri, '/');

// Router
try {
    $authController = new \App\Controllers\AuthController();

    switch ($uri) {
        case 'api/register':
            if ($requestMethod === 'POST') {
                $authController->register();
            }
            break;

        case 'api/verify-otp':
            if ($requestMethod === 'POST') {
                $authController->verifyOTP();
            }
            break;

        case 'api/login':
            if ($requestMethod === 'POST') {
                $authController->login();
            }
            break;

        case 'api/logout':
            if ($requestMethod === 'POST') {
                $authController->logout();
            }
            break;

        case 'api/me':
            if ($requestMethod === 'GET') {
                $authController->me();
            }
            break;

        case 'api/request-password-reset':
            if ($requestMethod === 'POST') {
                $authController->requestPasswordReset();
            }
            break;

        case 'api/verify-password-otp':
            if ($requestMethod === 'POST') {
                $authController->verifyPasswordOTP();
            }
            break;

        case 'api/reset-password':
            if ($requestMethod === 'POST') {
                $authController->resetPassword();
            }
            break;

        case '':
        case 'api':
            jsonResponse([
                'success' => true,
                'message' => 'API d\'authentification',
                'version' => '1.0.0',
                'endpoints' => [
                    'POST /api/register' => 'Inscription',
                    'POST /api/verify-otp' => 'Vérification OTP inscription',
                    'POST /api/login' => 'Connexion',
                    'POST /api/logout' => 'Déconnexion',
                    'GET /api/me' => 'Informations utilisateur',
                    'POST /api/request-password-reset' => 'Demander réinitialisation',
                    'POST /api/verify-password-otp' => 'Vérifier OTP reset',
                    'POST /api/reset-password' => 'Réinitialiser mot de passe'
                ]
            ]);
            break;

        default:
            jsonResponse([
                'success' => false,
                'message' => 'Route non trouvée'
            ], 404);
    }
} catch (\Exception $e) {
    error_log("API Error: " . $e->getMessage());
    
    jsonResponse([
        'success' => false,
        'message' => $_ENV['APP_DEBUG'] === 'true' 
            ? $e->getMessage() 
            : 'Une erreur est survenue'
    ], 500);
}
