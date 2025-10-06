<?php

namespace App\Config;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mail
{
    /**
     * Créer une instance de PHPMailer configurée
     */
    public static function getInstance(): PHPMailer
    {
        $mail = new PHPMailer(true);

        try {
            // Configuration du serveur SMTP
            $mail->isSMTP();
            $mail->Host = $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = $_ENV['SMTP_USER'] ?? '';
            $mail->Password = $_ENV['SMTP_PASS'] ?? '';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = $_ENV['SMTP_PORT'] ?? 587;

            // Configuration de l'expéditeur
            $mail->setFrom(
                $_ENV['SMTP_FROM'] ?? $_ENV['SMTP_USER'],
                $_ENV['SMTP_FROM_NAME'] ?? 'Auth System'
            );

            // Configuration générale
            $mail->isHTML(true);
            $mail->CharSet = 'UTF-8';

        } catch (Exception $e) {
            error_log("Mail configuration error: " . $e->getMessage());
        }

        return $mail;
    }

    /**
     * Envoyer un email de vérification OTP
     */
    public static function sendOTPEmail(string $email, string $otp, string $type = 'inscription'): bool
    {
        try {
            $mail = self::getInstance();
            $mail->addAddress($email);

            $subject = $type === 'inscription' 
                ? 'Vérification de votre compte' 
                : 'Réinitialisation de mot de passe';

            $mail->Subject = $subject;
            $mail->Body = self::getOTPTemplate($otp, $type);
            $mail->AltBody = "Votre code OTP est : {$otp}";

            return $mail->send();
        } catch (Exception $e) {
            error_log("Failed to send OTP email: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Template HTML pour l'email OTP
     */
    private static function getOTPTemplate(string $otp, string $type): string
    {
        $title = $type === 'inscription' 
            ? 'Vérification de votre compte' 
            : 'Réinitialisation de votre mot de passe';

        $message = $type === 'inscription'
            ? 'Merci de vous être inscrit ! Utilisez le code ci-dessous pour vérifier votre compte.'
            : 'Vous avez demandé à réinitialiser votre mot de passe. Utilisez le code ci-dessous.';

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                  color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
        .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
        .otp-code { background: #fff; border: 2px dashed #667eea; padding: 20px; 
                    text-align: center; font-size: 32px; font-weight: bold; 
                    letter-spacing: 8px; margin: 20px 0; border-radius: 8px; }
        .warning { color: #e74c3c; font-size: 14px; margin-top: 20px; }
        .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{$title}</h1>
        </div>
        <div class="content">
            <p>Bonjour,</p>
            <p>{$message}</p>
            <div class="otp-code">{$otp}</div>
            <p class="warning">⚠️ Ce code est valide pendant 15 minutes.</p>
            <p class="warning">Si vous n'avez pas demandé ce code, ignorez cet email.</p>
        </div>
        <div class="footer">
            <p>&copy; 2025 Auth System. Tous droits réservés.</p>
        </div>
    </div>
</body>
</html>
HTML;
    }

    /**
     * Envoyer un email de confirmation de changement de mot de passe
     */
    public static function sendPasswordChangedEmail(string $email): bool
    {
        try {
            $mail = self::getInstance();
            $mail->addAddress($email);
            $mail->Subject = 'Votre mot de passe a été modifié';
            $mail->Body = self::getPasswordChangedTemplate();
            $mail->AltBody = "Votre mot de passe a été modifié avec succès.";

            return $mail->send();
        } catch (Exception $e) {
            error_log("Failed to send password changed email: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Template pour confirmation de changement de mot de passe
     */
    private static function getPasswordChangedTemplate(): string
    {
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #27ae60 0%, #229954 100%); 
                  color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
        .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
        .success { color: #27ae60; font-size: 18px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>✅ Mot de passe modifié</h1>
        </div>
        <div class="content">
            <p class="success">Votre mot de passe a été modifié avec succès !</p>
            <p>Si vous n'êtes pas à l'origine de cette modification, contactez-nous immédiatement.</p>
        </div>
    </div>
</body>
</html>
HTML;
    }
}
