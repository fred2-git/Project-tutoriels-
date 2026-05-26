<?php
require_once 'includes/auth.php';
require_once 'config/database.php';
require_once 'lib/fpdf.php';

// Récupération de toutes les réservations
$reservations = $pdo->query("
    SELECT r.*,
           c.nom AS client_nom, c.prenom AS client_prenom,
           v.nom AS voyage_nom,
           d.ville, d.pays
    FROM reservation r
    JOIN client c ON r.id_client = c.id_client
    JOIN voyage v ON r.id_voyage = v.id_voyage
    JOIN destination d ON v.id_destination = d.id_destination
    ORDER BY r.date_resa DESC
")->fetchAll();

function fpdf_text($text) {
    return iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);
}

class PDF extends FPDF {
    function Header() {
        $this->SetFillColor(30, 58, 138);
        $this->Rect(0, 0, 297, 25, 'F');

        $this->SetFont('Arial', 'B', 18);
        $this->SetTextColor(255, 255, 255);
        $this->SetXY(10, 8);
        $this->Cell(0, 7, fpdf_text(APP_NAME), 0, 1, 'L');

        $this->SetFont('Arial', 'I', 10);
        $this->SetX(10);
        $this->Cell(0, 6, fpdf_text('Liste des reservations'), 0, 1, 'L');

        $this->Ln(8);
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(0, 5, fpdf_text('Document genere le ' . date('d/m/Y a H:i') . ' - Page ' . $this->PageNo() . '/{nb}'), 0, 0, 'C');
    }

    function TableHeader() {
        $this->SetFont('Arial', 'B', 10);
        $this->SetFillColor(37, 99, 235);
        $this->SetTextColor(255, 255, 255);

        $headers = ['N°', 'Date resa', 'Client', 'Voyage', 'Destination', 'Pers.', 'Total', 'Statut'];
        $widths  = [15, 25, 50, 50, 50, 15, 35, 35];

        for ($i = 0; $i < count($headers); $i++) {
            $this->Cell($widths[$i], 9, fpdf_text($headers[$i]), 1, 0, 'C', true);
        }
        $this->Ln();
    }
}

$pdf = new PDF('L', 'mm', 'A4'); // Landscape
$pdf->AliasNbPages();
$pdf->SetMargins(10, 30, 10);
$pdf->SetAutoPageBreak(true, 20);
$pdf->AddPage();

// Stats
$totalCA = 0;
$nbConfirmees = 0;
foreach ($reservations as $r) {
    if ($r['statut'] !== 'Annulée') {
        $totalCA += $r['total'];
        $nbConfirmees++;
    }
}

$pdf->SetFont('Arial', 'B', 11);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 7, fpdf_text('Total reservations : ' . count($reservations) . '   |   Actives : ' . $nbConfirmees . '   |   CA total : ' . number_format($totalCA, 0, ',', ' ') . ' ' . DEVISE), 0, 1, 'L');
$pdf->Ln(3);

$pdf->TableHeader();

$pdf->SetFont('Arial', '', 9);
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFillColor(245, 245, 245);
$fill = false;

$widths = [15, 25, 50, 50, 50, 15, 35, 35];

foreach ($reservations as $r) {
    $row = [
        '#' . $r['id_reservation'],
        date('d/m/Y', strtotime($r['date_resa'])),
        $r['client_prenom'] . ' ' . $r['client_nom'],
        $r['voyage_nom'],
        $r['ville'] . ', ' . $r['pays'],
        $r['nb_personnes'],
        number_format($r['total'], 0, ',', ' ') . ' ' . DEVISE,
        $r['statut']
    ];

    foreach ($row as $i => $cell) {
        $align = ($i === 5 || $i === 6) ? 'R' : 'L';
        $pdf->Cell($widths[$i], 8, fpdf_text((string)$cell), 1, 0, $align, $fill);
    }
    $pdf->Ln();
    $fill = !$fill;
}

$pdf->Output('I', 'liste_reservations_' . date('Y-m-d') . '.pdf');
