<?php

namespace App\Models;

use App\Config\Database;
use PDO;

class Token
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Créer un nouveau token
     */
    public function create(int $userId, int $expiryDays = 7): string
    {
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + ($expiryDays * 24 * 60 * 60));

        $stmt = $this->db->prepare("
            INSERT INTO tokens (user_id, token, expires_at, ip, user_agent) 
            VALUES (:user_id, :token, :expires_at, :ip, :user_agent)
        ");

        $stmt->execute([
            'user_id' => $userId,
            'token' => $token,
            'expires_at' => $expiresAt,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);

        return $token;
    }

    /**
     * Vérifier la validité d'un token
     */
    public function verify(string $token): ?array
    {
        $stmt = $this->db->prepare("
            SELECT t.*, u.id as user_id, u.email, u.status
            FROM tokens t
            JOIN users u ON t.user_id = u.id
            WHERE t.token = :token 
            AND t.revoked = 0
            AND t.expires_at > NOW()
            LIMIT 1
        ");

        $stmt->execute(['token' => $token]);
        $result = $stmt->fetch();

        return $result ?: null;
    }

    /**
     * Révoquer un token
     */
    public function revoke(string $token): bool
    {
        $stmt = $this->db->prepare("UPDATE tokens SET revoked = 1 WHERE token = :token");
        return $stmt->execute(['token' => $token]);
    }

    /**
     * Révoquer tous les tokens d'un utilisateur
     */
    public function revokeAllByUser(int $userId): bool
    {
        $stmt = $this->db->prepare("UPDATE tokens SET revoked = 1 WHERE user_id = :user_id");
        return $stmt->execute(['user_id' => $userId]);
    }

    /**
     * Nettoyer les tokens expirés
     */
    public function cleanExpired(): int
    {
        $stmt = $this->db->prepare("DELETE FROM tokens WHERE expires_at < NOW() OR revoked = 1");
        $stmt->execute();
        return $stmt->rowCount();
    }

    /**
     * Obtenir tous les tokens actifs d'un utilisateur
     */
    public function getActiveTokensByUser(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT id, token, expires_at, ip, user_agent, created_at
            FROM tokens 
            WHERE user_id = :user_id 
            AND revoked = 0
            AND expires_at > NOW()
            ORDER BY created_at DESC
        ");

        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }
}
