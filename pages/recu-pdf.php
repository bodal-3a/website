<?php
/**
 * ============================================================
 * REÇU DE PAIEMENT – Génération PDF avec FPDF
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
            p.transaction_id, p.paid_at
     FROM bookings b JOIN users u ON b.user_id=u.id
     JOIN scooters s ON b.scooter_id=s.id
     LEFT JOIN payments p ON p.booking_id=b.id
     WHERE b.id=:id", [':id' => $bookingId]
);
if (!$b || (!isAdmin() && $b['user_id'] !== currentUserId())) exit('Accès refusé.');

$receiptNo = 'RCP-' . date('Y') . '-' . str_pad($bookingId, 6, '0', STR_PAD_LEFT);
$payDate   = $b['paid_at'] ? formatDate($b['paid_at']) : formatDate($b['start_time']);
$tva       = round($b['total_price'] * 0.20, 2);
$ht        = round($b['total_price'] - $tva, 2);
$durLabel  = $b['duration_value'] . ' ' . ($b['duration_type'] === 'hour' ? 'heure(s)' : 'jour(s)');
$today     = date('d/m/Y');

class ReceiptPDF extends FPDF {
    public $recNo = '';
    function Header() {
        // En-tête vert
        $this->SetFillColor(22, 163, 74);
        $this->Rect(0, 0, 210, 38, 'F');
        $this->SetXY(12, 8);
        $this->SetFont('Arial','B',18);
        $this->SetTextColor(255,255,255);
        $this->Cell(80,8,'ScooterRent Pro',0,1);
        $this->SetX(12);
        $this->SetFont('Arial','',9);
        $this->SetTextColor(187,247,208);
        $this->Cell(80,5,'Service de Location - Berrechid, Maroc',0,1);
        $this->SetXY(130,8);
        $this->SetFont('Arial','B',16);
        $this->SetTextColor(255,255,255);
        $this->Cell(70,10,'RECU DE PAIEMENT',0,1,'R');
        $this->SetXY(130,19);
        $this->SetFont('Arial','B',10);
        $this->Cell(70,5,$this->recNo,0,1,'R');
        $this->SetXY(130,25);
        $this->SetFont('Arial','',9);
        $this->SetTextColor(187,247,208);
        $this->Cell(70,5,'Date : '.date('d/m/Y'),0,1,'R');
        $this->SetTextColor(30,41,59);
        $this->Ln(10);
    }
    function Footer() {
        $this->SetY(-18);
        $this->SetFillColor(15,23,42);
        $this->Rect(0,$this->GetY(),210,20,'F');
        $this->SetFont('Arial','',7);
        $this->SetTextColor(100,116,139);
        $this->SetX(12);
        $this->Cell(186,5,COMPANY_ADDRESS.', '.COMPANY_CITY.' | '.COMPANY_PHONE.' | '.COMPANY_EMAIL,0,1,'C');
        $this->SetX(12);
        $this->Cell(186,5,'RC: '.COMPANY_RC.' | ICE: '.COMPANY_ICE,0,1,'C');
    }
    function Row($lbl, $val, $bold=false, $green=false) {
        $this->SetX(20);
        $this->SetFont('Arial','',9);
        $this->SetTextColor(100,116,139);
        $this->Cell(70,7,$lbl,0,0);
        $this->SetFont('Arial',$bold?'B':'',9);
        $this->SetTextColor($green?22:30, $green?163:41, $green?74:59);
        $this->Cell(100,7,$val,'B',1);
        $this->SetTextColor(30,41,59);
    }
}

$pdf = new ReceiptPDF();
$pdf->recNo = $receiptNo;
$pdf->SetTitle('Recu Paiement '.$receiptNo);
$pdf->SetCreator(APP_NAME);
$pdf->SetMargins(12,12,12);
$pdf->SetAutoPageBreak(true,25);
$pdf->AddPage();

// ── Montant central ──────────────────────────────────────────
$pdf->SetFillColor(232,245,233);
$pdf->SetDrawColor(76,175,80);
$pdf->Rect(30, $pdf->GetY(), 150, 32, 'DF');
$pdf->SetXY(30, $pdf->GetY()+3);
$pdf->SetFont('Arial','',9);
$pdf->SetTextColor(88,163,90);
$pdf->Cell(150,6,'MONTANT TOTAL PAYE',0,1,'C');
$pdf->SetX(30);
$pdf->SetFont('Arial','B',26);
$pdf->SetTextColor(27,94,32);
$pdf->Cell(150,14,number_format($b['total_price'],2,'.',' ').' DH',0,1,'C');
$pdf->SetX(30);
$pdf->SetFont('Arial','B',10);
$pdf->SetTextColor(46,125,50);
$pdf->Cell(150,6,'Paiement recu et confirme',0,1,'C');
$pdf->SetTextColor(30,41,59);
$pdf->Ln(8);

// ── Informations paiement ────────────────────────────────────
$pdf->SetX(12);
$pdf->SetFillColor(22,163,74);
$pdf->SetTextColor(255,255,255);
$pdf->SetFont('Arial','B',9);
$pdf->Cell(186,7,'   INFORMATIONS DE PAIEMENT','LB',1,'L',true);
$pdf->SetTextColor(30,41,59);
$pdf->Ln(3);

$pdf->Row('N° Recu :', $receiptNo, true);
$pdf->Row('N° Reservation :', '#'.$bookingId);
$pdf->Row('Date du paiement :', $payDate, true);
$pdf->Row('Mode de paiement :', $b['payment_method']==='card' ? 'Carte bancaire' : 'Especes en main', true);
if ($b['transaction_id']) $pdf->Row('N° Transaction :', $b['transaction_id']);
$pdf->Ln(6);

// ── Informations client ──────────────────────────────────────
$pdf->SetX(12);
$pdf->SetFillColor(22,163,74);
$pdf->SetTextColor(255,255,255);
$pdf->SetFont('Arial','B',9);
$pdf->Cell(186,7,'   BENEFICIAIRE','LB',1,'L',true);
$pdf->SetTextColor(30,41,59);
$pdf->Ln(3);
$pdf->Row('Client :', $b['user_name'], true);
$pdf->Row('Email :', $b['user_email']);
if ($b['user_phone']) $pdf->Row('Telephone :', $b['user_phone']);
$pdf->Ln(6);

// ── Détails location ────────────────────────────────────────
$pdf->SetX(12);
$pdf->SetFillColor(22,163,74);
$pdf->SetTextColor(255,255,255);
$pdf->SetFont('Arial','B',9);
$pdf->Cell(186,7,'   OBJET DU PAIEMENT','LB',1,'L',true);
$pdf->SetTextColor(30,41,59);
$pdf->Ln(3);
$pdf->Row('Trottinette :', $b['scooter_model'].' ('.$b['scooter_code'].')');
$pdf->Row('Localisation :', $b['location']);
$pdf->Row('Duree :', $durLabel);
$pdf->Ln(6);

// ── Décomposition ─────────────────────────────────────────────
$pdf->SetX(12);
$pdf->SetFillColor(22,163,74);
$pdf->SetTextColor(255,255,255);
$pdf->SetFont('Arial','B',9);
$pdf->Cell(186,7,'   DETAIL FINANCIER','LB',1,'L',true);
$pdf->SetTextColor(30,41,59);
$pdf->Ln(3);
$pdf->Row('Montant HT :', number_format($ht,2,'.',' ').' DH');
$pdf->Row('TVA 20% :', number_format($tva,2,'.',' ').' DH');
$pdf->Row('TOTAL TTC :', number_format($b['total_price'],2,'.',' ').' DH', true, true);
$pdf->Ln(8);

// ── Tampon ───────────────────────────────────────────────────
$pdf->SetFillColor(220,252,231);
$pdf->SetDrawColor(34,197,94);
$pdf->Rect(30,$pdf->GetY(),150,20,'DF');
$pdf->SetXY(30,$pdf->GetY()+4);
$pdf->SetFont('Arial','B',11);
$pdf->SetTextColor(21,128,61);
$pdf->Cell(150,5,'CE RECU FAIT FOI DE PAIEMENT INTEGRAL',0,1,'C');
$pdf->SetX(30);
$pdf->SetFont('Arial','',9);
$pdf->SetTextColor(22,163,74);
$pdf->Cell(150,5,APP_NAME.' - '.COMPANY_PHONE,0,1,'C');

$pdf->Output('D','Recu-'.$receiptNo.'.pdf');
