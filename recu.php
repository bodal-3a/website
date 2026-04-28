<?php
/**
 * ScootBladi — Reçu de Paiement (Standalone Printable Receipt)
 * URL: /scooter-rental/recu.php?rental_id=X
 * Requires payment status = 'Payé'
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$auth_instance->requireLogin();
$userId   = $_SESSION['user_id'];
$rentalId = isset($_GET['rental_id']) ? (int)$_GET['rental_id'] : 0;
if (!$rentalId) { header('Location: /scooter-rental/documents.php'); exit; }

$stmt = $conn->prepare("
    SELECT r.*,
           s.name as scooter_name, s.model, s.category,
           u.name as client_name, u.email as client_email, u.phone as client_phone,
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

// If not paid, redirect back
if (($d['payment_status'] ?? '') !== 'Payé') {
    header('Location: /scooter-rental/documents.php?error=not_paid');
    exit;
}

$rentalNum  = str_pad($d['id'], 5, '0', STR_PAD_LEFT);
$receiptNum = 'RP-' . date('Y') . '-' . $rentalNum;
$durTxt = '—';
if ($d['end_date']) {
    $ds = new DateTime($d['start_date']); $de = new DateTime($d['end_date']);
    $dd = $ds->diff($de);
    $durTxt = ($dd->days > 0 ? $dd->days . 'j ' : '') . $dd->h . 'h ' . $dd->i . 'min';
}
$methodLabel = match($d['payment_method'] ?? '') { 'cash' => '💵 Espèces', 'card' => '💳 Carte bancaire', default => '—' };
$autoPrint   = isset($_GET['print']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Reçu <?= $receiptNum ?> — ScootBladi</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Space+Grotesk:wght@700;800&display=swap" rel="stylesheet">
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{background:#0d0d0f;font-family:'Inter',sans-serif;min-height:100vh;padding-bottom:60px}

    .action-bar{position:fixed;top:0;left:0;right:0;z-index:100;background:rgba(13,13,15,.96);backdrop-filter:blur(16px);border-bottom:1px solid rgba(255,255,255,.06);display:flex;align-items:center;justify-content:space-between;padding:0 28px;height:64px}
    .ab-back{color:#aaa;text-decoration:none;font-size:.875rem;display:flex;align-items:center;gap:6px;transition:color .2s}
    .ab-back:hover{color:#3b82f6}
    .ab-title{color:#fff;font-weight:700;font-size:.95rem}
    .ab-num{color:#3b82f6;font-family:'Space Grotesk',sans-serif;font-size:.95rem}
    .ab-right{display:flex;gap:8px}
    .ab-btn{background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);color:#fff;padding:8px 16px;border-radius:8px;font-size:.82rem;cursor:pointer;display:flex;align-items:center;gap:6px;transition:all .2s;text-decoration:none}
    .ab-btn:hover{background:rgba(255,255,255,.1)}
    .ab-btn.blue{background:rgba(59,130,246,.12);border-color:rgba(59,130,246,.3);color:#3b82f6}
    .ab-btn.blue:hover{background:rgba(59,130,246,.2)}

    .doc-wrapper{padding:88px 20px 40px;display:flex;justify-content:center}
    .document{background:#fff;width:100%;max-width:680px;border-radius:8px;box-shadow:0 40px 100px rgba(0,0,0,.6);overflow:hidden;color:#1a1a1a}

    .doc-head{background:#00D97E;padding:24px 32px;display:flex;justify-content:space-between;align-items:center}
    .doc-logo{font-family:'Space Grotesk',sans-serif;font-size:1.8rem;font-weight:800;color:#000}
    .doc-logo-sub{font-size:.75rem;color:rgba(0,0,0,.6);margin-top:2px}
    .doc-type-badge{background:rgba(0,0,0,.15);border-radius:8px;padding:8px 16px;text-align:center}
    .doc-type{font-family:'Space Grotesk',sans-serif;font-size:1rem;font-weight:800;color:#000;letter-spacing:.05em}
    .doc-type-sub{font-size:.72rem;color:rgba(0,0,0,.6);margin-top:2px}

    .doc-body{padding:28px 32px}
    .receipt-id-row{display:flex;justify-content:space-between;margin-bottom:24px;padding-bottom:16px;border-bottom:2px solid #f0f0f0}
    .rid-item{}
    .rid-label{font-size:.72rem;font-weight:700;color:#999;text-transform:uppercase;letter-spacing:.07em;margin-bottom:4px}
    .rid-value{font-size:1rem;font-weight:700;color:#1a1a1a}
    .rid-value.blue{color:#3b82f6}

    .client-section{margin-bottom:20px}
    .sec-label{font-size:.72rem;font-weight:700;color:#999;text-transform:uppercase;letter-spacing:.07em;margin-bottom:10px}
    .client-name{font-size:1.05rem;font-weight:700;margin-bottom:4px}
    .client-detail{font-size:.85rem;color:#666;margin-top:3px}

    .details-box{background:#f7f7fb;border:1px solid #e8e8f0;border-radius:10px;padding:20px 22px;margin-bottom:22px}
    .detail-row{display:flex;justify-content:space-between;align-items:center;padding:9px 0;border-bottom:1px solid #eee;font-size:.88rem}
    .detail-row:last-child{border-bottom:none}
    .detail-label{color:#666}
    .detail-value{font-weight:600;color:#1a1a1a}

    .amount-box{background:#00D97E;border-radius:10px;padding:18px 22px;display:flex;justify-content:space-between;align-items:center;margin-bottom:22px}
    .amount-label{font-size:.9rem;font-weight:700;color:#000}
    .amount-value{font-family:'Space Grotesk',sans-serif;font-size:1.6rem;font-weight:800;color:#000}

    .txn-box{background:#f9f9fb;border:1px solid #eee;border-radius:8px;padding:12px 16px;display:flex;justify-content:space-between;align-items:center;margin-bottom:24px}
    .txn-label{font-size:.78rem;color:#999}
    .txn-value{font-family:monospace;font-size:.85rem;color:#555;font-weight:600}

    .sig-row{display:grid;grid-template-columns:1fr 1fr;gap:32px;margin-top:4px}
    .sig-block{border-top:2px solid #ddd;padding-top:12px}
    .sig-label{font-size:.78rem;color:#888;margin-bottom:50px}

    .doc-foot{background:#1a1a1a;padding:14px 32px;display:flex;justify-content:space-between;align-items:center}
    .doc-foot span{font-size:.72rem;color:#666}
    .doc-foot-brand{font-family:'Space Grotesk',sans-serif;font-size:.85rem;font-weight:700;color:#00D97E}

    .verified-stamp{display:inline-flex;align-items:center;gap:6px;background:#00D97E11;border:1.5px solid #00D97E44;color:#00D97E;border-radius:100px;padding:5px 14px;font-size:.8rem;font-weight:700;margin-bottom:20px}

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

<div class="action-bar no-print">
  <div style="display:flex;align-items:center;gap:16px;">
    <a href="/scooter-rental/documents.php" class="ab-back">← Retour</a>
    <span class="ab-title">Reçu de paiement</span>
    <span class="ab-num"><?= $receiptNum ?></span>
  </div>
  <div class="ab-right">
    <button onclick="window.print()" class="ab-btn">🖨️ Imprimer</button>
    <button onclick="window.print()" class="ab-btn blue">📥 Télécharger PDF</button>
  </div>
</div>

<div class="doc-wrapper">
<div class="document">

  <!-- Header -->
  <div class="doc-head">
    <div>
      <div class="doc-logo">ScootBladi</div>
      <div class="doc-logo-sub">Location de trottinettes électriques</div>
    </div>
    <div class="doc-type-badge">
      <div class="doc-type">REÇU</div>
      <div class="doc-type-sub">DE PAIEMENT</div>
    </div>
  </div>

  <!-- Body -->
  <div class="doc-body">

    <!-- Verified stamp -->
    <div style="margin-bottom:16px;">
      <span class="verified-stamp">✅ Paiement confirmé</span>
    </div>

    <!-- Receipt ID row -->
    <div class="receipt-id-row">
      <div class="rid-item">
        <div class="rid-label">Numéro du reçu</div>
        <div class="rid-value blue"><?= $receiptNum ?></div>
      </div>
      <div class="rid-item">
        <div class="rid-label">Date du paiement</div>
        <div class="rid-value"><?= $d['payment_date'] ? formatDate($d['payment_date']) : date('d/m/Y') ?></div>
      </div>
      <div class="rid-item">
        <div class="rid-label">Référence location</div>
        <div class="rid-value">#<?= $rentalNum ?></div>
      </div>
    </div>

    <!-- Client -->
    <div class="client-section">
      <div class="sec-label">Client</div>
      <div class="client-name"><?= htmlspecialchars($d['client_name']) ?></div>
      <div class="client-detail">📧 <?= htmlspecialchars($d['client_email']) ?></div>
      <?php if ($d['client_phone']): ?><div class="client-detail">📞 <?= htmlspecialchars($d['client_phone']) ?></div><?php endif; ?>
    </div>

    <!-- Details box -->
    <div class="details-box">
      <div class="detail-row">
        <span class="detail-label">Service</span>
        <span class="detail-value">Location — <?= htmlspecialchars($d['scooter_name']) ?> (<?= htmlspecialchars($d['model'] ?? '') ?>)</span>
      </div>
      <div class="detail-row">
        <span class="detail-label">Date début</span>
        <span class="detail-value"><?= formatDate($d['start_date']) ?></span>
      </div>
      <div class="detail-row">
        <span class="detail-label">Date fin</span>
        <span class="detail-value"><?= $d['end_date'] ? formatDate($d['end_date']) : 'En cours' ?></span>
      </div>
      <div class="detail-row">
        <span class="detail-label">Durée</span>
        <span class="detail-value"><?= $durTxt ?></span>
      </div>
      <div class="detail-row">
        <span class="detail-label">Mode de paiement</span>
        <span class="detail-value"><?= $methodLabel ?></span>
      </div>
    </div>

    <!-- Amount -->
    <div class="amount-box">
      <span class="amount-label">💰 Montant total payé</span>
      <span class="amount-value"><?= number_format((float)($d['paid_amount'] ?? $d['total_price'] ?? 0), 2, ',', ' ') ?> DH</span>
    </div>

    <!-- Transaction ID -->
    <?php if ($d['transaction_id']): ?>
    <div class="txn-box">
      <span class="txn-label">ID Transaction</span>
      <span class="txn-value"><?= htmlspecialchars($d['transaction_id']) ?></span>
    </div>
    <?php endif; ?>

    <!-- Signature -->
    <div class="sig-row">
      <div class="sig-block">
        <div class="sig-label">Signature du système</div>
      </div>
      <div class="sig-block">
        <div class="sig-label">Cachet de l'entreprise</div>
      </div>
    </div>
  </div>

  <!-- Footer -->
  <div class="doc-foot">
    <span class="doc-foot-brand">ScootBladi</span>
    <span>Ce reçu constitue une preuve de paiement officielle.</span>
    <span>Réf. <?= $receiptNum ?></span>
  </div>
</div>
</div>

<script>
<?php if ($autoPrint): ?>
window.addEventListener('load', () => setTimeout(() => window.print(), 600));
<?php endif; ?>
</script>
</body>
</html>
