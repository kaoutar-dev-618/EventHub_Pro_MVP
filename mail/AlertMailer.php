<?php
/**
 * ╔══════════════════════════════════════════════════════════════╗
 * ║  EventHub Pro — mail/AlertMailer.php                        ║
 * ║  Email d'alerte organisateur (seuil 80%)                    ║
 * ║  ENSA Marrakech — Examen PHP Avancé                         ║
 * ╚══════════════════════════════════════════════════════════════╝
 *
 * STATUT : 🔴 À compléter — Partie 2.2
 *
 * APPELÉ DEPUIS : events/register.php quand taux >= 80%
 *
 * QUESTION DE CONCEPTION (à répondre dans CHOIX_TECHNIQUES.md) :
 *   Comment éviter d'envoyer cet email plusieurs fois pour le même
 *   événement quand plusieurs personnes s'inscrivent rapidement ?
 *   Implémentez votre solution dans sendCapacityAlert() et commentez-la.
 */

require_once __DIR__ . '/../config/mailer.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../pdf/report.php';

class AlertMailer
{
    /**
     * Envoie l'email d'alerte de capacité à l'organisateur.
     *
     * @param  PDO   $pdo
     * @param  array $event   Données complètes de l'événement
     * @return bool
     */
    public static function sendCapacityAlert(PDO $pdo, array $event): bool
    {
        // ════════════════════════════════════════════════════════════════
        // TODO 2.2.A — Vérifier si l'alerte a déjà été envoyée
        // ════════════════════════════════════════════════════════════════
          // Approche : colonne alert_sent en BD → la plus fiable
    if ($event['alert_sent']) {
     return false; // Déjà envoyé, on ne renvoie pas
}


        // ════════════════════════════════════════════════════════════════
        // TODO 2.2.B — Générer le rapport PDF en fichier temporaire
        // ════════════════════════════════════════════════════════════════
        $tempPdf = sys_get_temp_dir() . '/report_event_' . $event['id'] . '.pdf';
        generateReportPDF($pdo, $event['id'], 'F', $tempPdf);
        // ════════════════════════════════════════════════════════════════
        // TODO 2.2.C — Charger le template et envoyer l'email
        // ════════════════════════════════════════════════════════════════
        $html = file_get_contents(__DIR__ . '/templates/alert.html');
$html = str_replace('{{ORGANIZER_NAME}}',  htmlspecialchars($event['organizer_email']), $html);
$html = str_replace('{{EVENT_TITLE}}',     htmlspecialchars($event['title']),           $html);
$html = str_replace('{{FILL_PCT}}',        round($event['registered_count'] / $event['capacity'] * 100), $html);
$html = str_replace('{{REGISTERED}}',      $event['registered_count'],                 $html);
$html = str_replace('{{CAPACITY}}',        $event['capacity'],                         $html);
$html = str_replace('{{DASHBOARD_LINK}}',  'http://localhost/eventhub_mvp/dashboard.php', $html);

try {
    $mail = createMailer();
    $mail->addAddress($event['organizer_email']);
    $mail->Subject = 'Alerte capacite — ' . $event['title'];
    $mail->Body    = $html;
    $mail->AltBody = strip_tags($html);
    $mail->addAttachment($tempPdf, 'rapport_' . $event['id'] . '.pdf');
    $mail->send();

    // Marquer alerte comme envoyée en BD
    $pdo->prepare('UPDATE events SET alert_sent = 1 WHERE id = :id')
        ->execute([':id' => $event['id']]);

    @unlink($tempPdf); // Supprimer le fichier temporaire
    return true;

} catch (\PHPMailer\PHPMailer\Exception $e) {
    logMailError($pdo, 'capacity_alert', $event['organizer_email'], $e->getMessage());
    return false;
}
    }
}
