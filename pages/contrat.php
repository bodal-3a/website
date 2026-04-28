<?php
/**
 * ============================================================
 * CONTRAT DE LOCATION – Document seul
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
            s.max_speed, s.range_km, s.battery_level, s.price_hour, s.price_day
     FROM bookings b JOIN users u ON b.user_id=u.id
     JOIN scooters s ON b.scooter_id=s.id
     WHERE b.id=:id", [':id' => $bookingId]
);
if (!$b || (!isAdmin() && $b['user_id'] !== currentUserId())) redirect('pages/my-rentals.php');

$contractNo = 'CTR-' . date('Y') . '-' . str_pad($bookingId, 6, '0', STR_PAD_LEFT);
$today      = date('d/m/Y');
$durLabel   = $b['duration_value'] . ' ' . ($b['duration_type']==='hour' ? 'heure(s)' : 'jour(s)');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Contrat <?= e($contractNo) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:#f0f4f8;color:#1e293b;font-size:13px}
.doc{max-width:800px;margin:24px auto;background:#fff;border-radius:14px;box-shadow:0 8px 40px rgba(0,0,0,.13);overflow:hidden}
.hdr{background:linear-gradient(135deg,#7c3aed,#4c1d95);color:#fff;padding:30px 40px;display:flex;justify-content:space-between;align-items:flex-start}
.hdr .logo-icon{font-size:2.4rem;display:block}
.hdr .name{font-size:1.3rem;font-weight:800}
.hdr .sub{font-size:.78rem;opacity:.75}
.hdr .ref{font-size:1.6rem;font-weight:900;text-align:right}
.hdr .meta{text-align:right;font-size:.82rem;opacity:.85;margin-top:6px}
.hdr .type-badge{display:inline-block;background:rgba(255,255,255,.2);border:1px solid rgba(255,255,255,.35);padding:4px 14px;border-radius:99px;font-size:.72rem;font-weight:700;margin-top:10px}
.body{padding:30px 40px}
.section{padding:18px 0;border-bottom:1px solid #e2e8f0}
.section:last-child{border-bottom:none}
.sec-title{font-size:.68rem;text-transform:uppercase;letter-spacing:.12em;color:#7c3aed;font-weight:800;margin-bottom:14px;display:flex;align-items:center;gap:8px}
.sec-title::after{content:'';flex:1;height:1px;background:#e2e8f0}
.parties{display:grid;grid-template-columns:1fr 1fr;gap:24px}
.party h4{font-size:.72rem;font-weight:700;color:#64748b;margin-bottom:8px;text-transform:uppercase}
.party p{font-size:.875rem;line-height:1.9;color:#334155}
.chips{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}
.chip{background:#f8fafc;border-radius:8px;padding:10px 12px;border:1px solid #e2e8f0}
.chip .cl{font-size:.65rem;color:#94a3b8;text-transform:uppercase;letter-spacing:.06em}
.chip .cv{font-weight:700;color:#1e293b;margin-top:3px;font-size:.875rem}
.clauses{background:#faf5ff;border-radius:10px;padding:16px 20px;border:1px solid #e9d5ff}
.clauses ol{padding-left:18px}
.clauses li{margin-bottom:8px;font-size:.85rem;line-height:1.6;color:#374151}
.sig-row{display:grid;grid-template-columns:1fr 1fr;gap:40px;margin-top:16px}
.sig-block{border-top:2px solid #cbd5e1;padding-top:10px}
.sig-block strong{display:block;font-size:.82rem;color:#334155;margin-bottom:4px}
.sig-block .info{font-size:.78rem;color:#64748b}
.sig-space{height:55px}
.links{display:flex;gap:10px;padding:14px 40px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:.82rem;flex-wrap:wrap}
.ftr{background:#0f172a;color:#64748b;padding:14px 40px;display:flex;justify-content:space-between;font-size:.75rem}
.ftr strong{color:#94a3b8}
.no-print{display:flex;gap:10px;justify-content:center;padding:16px;background:#f8fafc;border-top:1px solid #e2e8f0}
.btn-p{padding:11px 26px;background:#7c3aed;color:#fff;border:none;border-radius:99px;font-size:.875rem;font-weight:700;cursor:pointer;font-family:inherit}
.btn-b{padding:11px 26px;background:#f1f5f9;color:#475569;border:none;border-radius:99px;font-size:.875rem;font-weight:600;cursor:pointer;font-family:inherit}
@media print{body{background:#fff}.no-print,.links{display:none!important}.doc{box-shadow:none;border-radius:0;margin:0;max-width:100%}}
</style>
</head>
<body>
<div class="doc">

  <!-- En-tête violet -->
  <div class="hdr">
    <div>
      <span class="logo-icon">🛴</span>
      <div class="name"><?= APP_NAME ?></div>
      <div class="sub">Contrat de Location – Berrechid, Maroc</div>
    </div>
    <div>
      <div class="ref"><?= e($contractNo) ?></div>
      <div class="meta">📅 Établi le <?= $today ?></div>
      <div class="type-badge">📄 CONTRAT DE LOCATION</div>
    </div>
  </div>

  <div class="body">

    <!-- Parties -->
    <div class="section">
      <div class="sec-title">Parties Contractantes</div>
      <div class="parties">
        <div class="party">
          <h4>Le Loueur « Bailleur »</h4>
          <p><strong><?= APP_NAME ?></strong><br>
            <?= COMPANY_ADDRESS ?><br>
            <?= COMPANY_CITY ?><br>
            📞 <?= COMPANY_PHONE ?><br>
            ✉️ <?= COMPANY_EMAIL ?><br>
            RC : <?= COMPANY_RC ?><br>
            ICE : <?= COMPANY_ICE ?>
          </p>
        </div>
        <div class="party">
          <h4>Le Locataire « Preneur »</h4>
          <p><strong><?= e($b['user_name']) ?></strong><br>
            ✉️ <?= e($b['user_email']) ?>
            <?php if ($b['user_phone']): ?><br>📞 <?= e($b['user_phone']) ?><?php endif; ?>
          </p>
        </div>
      </div>
    </div>

    <!-- Objet du contrat -->
    <div class="section">
      <div class="sec-title">Objet du Contrat</div>
      <p style="font-size:.875rem;line-height:1.7;color:#334155">
        Le présent contrat a pour objet la location d'une trottinette électrique par le Loueur au Locataire,
        dans les conditions et pour la durée précisées ci-dessous, conformément à la réglementation en vigueur au Royaume du Maroc.
      </p>
    </div>

    <!-- Véhicule & Période -->
    <div class="section">
      <div class="sec-title">Véhicule Loué & Période</div>
      <div class="chips">
        <div class="chip"><div class="cl">Modèle</div><div class="cv">🛴 <?= e($b['scooter_model']) ?></div></div>
        <div class="chip"><div class="cl">Code véhicule</div><div class="cv"><?= e($b['scooter_code']) ?></div></div>
        <div class="chip"><div class="cl">Lieu de départ</div><div class="cv">📍 <?= e($b['location']) ?></div></div>
        <div class="chip"><div class="cl">Début location</div><div class="cv"><?= formatDate($b['start_time']) ?></div></div>
        <div class="chip"><div class="cl">Fin location</div><div class="cv"><?= $b['end_time'] ? formatDate($b['end_time']) : '— En cours' ?></div></div>
        <div class="chip"><div class="cl">Durée</div><div class="cv"><?= $durLabel ?></div></div>
        <div class="chip"><div class="cl">Vitesse max</div><div class="cv">🚀 <?= $b['max_speed'] ?> km/h</div></div>
        <div class="chip"><div class="cl">Autonomie</div><div class="cv">📏 <?= $b['range_km'] ?> km</div></div>
        <div class="chip"><div class="cl">Batterie départ</div><div class="cv">🔋 <?= $b['battery_level'] ?>%</div></div>
      </div>
    </div>

    <!-- Prix -->
    <div class="section">
      <div class="sec-title">Conditions Financières</div>
      <div class="chips" style="grid-template-columns:1fr 1fr 1fr">
        <div class="chip"><div class="cl">Tarif appliqué</div><div class="cv"><?= $b['duration_type']==='hour'?formatPrice($b['price_hour']).'/h':formatPrice($b['price_day']).'/j' ?></div></div>
        <div class="chip"><div class="cl">Mode de paiement</div><div class="cv"><?= $b['payment_method']==='card'?'💳 Carte':'💵 Espèces' ?></div></div>
        <div class="chip" style="background:#f0fdf4;border-color:#4caf50"><div class="cl">Montant Total TTC</div><div class="cv" style="color:#16a34a;font-size:1.1rem"><?= formatPrice($b['total_price']) ?></div></div>
      </div>
    </div>

    <!-- Clauses -->
    <div class="section">
      <div class="sec-title">Clauses & Obligations</div>
      <div class="clauses">
        <ol>
          <li>Le Locataire s'engage à utiliser la trottinette en conformité avec le Code de la Route marocain et les lois en vigueur.</li>
          <li>Le Locataire est seul responsable de tout dommage causé au véhicule loué ou à des tiers pendant la période de location.</li>
          <li>La trottinette doit être restituée à la date et heure convenues, dans son état initial, à l'adresse de départ ou toute station agréée.</li>
          <li>Toute prolongation doit être signalée au Loueur avant l'échéance et fera l'objet d'une facturation complémentaire.</li>
          <li>L'utilisation est strictement personnelle : la sous-location ou le prêt à un tiers est formellement interdit.</li>
          <li>En cas de panne ou d'accident, le Locataire doit immédiatement contacter le service client : <?= COMPANY_PHONE ?>.</li>
          <li>Le Loueur se réserve le droit de résilier le présent contrat en cas de non-respect des présentes clauses, sans remboursement.</li>
          <li>Tout litige découlant du présent contrat sera soumis à la juridiction compétente de Berrechid, Maroc.</li>
        </ol>
      </div>
    </div>

    <!-- Signatures -->
    <div class="section">
      <div class="sec-title">Signatures</div>
      <div class="sig-row">
        <div class="sig-block">
          <strong>Le Loueur</strong>
          <div class="sig-space"></div>
          <div class="info"><?= APP_NAME ?><br>Berrechid, le <?= $today ?><br>Cachet & Signature</div>
        </div>
        <div class="sig-block">
          <strong>Le Locataire – « Lu et approuvé »</strong>
          <div class="sig-space"></div>
          <div class="info"><?= e($b['user_name']) ?><br>Berrechid, le <?= $today ?><br>Signature</div>
        </div>
      </div>
    </div>

  </div>

  <!-- Liens vers autres documents -->
  <div class="links">
    <span style="color:#64748b">Documents liés :</span>
    <a href="facture.php?id=<?= $bookingId ?>" target="_blank" style="color:#1a73e8;font-weight:600">🧾 Facture</a>
    <a href="recu.php?id=<?= $bookingId ?>" target="_blank" style="color:#16a34a;font-weight:600">✅ Reçu paiement</a>
  </div>

  <div class="ftr">
    <div><strong><?= APP_NAME ?></strong> – RC: <?= COMPANY_RC ?> – ICE: <?= COMPANY_ICE ?><br><?= COMPANY_ADDRESS ?>, <?= COMPANY_CITY ?></div>
    <div style="text-align:right"><strong><?= e($contractNo) ?></strong><br>À conserver</div>
  </div>

  <div class="no-print">
    <button class="btn-p" onclick="window.print()">🖨️ Imprimer / PDF</button>
    <button class="btn-b" onclick="history.back()">← Retour</button>
  </div>
</div>
</body>
</html>
