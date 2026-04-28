<?php
/**
 * ============================================================
 * FACTURE – Document de facturation seul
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
            s.price_hour, s.price_day,
            p.transaction_id, p.paid_at, p.method AS pay_method
     FROM bookings b JOIN users u ON b.user_id=u.id
     JOIN scooters s ON b.scooter_id=s.id
     LEFT JOIN payments p ON p.booking_id=b.id
     WHERE b.id=:id", [':id' => $bookingId]
);
if (!$b || (!isAdmin() && $b['user_id'] !== currentUserId())) redirect('pages/my-rentals.php');

$invoiceNo = generateInvoiceNumber($bookingId);
$tva       = round($b['total_price'] * 0.20, 2);
$ht        = round($b['total_price'] - $tva, 2);
$unit      = $b['duration_type'] === 'hour' ? $b['price_hour'] : $b['price_day'];
$durLabel  = $b['duration_value'] . ' ' . ($b['duration_type'] === 'hour' ? 'heure(s)' : 'jour(s)');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Facture <?= e($invoiceNo) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:#f0f4f8;color:#1e293b;font-size:13px}
.doc{max-width:800px;margin:24px auto;background:#fff;border-radius:14px;box-shadow:0 8px 40px rgba(0,0,0,.12);overflow:hidden}
.hdr{background:linear-gradient(135deg,#1a73e8,#0d47a1);color:#fff;padding:30px 40px;display:flex;justify-content:space-between;align-items:flex-start}
.hdr .logo-icon{font-size:2.4rem;display:block}
.hdr .name{font-size:1.3rem;font-weight:800}
.hdr .sub{font-size:.78rem;opacity:.75}
.hdr .ref{font-size:1.7rem;font-weight:900;text-align:right}
.hdr .meta{text-align:right;font-size:.82rem;opacity:.85;margin-top:6px}
.hdr .type-badge{display:inline-block;background:rgba(255,255,255,.2);border:1px solid rgba(255,255,255,.35);padding:4px 14px;border-radius:99px;font-size:.72rem;font-weight:700;margin-top:10px}
.body{padding:32px 40px}
.section{padding:20px 0;border-bottom:1px solid #e2e8f0}
.section:last-child{border-bottom:none}
.sec-title{font-size:.68rem;text-transform:uppercase;letter-spacing:.12em;color:#1a73e8;font-weight:800;margin-bottom:14px;display:flex;align-items:center;gap:8px}
.sec-title::after{content:'';flex:1;height:1px;background:#e2e8f0}
.parties{display:grid;grid-template-columns:1fr 1fr;gap:24px}
.party h4{font-size:.72rem;font-weight:700;color:#64748b;margin-bottom:8px;text-transform:uppercase}
.party p{font-size:.88rem;line-height:1.9;color:#334155}
table{width:100%;border-collapse:collapse;font-size:.875rem}
thead th{background:#f8fafc;padding:10px 14px;text-align:left;font-size:.68rem;text-transform:uppercase;letter-spacing:.08em;color:#64748b;border-bottom:2px solid #e2e8f0}
tbody td{padding:14px;border-bottom:1px solid #f1f5f9}
tfoot td{padding:8px 14px}
tfoot .total td{font-weight:800;color:#1a73e8;font-size:1rem;border-top:2px solid #e2e8f0;padding-top:12px}
.info-chips{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
.chip{background:#f8fafc;border-radius:8px;padding:10px 12px;border:1px solid #e2e8f0}
.chip .cl{font-size:.68rem;color:#94a3b8;text-transform:uppercase;letter-spacing:.06em}
.chip .cv{font-weight:700;color:#1e293b;margin-top:3px;font-size:.88rem}
.ftr{background:#0f172a;color:#64748b;padding:16px 40px;display:flex;justify-content:space-between;font-size:.75rem}
.ftr strong{color:#94a3b8}
.no-print{display:flex;gap:12px;justify-content:center;padding:18px;background:#f8fafc;border-top:1px solid #e2e8f0}
.btn-p{padding:11px 26px;background:#1a73e8;color:#fff;border:none;border-radius:99px;font-size:.875rem;font-weight:700;cursor:pointer;font-family:inherit}
.btn-b{padding:11px 26px;background:#f1f5f9;color:#475569;border:none;border-radius:99px;font-size:.875rem;font-weight:600;cursor:pointer;font-family:inherit}
@media print{body{background:#fff}.no-print{display:none!important}.doc{box-shadow:none;border-radius:0;margin:0;max-width:100%}}
</style>
</head>
<body>
<div class="doc">
  <!-- En-tête -->
  <div class="hdr">
    <div>
      <span class="logo-icon">🛴</span>
      <div class="name"><?= APP_NAME ?></div>
      <div class="sub">Service de Location – Berrechid, Maroc</div>
    </div>
    <div>
      <div class="ref"><?= e($invoiceNo) ?></div>
      <div class="meta">📅 <?= date('d/m/Y') ?> &nbsp;|&nbsp; Réservation #<?= $bookingId ?></div>
      <div class="type-badge">🧾 FACTURE</div>
    </div>
  </div>

  <div class="body">
    <!-- Parties -->
    <div class="section">
      <div class="sec-title">Parties</div>
      <div class="parties">
        <div class="party">
          <h4>Fournisseur</h4>
          <p><strong><?= APP_NAME ?></strong><br>
            <?= COMPANY_ADDRESS ?><br>
            <?= COMPANY_CITY ?><br>
            📞 <?= COMPANY_PHONE ?><br>
            ✉️ <?= COMPANY_EMAIL ?><br>
            RC : <?= COMPANY_RC ?> | ICE : <?= COMPANY_ICE ?>
          </p>
        </div>
        <div class="party">
          <h4>Client</h4>
          <p><strong><?= e($b['user_name']) ?></strong><br>
            ✉️ <?= e($b['user_email']) ?>
            <?php if ($b['user_phone']): ?><br>📞 <?= e($b['user_phone']) ?><?php endif; ?></p>
        </div>
      </div>
    </div>

    <!-- Détails location -->
    <div class="section">
      <div class="sec-title">Détails de la location</div>
      <div class="info-chips">
        <div class="chip"><div class="cl">Trottinette</div><div class="cv">🛴 <?= e($b['scooter_model']) ?></div></div>
        <div class="chip"><div class="cl">Code</div><div class="cv"><?= e($b['scooter_code']) ?></div></div>
        <div class="chip"><div class="cl">Localisation</div><div class="cv">📍 <?= e($b['location']) ?></div></div>
        <div class="chip"><div class="cl">Début</div><div class="cv"><?= formatDate($b['start_time']) ?></div></div>
        <div class="chip"><div class="cl">Fin</div><div class="cv"><?= $b['end_time'] ? formatDate($b['end_time']) : 'En cours' ?></div></div>
        <div class="chip"><div class="cl">Durée</div><div class="cv"><?= $durLabel ?></div></div>
      </div>
    </div>

    <!-- Tableau facturation -->
    <div class="section">
      <div class="sec-title">Détail de Facturation</div>
      <table>
        <thead><tr><th>Description</th><th>Durée</th><th style="text-align:right">P.U. HT</th><th style="text-align:right">HT</th></tr></thead>
        <tbody>
          <tr>
            <td><strong>Location trottinette <?= e($b['scooter_model']) ?></strong><br><small style="color:#64748b">Réf. <?= e($b['scooter_code']) ?></small></td>
            <td><?= $durLabel ?></td>
            <td style="text-align:right"><?= formatPrice(round($unit/1.20,2)) ?>/<?= $b['duration_type']==='hour'?'h':'j' ?></td>
            <td style="text-align:right;font-weight:600"><?= formatPrice($ht) ?></td>
          </tr>
        </tbody>
        <tfoot>
          <tr><td colspan="3" style="text-align:right;color:#64748b">Sous-total HT</td><td style="text-align:right"><?= formatPrice($ht) ?></td></tr>
          <tr><td colspan="3" style="text-align:right;color:#64748b">TVA 20%</td><td style="text-align:right"><?= formatPrice($tva) ?></td></tr>
          <tr class="total"><td colspan="3" style="text-align:right">TOTAL TTC</td><td style="text-align:right"><?= formatPrice($b['total_price']) ?></td></tr>
        </tfoot>
      </table>
    </div>
  </div>

  <!-- Footer -->
  <div class="ftr">
    <div><strong><?= APP_NAME ?></strong> – RC: <?= COMPANY_RC ?> – ICE: <?= COMPANY_ICE ?><br><?= COMPANY_ADDRESS ?>, <?= COMPANY_CITY ?></div>
    <div style="text-align:right"><strong><?= e($invoiceNo) ?></strong><br>Conserver 10 ans</div>
  </div>

  <!-- Autres documents -->
  <div style="display:flex;gap:10px;padding:14px 40px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:.82rem;flex-wrap:wrap">
    <span style="color:#64748b">Documents liés :</span>
    <a href="contrat.php?id=<?= $bookingId ?>" target="_blank" style="color:#1a73e8;font-weight:600">📄 Contrat</a>
    <a href="recu.php?id=<?= $bookingId ?>" target="_blank" style="color:#16a34a;font-weight:600">✅ Reçu paiement</a>
  </div>

  <div class="no-print">
    <button class="btn-p" onclick="window.print()">🖨️ Imprimer / PDF</button>
    <button class="btn-b" onclick="history.back()">← Retour</button>
  </div>
</div>
</body>
</html>
