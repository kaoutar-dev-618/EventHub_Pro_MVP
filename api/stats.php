<?php
/**
 * ╔══════════════════════════════════════════════════════════════╗
 * ║  EventHub Pro — api/stats.php                               ║
 * ║  Endpoint AJAX — Statistiques temps réel (Dashboard)        ║
 * ║  ENSA Marrakech — Examen PHP Avancé                         ║
 * ╚══════════════════════════════════════════════════════════════╝
 *
 * STATUT : 🔴 À créer entièrement — Partie 4.2
 *
 * CE FICHIER DOIT RETOURNER (JSON) :
 * ┌────────────────────────────────────────────────────────────┐
 * │  {                                                          │
 * │    "success": true,                                         │
 * │    "generated_at": "2025-09-20 14:32:00",                  │
 * │                                                             │
 * │    "summary": {                                             │
 * │      "total_events"    : 6,                                 │
 * │      "total_registered": 384,                               │
 * │      "new_last_24h"    : 12,     ← inscriptions < 24h      │
 * │      "avg_fill_pct"    : 67,     ← taux moyen arrondi       │
 * │      "alert_count"     : 2       ← événements >= 80%        │
 * │    },                                                       │
 * │                                                             │
 * │    "top3": [                                                 │
 * │      { "id":1, "title":"...", "fill_pct":85, "reg":170 },  │
 * │      ...                                                    │
 * │    ],                                                       │
 * │                                                             │
 * │    "per_event": [                                            │
 * │      { "id":1, "title":"...", "capacity":200,               │
 * │        "registered":170, "fill_pct":85, "is_full":false },  │
 * │      ...                                                    │
 * │    ],                                                       │
 * │                                                             │
 * │    "registrations_by_day": [                                 │
 * │      { "day": "2025-09-15", "count": 5 },                   │
 * │      ...                                                    │
 * │    ]   ← Derniers 7 jours, pour le graphique PDF            │
 * │  }                                                          │
 * └────────────────────────────────────────────────────────────┘
 *
 * CONTRAINTES :
 *   → Accès réservé aux organisateurs connectés (vérifier la session)
 *   → Toutes les requêtes en PDO préparé
 *   → En cas d'erreur : retourner JSON { success: false, error: "..." }
 *   → Temps de réponse < 500ms (pas de requête N+1 !)
 *
 * CONSEIL : Une seule requête avec sous-requêtes vaut mieux que
 *           6 requêtes séparées dans une boucle.
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

// ════════════════════════════════════════════════════════════════════════
// TODO 4.2 — Implémentez cet endpoint complet
// ════════════════════════════════════════════════════════════════════════

// Étapes suggérées :
//
// 1. Vérifier que l'utilisateur est organisateur (session)
//    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'organizer') { 403 }
//
// 2. Ouvrir la connexion PDO
//    $pdo = getDB();
//
// 3. Requête summary — total inscrits, nouveaux 24h, taux moyen, alertes
//
// 4. Requête top3 — ORDER BY fill_pct DESC LIMIT 3
//
// 5. Requête per_event — tous les événements avec leurs stats
//
// 6. Requête registrations_by_day — 7 derniers jours
//    GROUP BY DATE(registered_at) ORDER BY day ASC
//
// 7. Encoder et retourner le JSON

try {
    $pdo = getDB();

    // REQUÊTE 1 : résumé global
    $summary = $pdo->query(
        "SELECT
            COUNT(DISTINCT e.id)                                      AS total_events,
            COUNT(r.id)                                               AS total_registered,
            SUM(r.registered_at >= NOW() - INTERVAL 24 HOUR)         AS new_last_24h,
            ROUND(AVG(COUNT(r.id) / e.capacity * 100))               AS avg_fill_pct,
            SUM(COUNT(r.id) / e.capacity >= 0.8)                     AS alert_count
         FROM events e
         LEFT JOIN registrations r ON r.event_id = e.id
         GROUP BY e.id"
    )->fetchAll();

    // Calcul manuel du résumé
    $totalEvents     = count($summary);
    $totalRegistered = array_sum(array_column($summary, 'total_registered'));
    $newLast24h      = array_sum(array_column($summary, 'new_last_24h'));
    $avgFillPct      = $totalEvents ? round(array_sum(array_column($summary, 'avg_fill_pct')) / $totalEvents) : 0;
    $alertCount      = array_sum(array_column($summary, 'alert_count'));

    // REQUÊTE 2 : stats par événement
    $stmt = $pdo->query(
        "SELECT e.id, e.title, e.capacity,
                COUNT(r.id)                             AS registered,
                ROUND(COUNT(r.id)/e.capacity*100)       AS fill_pct,
                (e.capacity - COUNT(r.id)) <= 0         AS is_full
         FROM events e
         LEFT JOIN registrations r ON r.event_id = e.id
         GROUP BY e.id
         ORDER BY fill_pct DESC"
    );
    $perEvent = $stmt->fetchAll();

    // REQUÊTE 3 : top 3
    $top3 = array_slice($perEvent, 0, 3);

    // REQUÊTE 4 : inscriptions par jour (7 derniers jours)
    $stmt = $pdo->query(
        "SELECT DATE(registered_at) AS day, COUNT(*) AS count
         FROM registrations
         WHERE registered_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
         GROUP BY DATE(registered_at)
         ORDER BY day ASC"
    );
    $byDay = $stmt->fetchAll();

    echo json_encode([
        'success'      => true,
        'generated_at' => date('Y-m-d H:i:s'),
        'summary' => [
            'total_events'     => $totalEvents,
            'total_registered' => $totalRegistered,
            'new_last_24h'     => $newLast24h,
            'avg_fill_pct'     => $avgFillPct,
            'alert_count'      => $alertCount,
        ],
        'top3'                  => $top3,
        'per_event'             => $perEvent,
        'registrations_by_day'  => $byDay,
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}