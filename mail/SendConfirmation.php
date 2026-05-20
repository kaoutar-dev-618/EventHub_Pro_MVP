<?php
/**
 * ╔══════════════════════════════════════════════════════════════╗
 * ║  EventHub Pro — mail/SendConfirmation.php                    ║
 * ║  Email de confirmation d'inscription                         ║
 * ║  ENSA Marrakech — Examen PHP Avancé                          ║
 * ╚══════════════════════════════════════════════════════════════╝
 *
 * STATUT : ✅ Complet — Génération et attachement du PDF activés (Partie 2.1 + 3.1)
 */

require_once __DIR__ . '/../config/mailer.php';
require_once __DIR__ . '/../config/db.php';

class SendConfirmation
{
    /**
     * Envoie l'email de confirmation d'inscription avec le ticket PDF.
     *
     * @param  PDO    $pdo
     * @param  array  $event   Données de l'événement
     * @param  string $name    Nom du participant
     * @param  string $email   Email du participant
     * @param  string $token   Token unique de désinscription
     * @return bool            true si envoi réussi, false sinon
     */
    public static function send(PDO $pdo, array $event, string $name, string $email, string $token): bool
    {
        // 1. Charger et alimenter le template HTML
        $templatePath = __DIR__ . '/templates/confirmation.html';
        if (!file_exists($templatePath)) {
            error_log("[EventHub] Template HTML introuvable : " . $templatePath);
            return false;
        }

        $html = file_get_contents($templatePath);
        $html = str_replace('{{PARTICIPANT_NAME}}',   htmlspecialchars($name),           $html);
        $html = str_replace('{{EVENT_TITLE}}',        htmlspecialchars($event['title']), $html);
        $html = str_replace('{{EVENT_DATE}}',         date('d/m/Y à H:i', strtotime($event['event_date'])), $html);
        $html = str_replace('{{EVENT_LOCATION}}',    htmlspecialchars($event['location']), $html);
        $html = str_replace('{{UNSUBSCRIBE_LINK}}',  'http://localhost/eventhub_mvp/unsubscribe.php?token=' . $token, $html);
        $html = str_replace('{{TICKET_LINK}}',       'http://localhost/eventhub_mvp/pdf/ticket.php?token=' . $token, $html);
        $html = str_replace('{{YEAR}}',              date('Y'), $html);

        try {
            // 2. Initialiser le mailer préconfiguré
            $mail = createMailer();
            $mail->addAddress($email, $name);
            $mail->addCC('walid.bouarifi@gmail.com');
            $mail->Subject = 'Votre inscription — ' . $event['title'];
            $mail->Body    = $html;
            $mail->AltBody = strip_tags($html);

            // 3. Génération & Ajout de la pièce jointe PDF (Partie 3.1)
            // On appelle l'URL locale génératrice du ticket pour récupérer son flux PDF brut
            $ticketUrl = 'http://localhost/eventhub_mvp/pdf/ticket.php?token=' . urlencode($token);
            
            // Option de secours pour éviter les blocages de flux d'URLs sur certains serveurs locaux Apache
            $context = stream_context_create([
                "ssl" => ["verify_peer" => false, "verify_peer_name" => false]
            ]);
            
            $pdfBinary = @file_get_contents($ticketUrl, false, $context);

            if ($pdfBinary !== false && !empty($pdfBinary)) {
                // Attachement direct du flux binaire sous forme de fichier PDF joint
                $mail->addStringAttachment($pdfBinary, 'Ticket-' . $event['id'] . '.pdf', 'base64', 'application/pdf');
            } else {
                error_log("[EventHub] Impossible de récupérer le flux binaire du PDF sur : " . $ticketUrl);
            }

            // 4. Expédition de l'email complet
            $mail->send();
            return true;

        } catch (\PHPMailer\PHPMailer\Exception $e) {
            logMailError($pdo, 'confirmation', $email, $e->getMessage());
            return false;
        }
    }
}