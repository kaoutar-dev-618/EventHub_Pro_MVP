<?php
/**
 * ╔══════════════════════════════════════════════════════════════╗
 * ║  EventHub Pro — pdf/report.php                              ║
 * ║  Rapport de gestion multi-pages pour l'organisateur         ║
 * ║  ENSA Marrakech — Examen PHP Avancé                         ║
 * ╚══════════════════════════════════════════════════════════════╝
 *
 * STATUT : 🔴 À créer — Partie 3.2
 *
 * USAGE :
 *   GET  /pdf/report.php?event_id=3&token=xxx   → téléchargement
 *   $path = generateReportPDF($pdo, $eventId)   → chemin fichier (pour email)
 *
 * CONTENU ATTENDU (3 pages minimum) :
 *
 * ── PAGE 1 : Résumé exécutif ──────────────────────────────────────────
 *   Nom de l'événement, date, lieu, organisateur
 *   Capacité totale / Inscrits / Places disponibles
 *   Taux de remplissage (%)
 *   Date de génération du rapport
 *
 * ── PAGE 2 : Liste des inscrits ───────────────────────────────────────
 *   Tableau : N° | Nom | Email | Date inscription
 *   Trié par nom alphabétique
 *   Paginé si > 25 inscrits par page
 *
 * ── PAGE 3 : Statistiques visuelles ──────────────────────────────────
 *   🎯 DÉFI TECHNIQUE : Graphique en barres des inscriptions par jour
 *      → Généré en PHP pur avec les primitives TCPDF ou Dompdf
 *      → Sans JavaScript, sans image externe
 *      → Axes X (jours) et Y (nombre d'inscrits) annotés
 *      → Minimum 7 derniers jours
 *
 *   Avec TCPDF : utilisez Rect(), Line(), Cell(), SetFillColor()
 *   Avec Dompdf : construire le graphique en HTML/CSS inline
 *
 * EXIGENCES COMMUNES :
 *   ✅  Numérotation des pages (Page X / Y)
 *   ✅  En-tête répété sur chaque page (titre + logo)
 *   ✅  Pied de page avec date de génération
 */

require_once __DIR__ . '/../config/db.php';

// TODO : Chargez la même bibliothèque que dans ticket.php (cohérence)


// ═════════════════════════════════════════════════════════════════════════
// FONCTION PRINCIPALE — À implémenter
// ═════════════════════════════════════════════════════════════════════════

/**
 * Génère le rapport PDF complet pour un événement.
 *
 * @param  PDO    $pdo
 * @param  int    $eventId
 * @param  string $output    'D' = download  |  'F' = save file  |  'S' = string
 * @param  string $filePath  Chemin si output = 'F'
 * @return string|void
 */
function generateReportPDF(PDO $pdo, int $eventId, string $output = 'D', string $filePath = '')
{
    // ── Récupérer l'événement (fourni) ────────────────────────────────
    $stmt = $pdo->prepare(
        'SELECT e.*,
                COUNT(r.id)                            AS registered_count,
                (e.capacity - COUNT(r.id))             AS available_places,
                ROUND(COUNT(r.id)/e.capacity * 100)    AS fill_pct
         FROM   events e
         LEFT JOIN registrations r ON r.event_id = e.id
         WHERE  e.id = :id
         GROUP  BY e.id'
    );
    $stmt->execute([':id' => $eventId]);
    $event = $stmt->fetch();

    if (!$event) {
        die('Événement introuvable.');
    }

    // ── Récupérer la liste des inscrits (fourni) ──────────────────────
    $stmt = $pdo->prepare(
        'SELECT id, name, email, registered_at
         FROM   registrations
         WHERE  event_id = :id
         ORDER  BY name ASC'
    );
    $stmt->execute([':id' => $eventId]);
    $registrations = $stmt->fetchAll();

    // ── Récupérer les stats par jour — 7 derniers jours (fourni) ─────
    $stmt = $pdo->prepare(
        'SELECT DATE(registered_at) AS day,
                COUNT(*)            AS count
         FROM   registrations
         WHERE  event_id    = :id
           AND  registered_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
         GROUP  BY DATE(registered_at)
         ORDER  BY day ASC'
    );
    $stmt->execute([':id' => $eventId]);
    $statsByDay = $stmt->fetchAll();

    // ════════════════════════════════════════════════════════════════════
    // TODO 3.2 — PAGE 1 : Résumé exécutif
    // ════════════════════════════════════════════════════════════════════
    // Créez la première page avec les informations de l'événement
    // Utilisez les variables $event['title'], $event['fill_pct'], etc.


    // ════════════════════════════════════════════════════════════════════
    // TODO 3.2 — PAGE 2 : Liste des inscrits
    // ════════════════════════════════════════════════════════════════════
    // Tableau trié avec pagination automatique si > 25 inscrits
    // Utilisez le tableau $registrations


    // ════════════════════════════════════════════════════════════════════
    // TODO 3.2 — PAGE 3 : Graphique en barres (DÉFI TECHNIQUE)
    // ════════════════════════════════════════════════════════════════════
    //
    // Données disponibles dans $statsByDay :
    //   [['day' => '2025-09-15', 'count' => 5], ...]
    //
    // Si $statsByDay est vide, affichez un message "Aucune inscription récente"
    //
    // Pour TCPDF, exemple de logique graphique :
    //
    //   $maxCount   = max(array_column($statsByDay, 'count'));
    //   $barWidth   = 20;   // mm
    //   $chartH     = 80;   // hauteur totale du graphique mm
    //   $originX    = 30;   // marge gauche
    //   $originY    = 200;  // position Y du bas du graphique
    //
    //   foreach ($statsByDay as $i => $row) {
    //       $barH = ($row['count'] / $maxCount) * $chartH;
    //       $x    = $originX + $i * ($barWidth + 5);
    //       $y    = $originY - $barH;
    //
    //       $pdf->SetFillColor(37, 99, 235);      // bleu
    //       $pdf->Rect($x, $y, $barWidth, $barH, 'F');
    //
    //       // Label valeur au-dessus de la barre
    //       $pdf->SetXY($x, $y - 6);
    //       $pdf->Cell($barWidth, 5, $row['count'], 0, 0, 'C');
    //
    //       // Label jour en dessous
    //       $pdf->SetXY($x, $originY + 2);
    //       $pdf->Cell($barWidth, 5, date('d/m', strtotime($row['day'])), 0, 0, 'C');
    //   }
    //
    // N'oubliez pas les axes (lignes horizontale et verticale)

    die('[TODO] generateReportPDF() non implémenté — Partie 3.2');
}


// ── Point d'entrée GET ────────────────────────────────────────────────────
if (php_sapi_name() !== 'cli' && isset($_GET['event_id'])) {
    // TODO : Vérifier que l'utilisateur est bien l'organisateur de cet événement
    $pdo = getDB();
    generateReportPDF($pdo, (int)$_GET['event_id'], 'D');
}
