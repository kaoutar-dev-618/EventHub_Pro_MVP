<?php
/**
 * ╔══════════════════════════════════════════════════════════════╗
 * ║  EventHub Pro — pdf/ticket.php                              ║
 * ║  Génération du ticket PDF d'inscription                     ║
 * ║  ENSA Marrakech — Examen PHP Avancé                         ║
 * ╚══════════════════════════════════════════════════════════════╝
 *
 * STATUT : 🔴 À créer — Partie 3.1
 *
 * USAGE — Deux modes :
 *
 *   Mode téléchargement (depuis le navigateur) :
 *     GET /pdf/ticket.php?registration_id=42&token=abc123
 *
 *   Mode génération pour email (appelé depuis events/register.php) :
 *     $path = generateTicketPDF($pdo, $registrationId, $token);
 *     → retourne le chemin du fichier temporaire
 *
 * CONTENU ATTENDU DU TICKET :
 *   ✅  Logo EventHub Pro (assets/img/logo.png)
 *   ✅  Nom et email du participant
 *   ✅  Titre, date, lieu de l'événement
 *   ✅  Numéro d'inscription unique
 *   ✅  QR Code encodant : eventId|registrationId|token
 *   ✅  Couleur dynamique selon la catégorie de l'événement
 *   ✅  Lien de désinscription
 *   ✅  [DÉFI CRÉATIF] Élément visuel distinctif de votre choix
 *
 * BIBLIOTHÈQUE :
 *   Justifiez votre choix (TCPDF ou Dompdf) en commentaire ci-dessous.
 *
 *   Mon choix : ________________________
 *   Justification : ____________________
 */

require_once __DIR__ . '/../config/db.php';

// ── Chargement de la bibliothèque PDF ─────────────────────────────────────
// TODO : Décommentez la ligne correspondant à votre choix

// Option A — TCPDF
require_once __DIR__ . '/../lib/tcpdf/tcpdf.php';

// Option B — Dompdf
// require_once __DIR__ . '/../vendor/autoload.php';
// use Dompdf\Dompdf;
// use Dompdf\Options;

// ── Chargement bibliothèque QR Code ───────────────────────────────────────
require_once __DIR__ . '/../lib/phpqrcode/qrlib.php';
// (génère un QR Code PNG temporaire à inclure dans le PDF)

// ═════════════════════════════════════════════════════════════════════════
// FONCTION PRINCIPALE — À implémenter
// ═════════════════════════════════════════════════════════════════════════

/**
 * Génère le ticket PDF pour une inscription donnée.
 *
 * @param  PDO    $pdo
 * @param  int    $registrationId
 * @param  string $token           Token de désinscription
 * @param  string $output          'D' = download, 'F' = save to file, 'S' = string
 * @param  string $filePath        Chemin de sauvegarde si output = 'F'
 * @return string|void             Chemin du fichier si output='F', sinon envoi direct
 */
function generateTicketPDF(
    PDO    $pdo,
    int    $registrationId,
    string $token,
    string $output   = 'D',
    string $filePath = ''
) {
    // ── Récupérer les données de l'inscription (fourni) ───────────────
    $stmt = $pdo->prepare(
        'SELECT r.id,
                r.name,
                r.email,
                r.registered_at,
                e.title,
                e.event_date,
                e.location,
                e.category,
                e.capacity,
                COUNT(reg2.id) AS registered_count
         FROM   registrations r
         JOIN   events e         ON e.id = r.event_id
         LEFT JOIN registrations reg2 ON reg2.event_id = e.id
         WHERE  r.id    = :rid
           AND  r.token = :token
         GROUP BY r.id'
    );
    $stmt->execute([':rid' => $registrationId, ':token' => $token]);
    $data = $stmt->fetch();

    if (!$data) {
        http_response_code(404);
        die('Inscription introuvable ou token invalide.');
    }

    // ── Couleurs par catégorie ─────────────────────────────────────────
    $categoryColors = [
        'tech'     => ['primary' => '#2563EB', 'light' => '#DBEAFE'],
        'design'   => ['primary' => '#7C3AED', 'light' => '#EDE9FE'],
        'business' => ['primary' => '#EA580C', 'light' => '#FEF3C7'],
        'science'  => ['primary' => '#16A34A', 'light' => '#DCFCE7'],
    ];
    $colors = $categoryColors[$data['category']] ?? ['primary' => '#0F1F3D', 'light' => '#F8FAFC'];

    // ── Données du QR Code ─────────────────────────────────────────────
    $qrData = $data['id'] . '|' . $registrationId . '|' . $token;
    // TODO : Générer le PNG du QR code avec phpqrcode
      $qrTempFile = sys_get_temp_dir() . '/qr_' . $registrationId . '.png';
      QRcode::png($qrData, $qrTempFile, QR_ECLEVEL_M, 4);
    // ════════════════════════════════════════════════════════════════════
    // TODO 3.1 — Construire le PDF
    // ════════════════════════════════════════════════════════════════════
    //
    // Structure attendue du ticket (A5 paysage conseillé) :
    //
    // ┌─────────────────────────────────────────────┐
    // │  [BANDEAU couleur catégorie]                 │
    // │  Logo EventHub Pro          TICKET N° 00042  │
    // ├────────────────────────┬────────────────────┤
    // │  Titre de l'événement  │                    │
    // │  📅 Date               │   [QR CODE]        │
    // │  📍 Lieu               │                    │
    // ├────────────────────────┴────────────────────┤
    // │  Participant : Yassine El Fassi              │
    // │  Email       : yassine@example.ma            │
    // │  Inscrit le  : 15/09/2025 à 10:32            │
    // ├──────────────────────────────────────────────┤
    // │  [DÉFI CRÉATIF] Élément visuel de votre choix│
    // ├──────────────────────────────────────────────┤
    // │  Désinscription : https://.../?token=abc123  │
    // └──────────────────────────────────────────────┘

    // TCPDF — exemple de démarrage :
    // $pdf = new TCPDF('L', 'mm', 'A5', true, 'UTF-8');
    // $pdf->SetCreator('EventHub Pro');
    // $pdf->SetAuthor('ENSA Marrakech');
    // $pdf->SetTitle('Ticket — ' . $data['title']);
    // $pdf->SetMargins(10, 10, 10);
    // $pdf->AddPage();
    // ... votre code de mise en page ...

    // Dompdf — exemple de démarrage :
    // $options = new Options();
    // $options->set('isRemoteEnabled', true);
    // $dompdf = new Dompdf($options);
    // $html = renderTicketHTML($data, $colors, $qrTempFile);
    // $dompdf->loadHtml($html);
    // $dompdf->setPaper('A5', 'landscape');
    // $dompdf->render();
    // ... output ...

    $colors = $categoryColors[$data['category']] ?? ['primary' => '#2563EB', 'light' => '#DBEAFE'];
list($r, $g, $b) = sscanf($colors['primary'], '#%02x%02x%02x');

$pdf = new TCPDF('L', 'mm', 'A5', true, 'UTF-8');
$pdf->SetCreator('EventHub Pro');
$pdf->SetTitle('Ticket — ' . $data['title']);
$pdf->SetMargins(10, 10, 10);
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->AddPage();

// Bandeau couleur catégorie
$pdf->SetFillColor($r, $g, $b);
$pdf->Rect(0, 0, 210, 12, 'F');

// Titre bandeau
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 11);
$pdf->SetXY(10, 2);
$pdf->Cell(130, 8, 'TICKET — ' . strtoupper($data['category']), 0, 0, 'L');
$pdf->Cell(60, 8, 'N° ' . str_pad($data['id'], 5, '0', STR_PAD_LEFT), 0, 0, 'R');

// Titre événement
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetXY(10, 18);
$pdf->Cell(130, 10, $data['title'], 0, 1, 'L');

// Infos événement
$pdf->SetFont('helvetica', '', 10);
$pdf->SetXY(10, 30);
$pdf->Cell(130, 6, 'Date : ' . date('d/m/Y à H:i', strtotime($data['event_date'])), 0, 1);
$pdf->SetXY(10, 37);
$pdf->Cell(130, 6, 'Lieu : ' . $data['location'], 0, 1);

// QR Code
$pdf->Image($qrTempFile, 155, 15, 40, 40);

// Ligne séparatrice
$pdf->SetDrawColor($r, $g, $b);
$pdf->Line(10, 50, 200, 50);

// Infos participant
$pdf->SetFont('helvetica', 'B', 10);
$pdf->SetXY(10, 54);
$pdf->Cell(40, 6, 'Participant :', 0, 0);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(140, 6, $data['name'], 0, 1);

$pdf->SetXY(10, 61);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(40, 6, 'Email :', 0, 0);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(140, 6, $data['email'], 0, 1);

$pdf->SetXY(10, 68);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(40, 6, 'Inscrit le :', 0, 0);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(140, 6, date('d/m/Y à H:i', strtotime($data['registered_at'])), 0, 1);

// Lien désinscription
$pdf->SetFont('helvetica', 'I', 8);
$pdf->SetTextColor(100, 100, 100);
$pdf->SetXY(10, 82);
$pdf->Cell(190, 5, 'Desinscription : http://localhost/eventhub_mvp/unsubscribe.php?token=' . $token, 0, 0, 'C');

@unlink($qrTempFile);

if ($output === 'F' && $filePath) {
    $pdf->Output($filePath, 'F');
    return $filePath;
} else {
    $pdf->Output('ticket_' . $registrationId . '.pdf', 'D');
}
}

// ── Point d'entrée GET (téléchargement direct) ────────────────────────────
if (php_sapi_name() !== 'cli' && isset($_GET['registration_id'], $_GET['token'])) {
    $pdo = getDB();
    generateTicketPDF(
        $pdo,
        (int)$_GET['registration_id'],
        htmlspecialchars($_GET['token']),
        'D'
    );
}
