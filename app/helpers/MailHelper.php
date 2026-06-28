<?php

namespace App\Helpers;

class MailHelper
{
    public static function send(string $to, string $subject, string $body): bool
    {
        $mail = self::getInstance();
        if (!$mail) {
            return false;
        }

        try {
            $mail->addAddress($to);
            $mail->Subject = $subject;
            $mail->Body = $body;
            $mail->AltBody = strip_tags(str_replace('</p>', "\n", $body));
            return $mail->send();
        } catch (\Exception $e) {
            error_log('Mail error: ' . $e->getMessage());
            return false;
        }
    }

    public static function sendConfirmationInscription(array $etudiant): bool
    {
        $subject = 'Confirmation de votre inscription — ' . APP_NAME;
        $body = '<p>Bonjour ' . htmlspecialchars($etudiant['prenom'] ?? '') . ',</p>' .
                '<p>Votre inscription a été validée.</p>' .
                '<p><strong>Matricule :</strong> ' . htmlspecialchars($etudiant['matricule'] ?? '') . '<br>' .
                '<strong>Filière :</strong> ' . htmlspecialchars($etudiant['filiere_libelle'] ?? '') . '</p>' .
                '<p>Cordialement,<br>' . htmlspecialchars(APP_NAME) . '</p>';

        return self::send($etudiant['email'] ?? '', $subject, $body);
    }

    public static function sendRejetInscription(array $inscription): bool
    {
        $subject = 'Votre demande d\'inscription — ' . APP_NAME;
        $body = '<p>Bonjour ' . htmlspecialchars($inscription['prenom'] ?? '') . ',</p>' .
                '<p>Nous vous informons que votre demande d\'inscription n\'a pas été retenue.</p>' .
                '<p>Merci de contacter l\'administration pour plus d\'informations.</p>' .
                '<p>Cordialement,<br>' . htmlspecialchars(APP_NAME) . '</p>';

        return self::send($inscription['email'] ?? '', $subject, $body);
    }

    public static function sendAlerteAbsence(array $data): bool
    {
        $subject = 'Alerte absence — ' . APP_NAME;
        $body = '<p>Bonjour ' . htmlspecialchars($data['prenom'] ?? '') . ',</p>' .
                '<p>Nous avons détecté un seuil d\'absence atteint pour l\'EC <strong>' . htmlspecialchars(($data['ec_code'] ?? '') . ' - ' . ($data['ec_libelle'] ?? '')) . '</strong>.</p>' .
                '<p>Nombre total d\'heures d\'absence : <strong>' . htmlspecialchars((string)($data['total_heures'] ?? 0)) . '</strong>.<br>' .
                'Seuil d\'alerte : <strong>' . htmlspecialchars((string)($data['threshold'] ?? 0)) . '</strong> heures.</p>' .
                '<p>Merci de contacter l\'administration pour régulariser votre dossier.</p>' .
                '<p>Cordialement,<br>' . htmlspecialchars(APP_NAME) . '</p>';

        return self::send($data['email'] ?? '', $subject, $body);
    }

    private static function getInstance()
    {
        $class = 'PHPMailer\\PHPMailer\\PHPMailer';
        if (!class_exists($class)) {
            error_log('PHPMailer is not installed. Run composer install.');
            return null;
        }

        try {
            $mail = new $class(true);
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USER;
            $mail->Password = SMTP_PASS;
            $mail->SMTPSecure = 'tls';
            $mail->Port = SMTP_PORT;
            $mail->setFrom(SMTP_FROM, APP_NAME);
            $mail->CharSet = 'UTF-8';
            $mail->isHTML(true);
            return $mail;
        } catch (\Exception $e) {
            error_log('Mail init error: ' . $e->getMessage());
            return null;
        }
    }
}
