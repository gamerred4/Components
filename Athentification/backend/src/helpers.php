<?php

/**
 * Fonctions helper globales
 */

/**
 * Retourner une réponse JSON
 */
function jsonResponse(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/**
 * Obtenir le corps de la requête en JSON
 */
function getJsonInput(): array
{
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    return $data ?? [];
}

/**
 * Valider un email
 */
function validateEmail(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Valider un mot de passe
 * Minimum 8 caractères, au moins une majuscule, une minuscule et un chiffre
 */
function validatePassword(string $password): array
{
    $errors = [];

    if (strlen($password) < 8) {
        $errors[] = 'Le mot de passe doit contenir au moins 8 caractères';
    }

    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Le mot de passe doit contenir au moins une majuscule';
    }

    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Le mot de passe doit contenir au moins une minuscule';
    }

    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Le mot de passe doit contenir au moins un chiffre';
    }

    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

/**
 * Obtenir le token Bearer depuis les headers
 */
function getBearerToken(): ?string
{
    $headers = getallheaders();
    
    if (isset($headers['Authorization'])) {
        $matches = [];
        if (preg_match('/Bearer\s+(.*)$/i', $headers['Authorization'], $matches)) {
            return $matches[1];
        }
    }

    return null;
}

/**
 * Gérer les erreurs CORS
 */
function handleCORS(): void
{
    // En développement, autoriser toutes les origines
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
    header("Access-Control-Max-Age: 3600");
    header("Access-Control-Allow-Credentials: true");

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit;
    }
}

/**
 * Logger une action dans la table audit_logs
 */
function logAction(int $userId = null, string $action, string $details = null): void
{
    try {
        $db = \App\Config\Database::getInstance();
        $stmt = $db->prepare("
            INSERT INTO audit_logs (user_id, action, details, ip, user_agent) 
            VALUES (:user_id, :action, :details, :ip, :user_agent)
        ");

        $stmt->execute([
            'user_id' => $userId,
            'action' => $action,
            'details' => $details,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
    } catch (\Exception $e) {
        error_log("Failed to log action: " . $e->getMessage());
    }
}

/**
 * Sanitiser une chaîne
 */
function sanitizeString(string $str): string
{
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

/**
 * Vérifier si la requête est en HTTPS (recommandé pour la production)
 */
function requireHTTPS(): void
{
    if (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off') {
        if ($_ENV['APP_ENV'] === 'production') {
            jsonResponse([
                'success' => false,
                'message' => 'HTTPS requis'
            ], 403);
        }
    }
}
