<?php
/**
 * ============================================================
 * REÇU DE PAIEMENT – Document seul
 * ============================================================
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$bookingId = (int)($_GET['id'] ?? 0);
if (!$bookingId) redirect('pages/my-rentals.php');

$b = dbFetchOne(
    "SELECT b.*, u.name AS user_name, u.email AS user_email, u.phone AS user_phone,
            s.model AS scooter_model, s.code AS scooter_code, s.location,
            p.transaction_id, p.paid_at, p.status AS pay_status
     FROM bookings b JOIN users u ON b.user_id=u.id
     JOIN scooters s ON b.scooter_id=s.id
     LEFT JOIN payments p ON p.booking_id=b.id
     WHERE b.id=:id", [':id' => $bookingId]
);
if (!$b || (!isAdmin() && $b['user_id'] !== currentUserId())) redirect('pages/my-rentals.php');

$receiptNo = 'RCP-' . date('Y') . '-' . str_pad($bookingId, 6, '0', STR_PAD_LEFT);
$payDate   = $b['paid_at'] ? formatDate($b['paid_at']) : formatDate($b['start_time']);
$tva       = round($b['total_price'] * 0.20, 2);
$ht        = round($b['total_price'] - $tva, 2);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Reçu <?= e($receiptNo) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:#f0f4f8;color:#1e293b;font-size:13px}
.doc{max-width:600px;margin:30px auto;background:#fff;border-radius:16px;box-shadow:0 8px 40px rgba(0,0,0,.13);overflow:hidden}
.hdr{background:linear-gradient(135deg,#16a34a,#14532d);color:#fff;padding:32px 36px;text-align:center}
.hdr .icon{font-size:3rem;display:block;margin-bottom:8px}
.hdr h1{font-size:1.5rem;font-weight:800}
.hdr .sub{opacity:.8;font-size:.85rem;margin-top:4px}
.hdr .ref{font-size:.9rem;margin-top:12px;background:rgba(255,255,255,.15);display:inline-block;padding:4px 16px;border-radius:99px}
.body{padding:28px 36px}
.amount-box{background:linear-gradient(135deg,#e8f5e9,#f0fdf4);border:2px solid #4caf50;border-radius:14px;padding:24px;text-align:center;margin-bottom:24px}
.amount-box .label{font-size:.75rem;color:#558b2f;text-transform:uppercase;letter-spacing:.1em;font-weight:700}
.amount-box .amount{font-size:3rem;font-weight:900;color:#1b5e20;margin:8px 0;line-height:1}
.amount-box .paid{font-size:.85rem;color:#2e7d32;font-weight:600}
.detail-row{display:flex;justify-content:space-between;align-items:center;padding:11px 0;border-bottom:1px solid #f1f5f9;font-size:.875rem}
.detail-row:last-child{border-bottom:none}
.detail-row .lbl{color:#64748b}
.detail-row .val{font-weight:600;color:#1e293b}
.divider{height:1px;background:#e2e8f0;margin:16px 0}
.stamp{background:#e8f5e9;border:2px solid #4caf50;border-radius:12px;padding:14px 20px;text-align:center;margin-top:20px}
.stamp .icon{font-size:2rem}
.stamp p{font-size:.82rem;color:#2e7d32;font-weight:600;margin-top:4px}
.links{display:flex;gap:10px;padding:14px 36px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:.82rem;flex-wrap:wrap}
.ftr{background:#0f172a;color:#64748b;padding:14px 36px;font-size:.75rem;text-align:center}
.ftr strong{color:#94a3b8}
.no-print{display:flex;gap:10px;justify-content:center;padding:16px;background:#f8fafc;border-top:1px solid #e2e8f0}
.btn-p{padding:11px 26px;background:#16a34a;color:#fff;border:none;border-radius:99px;font-size:.875rem;font-weight:700;cursor:pointer;font-family:inherit}
.btn-b{padding:11px 26px;background:#f1f5f9;color:#475569;border:none;border-radius:99px;font-size:.875rem;font-weight:600;cursor:pointer;font-family:inherit}
@media print{body{background:#fff}.no-print,.links{display:none!important}.doc{box-shadow:none;border-radius:0;margin:0;max-width:100%}}
</style>
</head>
<body>
<div class="doc">

  <!-- En-tête vert -->
  <div class="hdr">
    <span class="icon">✅</span>
    <h1>Paiement Confirmé</h1>
    <div class="sub"><?= APP_NAME ?> – Berrechid, Maroc</div>
    <div class="ref"><?= e($receiptNo) ?></div>
  </div>

  <div class="body">
    <!-- Montant principal -->
    <div class="amount-box">
      <div class="label">Montant Total Payé</div>
      <div class="amount"><?= formatPrice($b['total_price']) ?></div>
      <div class="paid">✅ Paiement reçu et confirmé</div>
    </div>

    <!-- Détails -->
    <div class="detail-row"><span class="lbl">🔖 N° Reçu</span><span class="val"><?= e($receiptNo) ?></span></div>
    <div class="detail-row"><span class="lbl">📋 Réservation</span><span class="val">#<?= $bookingId ?></span></div>
    <div class="detail-row"><span class="lbl">📅 Date paiement</span><span class="val"><?= $payDate ?></span></div>
    <div class="detail-row"><span class="lbl">💳 Mode paiement</span><span class="val"><?= $b['payment_method']==='card'?'💳 Carte bancaire':'💵 Espèces' ?></span></div>
    <?php if ($b['transaction_id']): ?>
    <div class="detail-row"><span class="lbl">🔐 N° Transaction</span><span class="val" style="font-size:.8rem"><?= e($b['transaction_id']) ?></span></div>
    <?php endif; ?>

    <div class="divider"></div>

    <div class="detail-row"><span class="lbl">👤 Client</span><span class="val"><?= e($b['user_name']) ?></span></div>
    <div class="detail-row"><span class="lbl">🛴 Trottinette</span><span class="val"><?= e($b['scooter_model']) ?> (<?= e($b['scooter_code']) ?>)</span></div>
    <div class="detail-row"><span class="lbl">📍 Localisation</span><span class="val"><?= e($b['location']) ?></span></div>
    <div class="detail-row"><span class="lbl">⏱️ Durée</span><span class="val"><?= $b['duration_value'] . ' ' . ($b['duration_type']==='hour'?'heure(s)':'jour(s)') ?></span></div>

    <div class="divider"></div>

    <!-- Décomposition -->
    <div class="detail-row"><span class="lbl">Montant HT</span><span class="val"><?= formatPrice($ht) ?></span></div>
    <div class="detail-row"><span class="lbl">TVA 20%</span><span class="val"><?= formatPrice($tva) ?></span></div>
    <div class="detail-row" style="font-weight:700;font-size:1rem"><span>Total TTC</span><span style="color:#16a34a"><?= formatPrice($b['total_price']) ?></span></div>

    <!-- Tampon -->
    <div class="stamp">
      <div class="icon">🏷️</div>
      <p>Ce reçu fait foi de paiement intégral<br>
        <?= APP_NAME ?> – <?= COMPANY_PHONE ?></p>
    </div>
  </div>

  <!-- Liens -->
  <div class="links">
    <span style="color:#64748b">Documents liés :</span>
    <a href="facture.php?id=<?= $bookingId ?>" target="_blank" style="color:#1a73e8;font-weight:600">🧾 Facture</a>
    <a href="contrat.php?id=<?= $bookingId ?>" target="_blank" style="color:#7c3aed;font-weight:600">📄 Contrat</a>
  </div>

  <div class="ftr">
    <strong><?= APP_NAME ?></strong> – <?= COMPANY_ADDRESS ?>, <?= COMPANY_CITY ?><br>
    <?= COMPANY_PHONE ?> | <?= COMPANY_EMAIL ?> | RC: <?= COMPANY_RC ?>
  </div>

  <div class="no-print">
    <button class="btn-p" onclick="window.print()">🖨️ Imprimer / PDF</button>
    <button class="btn-b" onclick="history.back()">← Retour</button>
  </div>
</div>
</body>
</html>
