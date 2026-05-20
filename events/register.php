<?php
/**
 * ╔══════════════════════════════════════════════════════════════╗
 * ║  EventHub Pro — events/register.php                          ║
 * ║  Inscription d'un participant à un événement                 ║
 * ║  ENSA Marrakech — Examen PHP Avancé                          ║
 * ╚══════════════════════════════════════════════════════════════╝
 *
 * STATUT : ✅ Complet — Traitement, Mailer, Alerte 80% et Réponses JSON opérationnels
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

// Validation basique des données d'entrée
$eventId = isset($data['event_id']) ? (int)$data['event_id'] : 0;
$name    = isset($data['name'])     ? trim($data['name'])     : '';
$email   = isset($data['email'])    ? trim($data['email'])    : '';

if (!$eventId || !$name || !$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Données manquantes ou invalides.']);
    exit;
}

try {
    $pdo = getDB();

    // 1. Récupérer l'état actuel de l'événement
    $stmt = $pdo->prepare(
        'SELECT e.*, 
                COUNT(r.id) AS registered_count
         FROM events e
         LEFT JOIN registrations r ON r.event_id = e.id
         WHERE e.id = :id
         GROUP BY e.id'
    );
    $stmt->execute([':id' => $eventId]);
    $event = $stmt->fetch();

    if (!$event) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Événement introuvable.']);
        exit;
    }

    // 2. Contrôle de la capacité maximale
    if ($event['registered_count'] >= $event['capacity']) {
        echo json_encode(['success' => false, 'error' => 'Événement complet.', 'full' => true]);
        exit;
    }

    // 3. Détection préventive des doublons d'inscriptions
    $stmt = $pdo->prepare(
        'SELECT id FROM registrations WHERE event_id = :eid AND email = :email'
    );
    $stmt->execute([':eid' => $eventId, ':email' => $email]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Vous êtes déjà inscrit(e) à cet événement.']);
        exit;
    }

    // 4. Insertion de l'inscription et génération du token unique
    $token = bin2hex(random_bytes(32));

    $stmt = $pdo->prepare(
        'INSERT INTO registrations (event_id, name, email, token) VALUES (:eid, :name, :email, :token)'
    );
    $stmt->execute([':eid' => $eventId, ':name' => $name, ':email' => $email, ':token' => $token]);
    $registrationId = (int)$pdo->lastInsertId();

    // 5. Expédition asynchrone du mail de confirmation avec le PDF joint (Partie 2.1)
    require_once __DIR__ . '/../mail/SendConfirmation.php';
    try {
        SendConfirmation::send($pdo, $event, $name, $email, $token);
    } catch (\Throwable $e) {
        // Enregistre l'incident dans les logs serveur sans bloquer l'affichage utilisateur
        error_log('[EventHub] Email confirmation failed: ' . $e->getMessage());
    }

    // 6. Calcul de capacité et déclenchement de l'alerte des 80% (Partie 2.2)
    $newCount  = $event['registered_count'] + 1;
    $pct       = ($newCount / $event['capacity']) * 100;
    $alertSent = false;

    if ($pct >= 80 && !$event['alert_sent']) {
        require_once __DIR__ . '/../mail/AlertMailer.php';
        try {
            // Appel de la méthode d'envoi d'alerte à l'organisateur
            AlertMailer::sendCapacityAlert($pdo, $event);
            
            // Verrouillage de l'alerte en BD pour empêcher les futurs doublons d'emails d'alerte
            $pdo->prepare('UPDATE events SET alert_sent = 1 WHERE id = :id')
                ->execute([':id' => $eventId]);
            $alertSent = true;
        } catch (\Throwable $e) {
            error_log('[EventHub] Organizer capacity alert failed: ' . $e->getMessage());
        }
    }

    // 7. Envoi de la réponse JSON structurée pour l'interface AJAX (Partie 4.1)
    echo json_encode([
        'success'         => true,
        'registration_id' => $registrationId,
        'token'           => $token,
        'capacity_pct'    => round($pct),
        'is_full'         => ($newCount >= $event['capacity']),
        'alert_sent'      => $alertSent,
    ]);

} catch (PDOException $e) {
    error_log('[EventHub] register.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Erreur serveur interne.']);
}