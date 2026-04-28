<?php
/**
 * ============================================================
 * FACTURE – Génération PDF avec FPDF
 * ============================================================
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../libs/fpdf/fpdf.php';

requireLogin();
$bookingId = (int)($_GET['id'] ?? 0);
if (!$bookingId) redirect('pages/my-rentals.php');

$b = dbFetchOne(
    "SELECT b.*, u.name AS user_name, u.email AS user_email, u.phone AS user_phone,
            s.model AS scooter_model, s.code AS scooter_code, s.location,
            s.price_hour, s.price_day, p.transaction_id, p.paid_at
     FROM bookings b JOIN users u ON b.user_id=u.id
     JOIN scooters s ON b.scooter_id=s.id
     LEFT JOIN payments p ON p.booking_id=b.id
     WHERE b.id=:id", [':id' => $bookingId]
);
if (!$b || (!isAdmin() && $b['user_id'] !== currentUserId())) {
    exit('Accès refusé.');
}

$invoiceNo = generateInvoiceNumber($bookingId);
$tva       = round($b['total_price'] * 0.20, 2);
$ht        = round($b['total_price'] - $tva, 2);
$unit      = $b['duration_type'] === 'hour' ? $b['price_hour'] : $b['price_day'];
$unitHT    = round($unit / 1.20, 2);
$durLabel  = $b['duration_value'] . ' ' . ($b['duration_type'] === 'hour' ? 'heure(s)' : 'jour(s)');
$today     = date('d/m/Y');

// ─── CLASSE PDF PERSONNALISÉE ─────────────────────────────────
class InvoicePDF extends FPDF {
    public $docNo = '';
    public $docDate = '';

    function Header() {
        // Fond en-tête bleu
        $this->SetFillColor(26, 115, 232);
        $this->Rect(0, 0, 210, 38, 'F');

        // Logo text
        $this->SetXY(12, 8);
        $this->SetFont('Arial', 'B', 18);
        $this->SetTextColor(255,255,255);
        $this->Cell(80, 8, 'ScooterRent Pro', 0, 1);
        $this->SetX(12);
        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(200, 220, 255);
        $this->Cell(80, 5, 'Service de Location - Berrechid, Maroc', 0, 1);

        // Numéro facture (droite)
        $this->SetXY(130, 8);
        $this->SetFont('Arial', 'B', 22);
        $this->SetTextColor(255, 255, 255);
        $this->Cell(70, 12, 'FACTURE', 0, 1, 'R');
        $this->SetXY(130, 20);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(70, 5, $this->docNo, 0, 1, 'R');
        $this->SetXY(130, 26);
        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(200,220,255);
        $this->Cell(70, 5, 'Date : ' . $this->docDate, 0, 1, 'R');

        $this->SetTextColor(30, 41, 59);
        $this->Ln(10);
    }

    function Footer() {
        $this->SetY(-18);
        $this->SetFillColor(15, 23, 42);
        $this->Rect(0, $this->GetY(), 210, 20, 'F');
        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(100, 116, 139);
        $this->SetX(12);
        $this->Cell(130, 5,
            'ScooterRent Pro | ' . COMPANY_ADDRESS . ', ' . COMPANY_CITY . ' | ' . COMPANY_PHONE . ' | ' . COMPANY_EMAIL,
            0, 1);
        $this->SetX(12);
        $this->Cell(130, 5, 'RC: ' . COMPANY_RC . ' | ICE: ' . COMPANY_ICE . ' | Conservez ce document 10 ans.', 0, 1);
        $this->SetTextColor(148, 163, 184);
        $this->SetX(0);
        $this->Cell(190, 5, 'Page ' . $this->PageNo(), 0, 0, 'R');
    }

    function SectionTitle($text) {
        $this->SetFillColor(243, 244, 246);
        $this->SetFont('Arial', 'B', 9);
        $this->SetTextColor(26, 115, 232);
        $this->SetX(12);
        $this->Cell(186, 7, '   ' . strtoupper($text), 'LB', 1, 'L', true);
        $this->SetTextColor(30, 41, 59);
        $this->Ln(3);
    }

    function TwoCol($label, $value, $bold = false) {
        $this->SetX(14);
        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(100, 116, 139);
        $this->Cell(55, 6, $label, 0, 0);
        $this->SetFont('Arial', $bold ? 'B' : '', 9);
        $this->SetTextColor(30, 41, 59);
        $this->Cell(105, 6, $value, 0, 1);
    }
}

// ─── CRÉATION DU PDF ──────────────────────────────────────────
$pdf = new InvoicePDF();
$pdf->docNo   = $invoiceNo;
$pdf->docDate = $today;
$pdf->SetCreator(APP_NAME);
$pdf->SetAuthor(APP_NAME);
$pdf->SetTitle('Facture ' . $invoiceNo);
$pdf->SetMargins(12, 12, 12);
$pdf->SetAutoPageBreak(true, 25);
$pdf->AddPage();

// ─── PARTIES ─────────────────────────────────────────────────
$pdf->SectionTitle('Parties');
$pdf->Ln(1);

// Colonne gauche : Fournisseur
$y = $pdf->GetY();
$pdf->SetXY(14, $y);
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetTextColor(100, 116, 139);
$pdf->Cell(80, 5, 'FOURNISSEUR', 0, 1);
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetTextColor(30, 41, 59);
$pdf->SetX(14);
$pdf->Cell(80, 6, APP_NAME, 0, 1);
$pdf->SetFont('Arial', '', 9);
foreach ([COMPANY_ADDRESS, COMPANY_CITY, COMPANY_PHONE, COMPANY_EMAIL, 'RC: ' . COMPANY_RC, 'ICE: ' . COMPANY_ICE] as $line) {
    $pdf->SetX(14);
    $pdf->Cell(80, 5, $line, 0, 1);
}

// Colonne droite : Client
$pdf->SetXY(110, $y);
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetTextColor(100, 116, 139);
$pdf->Cell(80, 5, 'CLIENT', 0, 1);
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetTextColor(30, 41, 59);
$pdf->SetX(110);
$pdf->Cell(80, 6, $b['user_name'], 0, 1);
$pdf->SetFont('Arial', '', 9);
$pdf->SetX(110); $pdf->Cell(80, 5, $b['user_email'], 0, 1);
if ($b['user_phone']) { $pdf->SetX(110); $pdf->Cell(80, 5, $b['user_phone'], 0, 1); }
$pdf->Ln(6);

// ─── DÉTAILS LOCATION ────────────────────────────────────────
$pdf->SectionTitle('Détails de la Location');
$pdf->Ln(1);
$pdf->TwoCol('Trottinette :', $b['scooter_model'] . ' (' . $b['scooter_code'] . ')');
$pdf->TwoCol('Localisation :', $b['location']);
$pdf->TwoCol('Début :', formatDate($b['start_time']));
$pdf->TwoCol('Fin :', $b['end_time'] ? formatDate($b['end_time']) : 'En cours');
$pdf->TwoCol('Durée :', $durLabel);
$pdf->TwoCol('Mode paiement :', $b['payment_method'] === 'card' ? 'Carte bancaire' : 'Especes');
if ($b['transaction_id']) $pdf->TwoCol('N° Transaction :', $b['transaction_id']);
$pdf->Ln(6);

// ─── TABLEAU DE FACTURATION ───────────────────────────────────
$pdf->SectionTitle('Détail de Facturation');
$pdf->Ln(1);

// En-tête tableau
$pdf->SetX(12);
$pdf->SetFillColor(26, 115, 232);
$pdf->SetTextColor(255,255,255);
$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(80, 8, 'Description', 1, 0, 'C', true);
$pdf->Cell(30, 8, 'Duree', 1, 0, 'C', true);
$pdf->Cell(35, 8, 'P.U. HT', 1, 0, 'C', true);
$pdf->Cell(35, 8, 'HT', 1, 1, 'C', true);

// Ligne produit
$pdf->SetTextColor(30, 41, 59);
$pdf->SetFillColor(248, 250, 252);
$pdf->SetFont('Arial', '', 9);
$pdf->SetX(12);
$ydesc = $pdf->GetY();
$pdf->MultiCell(80, 6, 'Location trottinette ' . $b['scooter_model'] . "\nRef: " . $b['scooter_code'], 1, 'L', true);
$yAfter = $pdf->GetY();
$rowH   = $yAfter - $ydesc;
$pdf->SetXY(92, $ydesc);
$pdf->Cell(30, $rowH, $durLabel, 1, 0, 'C', true);
$pdf->Cell(35, $rowH, number_format($unitHT, 2, '.', ' ') . ' DH/' . ($b['duration_type']==='hour'?'h':'j'), 1, 0, 'C', true);
$pdf->Cell(35, $rowH, number_format($ht, 2, '.', ' ') . ' DH', 1, 1, 'C', true);

// Totaux
$pdf->SetX(12);
$pdf->SetFont('Arial', '', 9); $pdf->SetFillColor(255,255,255);
$pdf->Cell(110, 7, '', 0, 0);
$pdf->Cell(40, 7, 'Sous-total HT', 'T', 0, 'R');
$pdf->SetFont('Arial', 'B', 9); $pdf->Cell(36, 7, number_format($ht, 2,'.', ' ') . ' DH', 'T', 1, 'R');

$pdf->SetX(12); $pdf->SetFont('Arial','',9);
$pdf->Cell(110, 7, '', 0, 0); $pdf->Cell(40, 7, 'TVA 20%', 0, 0, 'R');
$pdf->SetFont('Arial','B',9); $pdf->Cell(36, 7, number_format($tva,2,'.',' ').' DH', 0, 1, 'R');

// Total TTC
$pdf->SetX(12);
$pdf->SetFillColor(26, 115, 232); $pdf->SetTextColor(255,255,255);
$pdf->SetFont('Arial','B',11);
$pdf->Cell(110, 10, '', 0, 0);
$pdf->Cell(40, 10, 'TOTAL TTC', 1, 0, 'R', true);
$pdf->Cell(36, 10, number_format($b['total_price'],2,'.',' ').' DH', 1, 1, 'R', true);
$pdf->SetTextColor(30,41,59);

$pdf->Ln(5);

// ─── NOTE ─────────────────────────────────────────────────────
$pdf->SetX(12);
$pdf->SetFont('Arial','I',8);
$pdf->SetTextColor(100,116,139);
$pdf->MultiCell(186, 5, 'Ce document tient lieu de facture au sens de la legislation marocaine en vigueur. Conformement aux dispositions fiscales, cette facture doit etre conservee pendant 10 ans.', 0, 'C');

// Sortie
$pdf->Output('D', 'Facture-' . $invoiceNo . '.pdf');
