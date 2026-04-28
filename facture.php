<?php
/**
 * ScootBladi — Facture (Standalone Printable Invoice Page)
 * URL: /scooter-rental/facture.php?rental_id=X
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$auth_instance->requireLogin();
$userId   = $_SESSION['user_id'];
$rentalId = isset($_GET['rental_id']) ? (int)$_GET['rental_id'] : 0;
if (!$rentalId) { header('Location: /scooter-rental/documents.php'); exit; }

// Build query — handle optional CIN column
$cinCol = '';
$c = $conn->query("SHOW COLUMNS FROM `users` LIKE 'cin'");
if ($c && $c->num_rows > 0) $cinCol = ', u.cin as client_cin';

$stmt = $conn->prepare("
    SELECT r.*,
           s.name as scooter_name, s.model, s.price_per_hour, s.category,
           u.name as client_name, u.email as client_email,
           u.phone as client_phone, u.address as client_address $cinCol,
           p.status as payment_status, p.payment_method,
           p.transaction_id, p.payment_date, p.amount as paid_amount
    FROM rentals r
    JOIN scooters s ON r.scooter_id = s.id
    JOIN users u    ON r.user_id = u.id
    LEFT JOIN payments p ON p.rental_id = r.id
    WHERE r.id = ? AND r.user_id = ?");
$stmt->bind_param('ii', $rentalId, $userId);
$stmt->execute();
$d = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$d) { header('Location: /scooter-rental/documents.php'); exit; }

// Calculations
$rentalNum  = str_pad($d['id'], 5, '0', STR_PAD_LEFT);
$invoiceNum = 'F-' . date('Y') . '-' . $rentalNum;
$durTxt = '—'; $hours = 0;
if ($d['end_date']) {
    $ds = new DateTime($d['start_date']); $de = new DateTime($d['end_date']);
    $dd = $ds->diff($de);
    $hours  = $dd->days * 24 + $dd->h + ($dd->i / 60);
    $durTxt = ($dd->days > 0 ? $dd->days . 'j ' : '') . $dd->h . 'h ' . $dd->i . 'min';
}
$subtotal   = (float)($d['total_price'] ?? 0);
$tva        = 0; // 0% TVA — change to 0.20 for 20%
$tvaAmount  = $subtotal * $tva;
$total      = $subtotal + $tvaAmount;
$autoPrint  = isset($_GET['print']);

$methodLabel = match($d['payment_method'] ?? '') { 'cash' => '💵 Espèces', 'card' => '💳 Carte bancaire', default => '—' };
$payBadge    = match($d['payment_status'] ?? '') { 'Payé' => ['#00D97E','#003d22','Payé'], 'Non payé' => ['#FF4444','#3d0000','Non payé'], default => ['#FFB800','#3d2e00',$d['payment_status'] ?? '—'] };
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Facture <?= $invoiceNum ?> — ScootBladi</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Space+Grotesk:wght@700;800&display=swap" rel="stylesheet">
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{background:#0d0d0f;font-family:'Inter',sans-serif;min-height:100vh;padding-bottom:60px;color:#1a1a1a}

    /* ── Action Bar ── */
    .action-bar{position:fixed;top:0;left:0;right:0;z-index:100;background:rgba(13,13,15,.96);backdrop-filter:blur(16px);border-bottom:1px solid rgba(255,255,255,.06);display:flex;align-items:center;justify-content:space-between;padding:0 28px;height:64px}
    .ab-left{display:flex;align-items:center;gap:16px}
    .ab-back{color:#aaa;text-decoration:none;font-size:.875rem;display:flex;align-items:center;gap:6px;transition:color .2s}
    .ab-back:hover{color:#00D97E}
    .ab-title{color:#fff;font-weight:700;font-size:.95rem}
    .ab-num{color:#00D97E;font-family:'Space Grotesk',sans-serif;font-size:.95rem}
    .ab-right{display:flex;gap:8px}
    .ab-btn{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);color:#fff;padding:8px 16px;border-radius:8px;font-size:.82rem;cursor:pointer;display:flex;align-items:center;gap:6px;transition:all .2s;text-decoration:none}
    .ab-btn:hover{background:rgba(255,255,255,.1)}
    .ab-btn.green{background:rgba(0,217,126,.12);border-color:rgba(0,217,126,.3);color:#00D97E}
    .ab-btn.green:hover{background:rgba(0,217,126,.2)}

    /* ── Document Wrapper ── */
    .doc-wrapper{padding:88px 20px 40px;display:flex;justify-content:center}
    .document{background:#fff;width:100%;max-width:794px;border-radius:8px;box-shadow:0 40px 100px rgba(0,0,0,.6);overflow:hidden}

    /* ── Document Header Band ── */
    .doc-head{background:#00D97E;padding:28px 36px;display:flex;justify-content:space-between;align-items:center}
    .doc-logo{font-family:'Space Grotesk',sans-serif;font-size:2rem;font-weight:800;color:#000}
    .doc-logo-sub{font-size:.78rem;color:rgba(0,0,0,.6);margin-top:2px}
    .doc-type-box{text-align:right}
    .doc-type{font-family:'Space Grotesk',sans-serif;font-size:1.6rem;font-weight:800;color:#000}
    .doc-num{font-size:.9rem;color:rgba(0,0,0,.65);margin-top:2px}

    /* ── Document Body ── */
    .doc-body{padding:32px 36px}

    /* Info Grid */
    .info-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:28px}
    .info-block{background:#f9f9fb;border-radius:8px;padding:16px 18px;border:1px solid #eee}
    .info-label{font-size:.7rem;font-weight:700;color:#888;text-transform:uppercase;letter-spacing:.08em;margin-bottom:10px}
    .info-name{font-weight:700;font-size:1rem;color:#1a1a1a;margin-bottom:4px}
    .info-detail{font-size:.83rem;color:#555;margin-top:3px}

    /* Table */
    .doc-table{width:100%;border-collapse:collapse;margin-bottom:24px}
    .doc-table thead tr{background:#1a1a1a;color:#fff}
    .doc-table thead th{padding:10px 14px;text-align:left;font-size:.78rem;font-weight:600;letter-spacing:.04em}
    .doc-table thead th:last-child{text-align:right}
    .doc-table tbody tr{border-bottom:1px solid #f0f0f0}
    .doc-table tbody td{padding:14px 14px;font-size:.9rem;color:#2a2a2a}
    .doc-table tbody td:last-child{text-align:right;font-weight:700;color:#00D97E}

    /* Totals */
    .totals{display:flex;justify-content:flex-end;margin-bottom:28px}
    .totals-box{min-width:260px}
    .total-row{display:flex;justify-content:space-between;padding:8px 0;font-size:.88rem;border-bottom:1px solid #eee;color:#555}
    .total-row span:last-child{color:#1a1a1a;font-weight:500}
    .total-final{display:flex;justify-content:space-between;padding:14px 18px;background:#00D97E;border-radius:8px;margin-top:8px}
    .total-final span{font-weight:800;font-size:1.05rem;color:#000}

    /* Status / Payment */
    .pay-info{display:flex;gap:16px;margin-bottom:28px;flex-wrap:wrap}
    .pay-badge{display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:100px;font-size:.8rem;font-weight:600;border:1px solid}

    /* Signature */
    .sig-row{display:grid;grid-template-columns:1fr 1fr;gap:32px;margin-top:8px}
    .sig-block{border-top:2px solid #ddd;padding-top:12px}
    .sig-label{font-size:.8rem;color:#888;margin-bottom:40px}

    /* Footer Band */
    .doc-foot{background:#1a1a1a;padding:18px 36px;display:flex;justify-content:space-between;align-items:center}
    .doc-foot span{font-size:.75rem;color:#666}
    .doc-foot-brand{font-family:'Space Grotesk',sans-serif;font-size:.9rem;font-weight:700;color:#00D97E}

    /* Print */
    @media print{
      body{background:#fff;padding:0}
      .action-bar,.no-print{display:none!important}
      .doc-wrapper{padding:0}
      .document{box-shadow:none;border-radius:0;max-width:100%}
      @page{size:A4;margin:0}
    }
  </style>
</head>
<body>

<!-- Action Bar -->
<div class="action-bar no-print">
  <div class="ab-left">
    <a href="/scooter-rental/documents.php" class="ab-back">← Retour</a>
    <span class="ab-title">Facture</span>
    <span class="ab-num"><?= $invoiceNum ?></span>
  </div>
  <div class="ab-right">
    <button onclick="window.print()" class="ab-btn">🖨️ Imprimer</button>
    <button onclick="downloadPDF()" class="ab-btn green">📥 Télécharger PDF</button>
  </div>
</div>

<!-- Document -->
<div class="doc-wrapper">
<div class="document">

  <!-- Header -->
  <div class="doc-head">
    <div>
      <div class="doc-logo">ScootBladi</div>
      <div class="doc-logo-sub">Location de trottinettes électriques · Berrechid, Maroc</div>
    </div>
    <div class="doc-type-box">
      <div class="doc-type">FACTURE</div>
      <div class="doc-num"><?= $invoiceNum ?> · <?= date('d/m/Y') ?></div>
    </div>
  </div>

  <!-- Body -->
  <div class="doc-body">

    <!-- Info Grid -->
    <div class="info-grid">
      <!-- Client -->
      <div class="info-block">
        <div class="info-label">Client</div>
        <div class="info-name"><?= htmlspecialchars($d['client_name']) ?></div>
        <div class="info-detail">📧 <?= htmlspecialchars($d['client_email']) ?></div>
        <?php if ($d['client_phone']): ?><div class="info-detail">📞 <?= htmlspecialchars($d['client_phone']) ?></div><?php endif; ?>
        <?php if (!empty($d['client_cin'])): ?><div class="info-detail">🪪 CIN: <?= htmlspecialchars($d['client_cin']) ?></div><?php endif; ?>
        <?php if ($d['client_address']): ?><div class="info-detail">📍 <?= htmlspecialchars($d['client_address']) ?></div><?php endif; ?>
      </div>
      <!-- Location Details -->
      <div class="info-block">
        <div class="info-label">Détails de la location</div>
        <div class="info-detail" style="margin-bottom:6px;">📅 <strong>Début :</strong> <?= formatDate($d['start_date']) ?></div>
        <div class="info-detail" style="margin-bottom:6px;">📅 <strong>Fin :</strong> <?= $d['end_date'] ? formatDate($d['end_date']) : '<em>En cours</em>' ?></div>
        <?php if ($d['end_date']): ?><div class="info-detail">⏱️ <strong>Durée :</strong> <?= $durTxt ?></div><?php endif; ?>
        <div class="info-detail" style="margin-top:8px;">📍 <strong>Lieu :</strong> Berrechid, Maroc</div>
      </div>
    </div>

    <!-- Items Table -->
    <table class="doc-table">
      <thead>
        <tr>
          <th>Description</th>
          <th>Durée</th>
          <th>Tarif/heure</th>
          <th>Total</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>
            <div style="font-weight:700;"><?= htmlspecialchars($d['scooter_name']) ?></div>
            <div style="font-size:.78rem;color:#888;">Modèle : <?= htmlspecialchars($d['model'] ?? '') ?> · <?= $d['category'] === 'kids' ? '👶 Enfant' : '👤 Adulte' ?></div>
          </td>
          <td><?= $durTxt ?></td>
          <td><?= number_format($d['price_per_hour'], 2, ',', ' ') ?> DH/h</td>
          <td><?= number_format($subtotal, 2, ',', ' ') ?> DH</td>
        </tr>
      </tbody>
    </table>

    <!-- Totals -->
    <div class="totals">
      <div class="totals-box">
        <div class="total-row"><span>Sous-total HT</span><span><?= number_format($subtotal, 2, ',', ' ') ?> DH</span></div>
        <div class="total-row"><span>TVA (<?= $tva * 100 ?>%)</span><span><?= number_format($tvaAmount, 2, ',', ' ') ?> DH</span></div>
        <div class="total-final">
          <span>TOTAL TTC</span>
          <span><?= number_format($total, 2, ',', ' ') ?> DH</span>
        </div>
      </div>
    </div>

    <!-- Payment Status -->
    <div class="pay-info">
      <span class="pay-badge" style="background:<?= $payBadge[1] ?>11;color:<?= $payBadge[0] ?>;border-color:<?= $payBadge[0] ?>44;">
        Statut paiement : <?= $payBadge[2] ?>
      </span>
      <?php if ($d['payment_method']): ?>
      <span class="pay-badge" style="background:#1a1a1a11;color:#555;border-color:#ddd;">
        <?= $methodLabel ?>
      </span>
      <?php endif; ?>
      <?php if ($d['transaction_id']): ?>
      <span class="pay-badge" style="background:#f0f0f0;color:#888;border-color:#ddd;font-family:monospace;font-size:.75rem;">
        TXN: <?= htmlspecialchars($d['transaction_id']) ?>
      </span>
      <?php endif; ?>
    </div>

    <!-- Signature -->
    <div class="sig-row">
      <div class="sig-block">
        <div class="sig-label">Signature du client</div>
      </div>
      <div class="sig-block">
        <div class="sig-label">Cachet et signature ScootBladi</div>
      </div>
    </div>
  </div>

  <!-- Footer -->
  <div class="doc-foot">
    <span class="doc-foot-brand">ScootBladi</span>
    <span>Berrechid, Maroc · contact@scootbladi.ma</span>
    <span>Réf. <?= $invoiceNum ?></span>
  </div>
</div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
<?php if ($autoPrint): ?>
window.addEventListener('load', () => setTimeout(() => window.print(), 600));
<?php endif; ?>

function downloadPDF() {
  // Use browser's native print-to-PDF
  window.print();
}
</script>
</body>
</html>
