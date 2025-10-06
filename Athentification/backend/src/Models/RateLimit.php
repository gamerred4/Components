<?php

namespace App\Models;

use App\Config\Database;
use PDO;

class RateLimit
{
    private PDO $db;
    private int $maxAttempts;
    private int $blockDuration; // en minutes

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->maxAttempts = (int) ($_ENV['MAX_LOGIN_ATTEMPTS'] ?? 3);
        $this->blockDuration = (int) ($_ENV['BLOCK_DURATION'] ?? 15);
    }

    /**
     * Vérifier si l'utilisateur ou l'IP est bloqué
     */
    public function isBlocked(?int $userId = null, ?string $ip = null): bool
    {
        $query = "SELECT blocked_until FROM rate_limits WHERE ";
        $params = [];

        if ($userId) {
            $query .= "user_id = :user_id";
            $params['user_id'] = $userId;
        } else {
            $query .= "ip = :ip";
            $params['ip'] = $ip ?? $_SERVER['REMOTE_ADDR'];
        }

        $query .= " AND blocked_until > NOW() LIMIT 1";

        $stmt = $this->db->prepare($query);
        $stmt->execute($params);

        return (bool) $stmt->fetch();
    }

    /**
     * Enregistrer une tentative échouée
     */
    public function recordAttempt(?int $userId = null, ?string $ip = null): array
    {
        $ip = $ip ?? $_SERVER['REMOTE_ADDR'];

        // Chercher l'entrée existante
        $stmt = $this->db->prepare("
            SELECT * FROM rate_limits 
            WHERE " . ($userId ? "user_id = :user_id" : "ip = :ip") . "
            LIMIT 1
        ");

        $params = $userId ? ['user_id' => $userId] : ['ip' => $ip];
        $stmt->execute($params);
        $rateLimit = $stmt->fetch();

        if ($rateLimit) {
            // Incrémenter les tentatives
            $newAttempts = $rateLimit['attempts'] + 1;
            $blockedUntil = null;

            if ($newAttempts >= $this->maxAttempts) {
                $blockedUntil = date('Y-m-d H:i:s', time() + ($this->blockDuration * 60));
            }

            $stmt = $this->db->prepare("
                UPDATE rate_limits 
                SET attempts = :attempts,
                    last_attempt_at = NOW(),
                    blocked_until = :blocked_until
                WHERE id = :id
            ");

            $stmt->execute([
                'attempts' => $newAttempts,
                'blocked_until' => $blockedUntil,
                'id' => $rateLimit['id']
            ]);

            return [
                'attempts' => $newAttempts,
                'blocked' => $newAttempts >= $this->maxAttempts,
                'blocked_until' => $blockedUntil
            ];
        } else {
            // Créer une nouvelle entrée
            $stmt = $this->db->prepare("
                INSERT INTO rate_limits (user_id, ip, attempts, last_attempt_at) 
                VALUES (:user_id, :ip, 1, NOW())
            ");

            $stmt->execute([
                'user_id' => $userId,
                'ip' => $ip
            ]);

            return [
                'attempts' => 1,
                'blocked' => false,
                'blocked_until' => null
            ];
        }
    }

    /**
     * Réinitialiser les tentatives
     */
    public function reset(?int $userId = null, ?string $ip = null): bool
    {
        $query = "DELETE FROM rate_limits WHERE ";
        $params = [];

        if ($userId) {
            $query .= "user_id = :user_id";
            $params['user_id'] = $userId;
        } else {
            $query .= "ip = :ip";
            $params['ip'] = $ip ?? $_SERVER['REMOTE_ADDR'];
        }

        $stmt = $this->db->prepare($query);
        return $stmt->execute($params);
    }

    /**
     * Obtenir le nombre de tentatives
     */
    public function getAttempts(?int $userId = null, ?string $ip = null): int
    {
        $query = "SELECT attempts FROM rate_limits WHERE ";
        $params = [];

        if ($userId) {
            $query .= "user_id = :user_id";
            $params['user_id'] = $userId;
        } else {
            $query .= "ip = :ip";
            $params['ip'] = $ip ?? $_SERVER['REMOTE_ADDR'];
        }

        $query .= " LIMIT 1";

        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $result = $stmt->fetch();

        return $result ? (int) $result['attempts'] : 0;
    }

    /**
     * Nettoyer les entrées expirées
     */
    public function cleanExpired(): int
    {
        $stmt = $this->db->prepare("
            DELETE FROM rate_limits 
            WHERE blocked_until < NOW() 
            OR (blocked_until IS NULL AND last_attempt_at < DATE_SUB(NOW(), INTERVAL 1 DAY))
        ");
        $stmt->execute();
        return $stmt->rowCount();
    }
}
