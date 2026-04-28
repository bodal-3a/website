<?php
/**
 * ============================================================
 * CONTRAT DE LOCATION – Génération PDF avec FPDF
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
            s.max_speed, s.range_km, s.battery_level, s.price_hour, s.price_day
     FROM bookings b JOIN users u ON b.user_id=u.id
     JOIN scooters s ON b.scooter_id=s.id
     WHERE b.id=:id", [':id' => $bookingId]
);
if (!$b || (!isAdmin() && $b['user_id'] !== currentUserId())) exit('Accès refusé.');

$contractNo = 'CTR-'.date('Y').'-'.str_pad($bookingId,6,'0',STR_PAD_LEFT);
$today      = date('d/m/Y');
$durLabel   = $b['duration_value'].' '.($b['duration_type']==='hour'?'heure(s)':'jour(s)');
$tarif      = $b['duration_type']==='hour'
    ? number_format($b['price_hour'],2,'.',' ').' DH/h'
    : number_format($b['price_day'],2,'.',' ').' DH/j';

class ContractPDF extends FPDF {
    public $ctNo='';
    function Header() {
        $this->SetFillColor(124,58,237);
        $this->Rect(0,0,210,38,'F');
        $this->SetXY(12,8);
        $this->SetFont('Arial','B',18);
        $this->SetTextColor(255,255,255);
        $this->Cell(80,8,'ScooterRent Pro',0,1);
        $this->SetX(12);
        $this->SetFont('Arial','',9);
        $this->SetTextColor(221,214,254);
        $this->Cell(80,5,'Service de Location - Berrechid, Maroc',0,1);
        $this->SetXY(110,8);
        $this->SetFont('Arial','B',14);
        $this->SetTextColor(255,255,255);
        $this->Cell(90,8,'CONTRAT DE LOCATION',0,1,'R');
        $this->SetXY(110,17);
        $this->SetFont('Arial','B',10);
        $this->Cell(90,5,$this->ctNo,0,1,'R');
        $this->SetXY(110,23);
        $this->SetFont('Arial','',9);
        $this->SetTextColor(221,214,254);
        $this->Cell(90,5,'Etabli le : '.date('d/m/Y'),0,1,'R');
        $this->SetTextColor(30,41,59);
        $this->Ln(10);
    }
    function Footer() {
        $this->SetY(-20);
        $this->SetFillColor(15,23,42);
        $this->Rect(0,$this->GetY(),210,22,'F');
        $this->SetFont('Arial','',7);
        $this->SetTextColor(100,116,139);
        $this->SetX(12);
        $this->Cell(186,5,COMPANY_ADDRESS.', '.COMPANY_CITY.' | '.COMPANY_PHONE.' | '.COMPANY_EMAIL,0,1,'C');
        $this->SetX(12);
        $this->Cell(186,5,'RC: '.COMPANY_RC.' | ICE: '.COMPANY_ICE.' | Page '.$this->PageNo(),0,1,'C');
        $this->SetX(12);
        $this->SetFont('Arial','I',6.5);
        $this->SetTextColor(71,85,105);
        $this->Cell(186,5,'Tout litige relatif au present contrat sera soumis a la juridiction competente de Berrechid, Maroc.',0,1,'C');
    }
    function PurpleBar($title) {
        $this->SetX(12);
        $this->SetFillColor(124,58,237);
        $this->SetTextColor(255,255,255);
        $this->SetFont('Arial','B',9);
        $this->Cell(186,7,'   '.strtoupper($title),'LB',1,'L',true);
        $this->SetTextColor(30,41,59);
        $this->Ln(2);
    }
    function InfoRow($lbl,$val,$bold=false) {
        $this->SetX(16);
        $this->SetFont('Arial','',9);
        $this->SetTextColor(100,116,139);
        $this->Cell(55,6,$lbl,0,0);
        $this->SetFont('Arial',$bold?'B':'',9);
        $this->SetTextColor(30,41,59);
        $this->Cell(120,6,$val,0,1);
    }
}

$pdf = new ContractPDF();
$pdf->ctNo = $contractNo;
$pdf->SetTitle('Contrat '.$contractNo);
$pdf->SetCreator(APP_NAME);
$pdf->SetMargins(12,12,12);
$pdf->SetAutoPageBreak(true,28);
$pdf->AddPage();

// ── ENTRE ───────────────────────────────────────────────────
$pdf->PurpleBar('Entre les parties');
$y=$pdf->GetY();
$pdf->SetXY(14,$y);
$pdf->SetFont('Arial','B',9); $pdf->SetTextColor(100,116,139);
$pdf->Cell(90,5,'LE LOUEUR (Bailleur)',0,1);
$pdf->SetFont('Arial','B',10); $pdf->SetTextColor(30,41,59);
$pdf->SetX(14); $pdf->Cell(90,6,APP_NAME,0,1);
$pdf->SetFont('Arial','',9);
foreach ([COMPANY_ADDRESS,COMPANY_CITY,COMPANY_PHONE,COMPANY_EMAIL,'RC: '.COMPANY_RC,'ICE: '.COMPANY_ICE] as $l){
    $pdf->SetX(14); $pdf->Cell(90,5,$l,0,1);
}
$pdf->SetXY(110,$y);
$pdf->SetFont('Arial','B',9); $pdf->SetTextColor(100,116,139);
$pdf->Cell(90,5,'LE LOCATAIRE (Preneur)',0,1);
$pdf->SetFont('Arial','B',10); $pdf->SetTextColor(30,41,59);
$pdf->SetX(110); $pdf->Cell(90,6,$b['user_name'],0,1);
$pdf->SetFont('Arial','',9);
$pdf->SetX(110); $pdf->Cell(90,5,$b['user_email'],0,1);
if($b['user_phone']){$pdf->SetX(110);$pdf->Cell(90,5,$b['user_phone'],0,1);}
$pdf->Ln(6);

// ── OBJET ───────────────────────────────────────────────────
$pdf->PurpleBar('Objet du contrat');
$pdf->SetX(14);
$pdf->SetFont('Arial','',9);
$pdf->SetTextColor(51,65,85);
$pdf->MultiCell(182,6,'Le present contrat a pour objet la location d\'une trottinette electrique par le Loueur au Locataire, dans les conditions et pour la duree precisees ci-dessous, conformement a la reglementation en vigueur au Royaume du Maroc.',0,'J');
$pdf->Ln(4);

// ── VEHICULE ────────────────────────────────────────────────
$pdf->PurpleBar('Vehicule loue & Periode');
$pdf->InfoRow('Modele :', $b['scooter_model'], true);
$pdf->InfoRow('Code vehicule :', $b['scooter_code']);
$pdf->InfoRow('Lieu de depart :', $b['location']);
$pdf->InfoRow('Debut de location :', formatDate($b['start_time']), true);
$pdf->InfoRow('Fin de location :', $b['end_time'] ? formatDate($b['end_time']) : 'En cours');
$pdf->InfoRow('Duree totale :', $durLabel, true);
$pdf->InfoRow('Vitesse maximale :', $b['max_speed'].' km/h');
$pdf->InfoRow('Autonomie :', $b['range_km'].' km');
$pdf->InfoRow('Batterie au depart :', $b['battery_level'].'%');
$pdf->Ln(4);

// ── FINANCIER ───────────────────────────────────────────────
$pdf->PurpleBar('Conditions Financieres');
$pdf->InfoRow('Tarif applique :', $tarif);
$pdf->InfoRow('Mode de paiement :', $b['payment_method']==='card'?'Carte bancaire':'Especes');
$pdf->SetX(16);
$pdf->SetFont('Arial','',9); $pdf->SetTextColor(100,116,139);
$pdf->Cell(55,7,'Montant Total TTC :',0,0);
$pdf->SetFont('Arial','B',11);
$pdf->SetFillColor(240,253,244);
$pdf->SetTextColor(22,163,74);
$pdf->Cell(60,7,number_format($b['total_price'],2,'.',' ').' DH','LRB',1,'L',true);
$pdf->SetTextColor(30,41,59);
$pdf->Ln(4);

// ── CLAUSES ─────────────────────────────────────────────────
$pdf->PurpleBar('Clauses & Obligations');
$clauses = [
    'Le Locataire s\'engage a utiliser la trottinette conformement au Code de la Route marocain et aux lois en vigueur.',
    'Le Locataire est seul responsable de tout dommage cause au vehicule ou a des tiers pendant la periode de location.',
    'Le vehicule doit etre restitue a la date et heure convenues, en bon etat, a la station de depart ou toute station agreee.',
    'Toute prolongation doit etre signalee avant echeance et fera l\'objet d\'une facturation complementaire.',
    'L\'utilisation est strictement personnelle : la sous-location ou le pret a un tiers est formellement interdit.',
    'En cas de panne ou accident, contacter immediatement le service client : '.COMPANY_PHONE.'.',
    'Le Loueur se reserve le droit de resilier ce contrat en cas de non-respect, sans remboursement.',
    'Tout litige sera soumis a la juridiction competente de Berrechid, Maroc.',
];
foreach ($clauses as $i => $cl) {
    $pdf->SetX(14);
    $pdf->SetFont('Arial','B',9); $pdf->SetTextColor(124,58,237);
    $pdf->Cell(6,6,($i+1).'.',0,0);
    $pdf->SetFont('Arial','',9); $pdf->SetTextColor(51,65,85);
    $pdf->MultiCell(172,6,$cl,0,'J');
}
$pdf->Ln(4);

// ── SIGNATURE ───────────────────────────────────────────────
$pdf->PurpleBar('Signatures');
$pdf->Ln(2);
$yS=$pdf->GetY();
$pdf->SetX(14);
$pdf->SetFont('Arial','B',9); $pdf->SetTextColor(30,41,59);
$pdf->Cell(85,5,'Le Loueur',0,1);
$pdf->SetX(14); $pdf->SetFont('Arial','',8); $pdf->SetTextColor(100,116,139);
$pdf->Cell(85,5,'Berrechid, le '.$today.' – Cachet & Signature',0,1);
$pdf->Ln(16);
$pdf->SetX(14); $pdf->SetFont('Arial','',8);
$pdf->SetDrawColor(203,213,225);
$pdf->Line(14,$pdf->GetY(),95,$pdf->GetY());
$pdf->Cell(85,4,APP_NAME,0,1);

$pdf->SetXY(110,$yS);
$pdf->SetFont('Arial','B',9); $pdf->SetTextColor(30,41,59);
$pdf->Cell(85,5,'Le Locataire – Lu et approuve',0,1);
$pdf->SetX(110); $pdf->SetFont('Arial','',8); $pdf->SetTextColor(100,116,139);
$pdf->Cell(85,5,'Berrechid, le '.$today.' – Signature',0,1);
$pdf->SetY($pdf->GetY()+16);
$pdf->SetX(110);
$pdf->Line(110,$pdf->GetY(),185,$pdf->GetY());
$pdf->Cell(85,4,$b['user_name'],0,1);

$pdf->Output('D','Contrat-'.$contractNo.'.pdf');
