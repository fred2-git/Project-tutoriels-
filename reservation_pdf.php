<?php
require_once 'includes/auth.php';
require_once 'config/database.php';
require_once 'lib/fpdf.php';

$id = $_GET['id'] ?? 0;

// Récupération de la réservation (jointure triple)
$stmt = $pdo->prepare("
    SELECT r.*,
           c.nom AS client_nom, c.prenom AS client_prenom, c.email AS client_email,
           c.telephone AS client_telephone, c.passeport AS client_passeport,
           v.nom AS voyage_nom, v.date_depart, v.date_retour, v.prix AS voyage_prix, v.transport,
           d.pays, d.ville, d.description AS destination_desc
    FROM reservation r
    JOIN client c ON r.id_client = c.id_client
    JOIN voyage v ON r.id_voyage = v.id_voyage
    JOIN destination d ON v.id_destination = d.id_destination
    WHERE r.id_reservation = ?
");
$stmt->execute([$id]);
$r = $stmt->fetch();

if (!$r) {
    die("Reservation introuvable");
}

// Fonction pour gérer les accents (FPDF utilise ISO-8859-1 par défaut)
function fpdf_text($text) {
    return iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);
}

// Classe PDF personnalisée héritant de FPDF
class PDF extends FPDF {

    // En-tête de chaque page
    function Header() {
        // Logo + titre en bleu
        $this->SetFillColor(30, 58, 138);
        $this->Rect(0, 0, 210, 35, 'F');

        $this->SetFont('Arial', 'B', 22);
        $this->SetTextColor(255, 255, 255);
        $this->SetXY(15, 10);
        $this->Cell(0, 8, fpdf_text(APP_NAME), 0, 1, 'L');

        $this->SetFont('Arial', 'I', 11);
        $this->SetX(15);
        $this->Cell(0, 6, fpdf_text('Confirmation de reservation'), 0, 1, 'L');

        $this->Ln(15);
    }

    // Pied de page
    function Footer() {
        $this->SetY(-25);
        $this->SetDrawColor(200, 200, 200);
        $this->Line(15, $this->GetY(), 195, $this->GetY());
        $this->Ln(2);

        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(0, 5, fpdf_text(APP_NAME . ' - Votre partenaire voyage de confiance'), 0, 1, 'C');
        $this->Cell(0, 5, fpdf_text('Document genere le ' . date('d/m/Y a H:i')), 0, 1, 'C');
        $this->Cell(0, 5, 'Page ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }

    // Titre de section
    function SectionTitle($title) {
        $this->Ln(3);
        $this->SetFont('Arial', 'B', 12);
        $this->SetFillColor(37, 99, 235);
        $this->SetTextColor(255, 255, 255);
        $this->Cell(0, 9, '  ' . fpdf_text($title), 0, 1, 'L', true);
        $this->Ln(3);
    }

    // Ligne d'information (label + valeur)
    function InfoRow($label, $value) {
        $this->SetFont('Arial', 'B', 10);
        $this->SetTextColor(60, 60, 60);
        $this->Cell(55, 7, fpdf_text($label), 0, 0, 'L');

        $this->SetFont('Arial', '', 10);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(0, 7, fpdf_text($value), 0, 1, 'L');

        // Ligne pointillée
        $this->SetDrawColor(220, 220, 220);
        $y = $this->GetY();
        $this->Line(15, $y, 195, $y);
    }
}

// Création du PDF
$pdf = new PDF('P', 'mm', 'A4');
$pdf->AliasNbPages();
$pdf->SetMargins(15, 40, 15);
$pdf->SetAutoPageBreak(true, 30);
$pdf->AddPage();

// Numéro de réservation et date
$pdf->SetFont('Arial', 'B', 14);
$pdf->SetTextColor(30, 58, 138);
$pdf->Cell(0, 8, fpdf_text('Reservation N° ' . str_pad($r['id_reservation'], 6, '0', STR_PAD_LEFT)), 0, 1, 'R');
$pdf->SetFont('Arial', '', 9);
$pdf->SetTextColor(100, 100, 100);
$pdf->Cell(0, 5, fpdf_text('Emis le ' . date('d/m/Y')), 0, 1, 'R');
$pdf->Ln(5);

// Bandeau de statut
$statutColors = [
    'Confirmée'  => [16, 185, 129],
    'En attente' => [245, 158, 11],
    'Annulée'    => [239, 68, 68],
    'Terminée'   => [100, 116, 139]
];
$color = $statutColors[$r['statut']] ?? [100, 100, 100];
$pdf->SetFillColor($color[0], $color[1], $color[2]);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('Arial', 'B', 13);
$pdf->Cell(0, 11, fpdf_text('STATUT : ' . strtoupper($r['statut'])), 0, 1, 'C', true);
$pdf->Ln(5);

// ===== SECTION CLIENT =====
$pdf->SectionTitle('INFORMATIONS DU CLIENT');
$pdf->InfoRow('Nom complet :', $r['client_prenom'] . ' ' . $r['client_nom']);
$pdf->InfoRow('Email :', $r['client_email']);
$pdf->InfoRow('Telephone :', $r['client_telephone'] ?: 'Non renseigne');
$pdf->InfoRow('N° Passeport :', $r['client_passeport'] ?: 'Non renseigne');

// ===== SECTION VOYAGE =====
$pdf->SectionTitle('DETAILS DU VOYAGE');
$pdf->InfoRow('Nom du voyage :', $r['voyage_nom']);
$pdf->InfoRow('Destination :', $r['ville'] . ', ' . $r['pays']);
$pdf->InfoRow('Date de depart :', date('d/m/Y', strtotime($r['date_depart'])));
$pdf->InfoRow('Date de retour :', date('d/m/Y', strtotime($r['date_retour'])));
$pdf->InfoRow('Transport :', $r['transport']);

// ===== SECTION FINANCIÈRE =====
$pdf->SectionTitle('DETAILS FINANCIERS');
$pdf->InfoRow('Date de reservation :', date('d/m/Y H:i', strtotime($r['date_resa'])));
$pdf->InfoRow('Prix unitaire :', number_format($r['voyage_prix'], 0, ',', ' ') . ' ' . DEVISE);
$pdf->InfoRow('Nombre de personnes :', $r['nb_personnes']);
$pdf->InfoRow('Calcul :', number_format($r['voyage_prix'], 0, ',', ' ') . ' x ' . $r['nb_personnes']);
$pdf->Ln(5);

// ===== TOTAL EN GROS =====
$pdf->SetFillColor(30, 58, 138);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 14, fpdf_text('TOTAL : ' . number_format($r['total'], 0, ',', ' ') . ' ' . DEVISE), 0, 1, 'R', true);

// ===== INFORMATIONS IMPORTANTES =====
$pdf->Ln(8);
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 7, fpdf_text('Informations importantes :'), 0, 1, 'L');
$pdf->SetFont('Arial', '', 9);
$pdf->SetTextColor(60, 60, 60);

$infos = [
    "- Presentez-vous a l'aeroport au moins 3 heures avant le depart.",
    "- Munissez-vous d'un passeport valide au moins 6 mois apres la date de retour.",
    "- Toute annulation doit etre effectuee au moins 72 heures avant le depart.",
    "- Conservez precieusement ce document jusqu'a la fin du voyage."
];
foreach ($infos as $info) {
    $pdf->MultiCell(0, 5, fpdf_text($info), 0, 'L');
    $pdf->Ln(1);
}

// ===== SORTIE DU PDF =====
// 'D' = forcer le téléchargement, 'I' = afficher dans le navigateur
$filename = 'reservation_' . str_pad($r['id_reservation'], 6, '0', STR_PAD_LEFT) . '.pdf';
$pdf->Output('I', $filename);
