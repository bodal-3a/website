<?php
/**
 * ScootBladi — Contrat de Location (Standalone Printable Contract)
 * Version améliorée — conditions complètes, design professionnel
 * URL: /scooter-rental/contrat.php?rental_id=X
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$auth_instance->requireLogin();
$userId   = $_SESSION['user_id'];
$rentalId = isset($_GET['rental_id']) ? (int)$_GET['rental_id'] : 0;
if (!$rentalId) { header('Location: /scooter-rental/documents.php'); exit; }

$cinCol = '';
$c = $conn->query("SHOW COLUMNS FROM `users` LIKE 'cin'");
if ($c && $c->num_rows > 0) $cinCol = ', u.cin as client_cin';

$stmt = $conn->prepare("
    SELECT r.*,
           s.name as scooter_name, s.model, s.price_per_hour, s.price_per_day,
           s.category, s.speed_max, s.range_km, s.battery_level,
           u.name as client_name, u.email as client_email,
           u.phone as client_phone, u.address as client_address $cinCol,
           p.status as payment_status, p.payment_method,
           p.transaction_id, p.amount as paid_amount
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

$rentalNum   = str_pad($d['id'], 5, '0', STR_PAD_LEFT);
$contractNum = 'CTR-' . date('Y') . '-' . $rentalNum;
$durTxt = '—'; $nDays = 0; $nHours = 0;
if ($d['end_date']) {
    $ds = new DateTime($d['start_date']); $de = new DateTime($d['end_date']);
    $dd = $ds->diff($de);
    $nDays  = $dd->days;
    $nHours = $dd->h;
    $durTxt = ($nDays > 0 ? $nDays . ' jour(s) ' : '') . $nHours . 'h ' . $dd->i . 'min';
}
$total     = (float)($d['total_price'] ?? 0);
$today     = date('d/m/Y');
$autoPrint = isset($_GET['print']);
$methodLabel = match($d['payment_method'] ?? '') {
    'cash' => 'Espèces', 'card' => 'Carte bancaire', default => 'À définir'
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Contrat <?= $contractNum ?> — ScootBladi</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Space+Grotesk:wght@700;800&display=swap" rel="stylesheet">
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{background:#0d0d0f;font-family:'Inter',sans-serif;min-height:100vh;padding-bottom:60px}

    /* ── Action Bar ── */
    .action-bar{position:fixed;top:0;left:0;right:0;z-index:100;background:rgba(13,13,15,.97);backdrop-filter:blur(18px);border-bottom:1px solid rgba(255,255,255,.07);display:flex;align-items:center;justify-content:space-between;padding:0 28px;height:64px;gap:12px}
    .ab-left{display:flex;align-items:center;gap:14px}
    .ab-back{color:#aaa;text-decoration:none;font-size:.85rem;display:flex;align-items:center;gap:5px;transition:color .2s;padding:6px 12px;border-radius:8px;border:1px solid rgba(255,255,255,.08)}
    .ab-back:hover{color:#a855f7;border-color:rgba(168,85,247,.3)}
    .ab-title{color:#fff;font-weight:700;font-size:.9rem}
    .ab-tag{background:rgba(168,85,247,.12);border:1px solid rgba(168,85,247,.3);color:#a855f7;border-radius:6px;padding:3px 10px;font-size:.78rem;font-weight:600;font-family:'Space Grotesk',sans-serif}
    .ab-right{display:flex;gap:8px}
    .ab-btn{display:inline-flex;align-items:center;gap:6px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);color:#fff;padding:8px 16px;border-radius:8px;font-size:.82rem;cursor:pointer;transition:all .2s;text-decoration:none;font-family:inherit}
    .ab-btn:hover{background:rgba(255,255,255,.1);transform:translateY(-1px)}
    .ab-btn.purple{background:rgba(168,85,247,.12);border-color:rgba(168,85,247,.3);color:#a855f7}
    .ab-btn.purple:hover{background:rgba(168,85,247,.22)}

    /* ── Doc Wrapper ── */
    .doc-wrapper{padding:84px 20px 50px;display:flex;justify-content:center}
    .document{background:#fff;width:100%;max-width:800px;border-radius:10px;box-shadow:0 50px 120px rgba(0,0,0,.65);overflow:hidden;color:#1a1a1a}

    /* ── Header ── */
    .doc-head{background:#00D97E;padding:24px 38px;display:flex;justify-content:space-between;align-items:center}
    .doc-logo{font-family:'Space Grotesk',sans-serif;font-size:2.1rem;font-weight:800;color:#000;letter-spacing:-.5px}
    .doc-logo-sub{font-size:.74rem;color:rgba(0,0,0,.55);margin-top:3px}
    .doc-head-right{text-align:right}
    .doc-head-type{font-size:.7rem;font-weight:700;color:rgba(0,0,0,.6);text-transform:uppercase;letter-spacing:.1em}
    .doc-head-num{font-family:'Space Grotesk',sans-serif;font-size:1rem;font-weight:800;color:#000;margin-top:2px}
    .doc-head-date{font-size:.75rem;color:rgba(0,0,0,.55);margin-top:2px}

    /* ── Title Band ── */
    .doc-title-band{background:#111;padding:14px 38px;display:flex;justify-content:space-between;align-items:center}
    .doc-title{font-family:'Space Grotesk',sans-serif;font-size:1.1rem;font-weight:800;color:#fff;letter-spacing:.01em}
    .doc-status{display:inline-flex;align-items:center;gap:6px;font-size:.75rem;font-weight:700;padding:4px 12px;border-radius:100px}
    .doc-status.active{background:rgba(0,217,126,.15);color:#00D97E;border:1px solid rgba(0,217,126,.3)}
    .doc-status.done{background:rgba(0,217,126,.15);color:#00D97E;border:1px solid rgba(0,217,126,.3)}
    .doc-status.cancel{background:rgba(255,68,68,.15);color:#FF4444;border:1px solid rgba(255,68,68,.3)}
    .doc-status.pending{background:rgba(255,184,0,.15);color:#FFB800;border:1px solid rgba(255,184,0,.3)}

    /* ── Body ── */
    .doc-body{padding:32px 38px}

    /* Info box */
    .info-row{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:24px}
    .info-box{background:#f8f9fc;border:1px solid #eaecf0;border-radius:10px;padding:16px 18px}
    .info-box-title{font-size:.68rem;font-weight:700;color:#999;text-transform:uppercase;letter-spacing:.09em;margin-bottom:10px;display:flex;align-items:center;gap:6px}
    .info-box-name{font-size:1rem;font-weight:700;color:#111;margin-bottom:4px}
    .info-item{font-size:.82rem;color:#555;margin-top:4px;display:flex;align-items:baseline;gap:6px}
    .info-item .lbl{font-weight:600;color:#333;min-width:50px}

    /* Scooter banner */
    .scooter-banner{background:linear-gradient(135deg,#00D97E0A,#00D97E05);border:1px solid rgba(0,217,126,.2);border-radius:10px;padding:16px 20px;margin-bottom:24px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px}
    .sb-name{font-size:1.05rem;font-weight:700;color:#111}
    .sb-model{font-size:.8rem;color:#666;margin-top:3px}
    .sb-specs{display:flex;gap:12px;flex-wrap:wrap}
    .sb-spec{background:#fff;border:1px solid #e0e0e0;border-radius:6px;padding:5px 12px;font-size:.78rem;color:#444;display:flex;align-items:center;gap:4px}
    .sb-spec strong{color:#00b36b}

    /* Price box */
    .price-row{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:24px}
    .price-box{background:#f8f9fc;border:1px solid #eaecf0;border-radius:8px;padding:13px 16px;text-align:center}
    .price-box-label{font-size:.68rem;font-weight:700;color:#999;text-transform:uppercase;letter-spacing:.07em;margin-bottom:6px}
    .price-box-val{font-size:1.1rem;font-weight:800;color:#00b36b}
    .price-box-val.total{font-size:1.25rem;color:#00D97E}

    /* Articles */
    .articles{margin-bottom:20px}
    .article{margin-bottom:14px;page-break-inside:avoid}
    .article-head{display:flex;align-items:center;gap:10px;margin-bottom:7px}
    .article-num{background:#00D97E;color:#000;font-size:.7rem;font-weight:800;width:22px;height:22px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0}
    .article-title{font-size:.92rem;font-weight:700;color:#111}
    .article-body{font-size:.82rem;color:#444;line-height:1.7;padding-left:32px}
    .article-body ul{margin:6px 0 0 16px}
    .article-body ul li{margin-bottom:4px}
    .article-body strong{color:#222}

    /* Data table inside article */
    .mini-table{width:100%;border-collapse:collapse;margin-top:8px;font-size:.8rem}
    .mini-table td{padding:7px 10px;border-bottom:1px solid #f0f0f0;color:#444}
    .mini-table td:first-child{font-weight:600;color:#333;width:45%}
    .mini-table tr:last-child td{border-bottom:none}
    .mini-table tr:nth-child(odd) td{background:#fafafa}

    /* Signature */
    .sig-section{border-top:2px solid #eee;padding-top:20px;margin-top:20px;page-break-inside:avoid}
    .sig-top{font-size:.83rem;color:#555;margin-bottom:18px}
    .sig-grid{display:grid;grid-template-columns:1fr 1fr;gap:50px}
    .sig-block{}
    .sig-line{border-top:2px solid #ccc;margin-top:55px;padding-top:10px}
    .sig-name{font-size:.82rem;font-weight:700;color:#333}
    .sig-role{font-size:.75rem;color:#888;margin-top:2px}

    /* Ref bar */
    .ref-bar{background:#f4f4f8;border-radius:7px;padding:9px 16px;display:flex;justify-content:space-between;margin-top:20px;font-size:.72rem;color:#888;flex-wrap:wrap;gap:6px}
    .ref-bar strong{color:#555}

    /* Footer */
    .doc-foot{background:#111;padding:16px 38px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px}
    .doc-foot-brand{font-family:'Space Grotesk',sans-serif;font-size:.9rem;font-weight:800;color:#00D97E}
    .doc-foot span{font-size:.72rem;color:#555}

    /* ── Print ── */
    @media print{
      body{background:#fff;padding:0}
      .action-bar,.no-print{display:none!important}
      .doc-wrapper{padding:0}
      .document{box-shadow:none;border-radius:0;max-width:100%}
      .info-box,.scooter-banner,.price-box{-webkit-print-color-adjust:exact;print-color-adjust:exact}
      @page{size:A4;margin:10mm 12mm}
    }
  </style>
</head>
<body>

<!-- ── Action Bar ── -->
<div class="action-bar no-print">
  <div class="ab-left">
    <a href="/scooter-rental/documents.php" class="ab-back">← Retour</a>
    <span class="ab-title">Contrat de location</span>
    <span class="ab-tag"><?= $contractNum ?></span>
  </div>
  <div class="ab-right">
    <button onclick="window.print()" class="ab-btn">🖨️ Imprimer</button>
    <button onclick="window.print()" class="ab-btn purple">📥 Télécharger PDF</button>
  </div>
</div>

<!-- ── Document ── -->
<div class="doc-wrapper">
<div class="document">

  <!-- Header -->
  <div class="doc-head">
    <div>
      <div class="doc-logo">ScootBladi</div>
      <div class="doc-logo-sub">Location de trottinettes électriques · Berrechid, Maroc</div>
    </div>
    <div class="doc-head-right">
      <div class="doc-head-type">Contrat de Location</div>
      <div class="doc-head-num"><?= $contractNum ?></div>
      <div class="doc-head-date">Émis le <?= $today ?></div>
    </div>
  </div>

  <!-- Title Band -->
  <div class="doc-title-band">
    <div class="doc-title">📝 Contrat de Location de Trottinette Électrique</div>
    <?php
    $st = $d['status'];
    $sc = $st === 'En cours' ? 'pending' : ($st === 'Terminé' ? 'done' : ($st === 'Annulé' ? 'cancel' : 'active'));
    $si = $st === 'En cours' ? '🟡' : ($st === 'Terminé' ? '✅' : ($st === 'Annulé' ? '❌' : '📋'));
    ?>
    <span class="doc-status <?= $sc ?>"><?= $si ?> <?= htmlspecialchars($d['status']) ?></span>
  </div>

  <!-- Body -->
  <div class="doc-body">

    <!-- Parties -->
    <div class="info-row">
      <!-- La Société -->
      <div class="info-box">
        <div class="info-box-title">🏢 La Société (Bailleur)</div>
        <div class="info-box-name">ScootBladi</div>
        <div class="info-item"><span class="lbl">Activité :</span> Location de trottinettes électriques</div>
        <div class="info-item"><span class="lbl">Adresse :</span> Berrechid, Province de Settat, Maroc</div>
        <div class="info-item"><span class="lbl">Email :</span> contact@scootbladi.ma</div>
        <div class="info-item"><span class="lbl">Tél :</span> +212 6XX-XXXXXX</div>
      </div>
      <!-- Le Client -->
      <div class="info-box">
        <div class="info-box-title">👤 Le Client (Locataire)</div>
        <div class="info-box-name"><?= htmlspecialchars($d['client_name']) ?></div>
        <?php if (!empty($d['client_cin'])): ?>
        <div class="info-item"><span class="lbl">CIN :</span> <strong><?= htmlspecialchars($d['client_cin']) ?></strong></div>
        <?php endif; ?>
        <div class="info-item"><span class="lbl">Email :</span> <?= htmlspecialchars($d['client_email']) ?></div>
        <?php if ($d['client_phone']): ?>
        <div class="info-item"><span class="lbl">Tél :</span> <?= htmlspecialchars($d['client_phone']) ?></div>
        <?php endif; ?>
        <?php if ($d['client_address']): ?>
        <div class="info-item"><span class="lbl">Adresse :</span> <?= htmlspecialchars($d['client_address']) ?></div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Scooter Banner -->
    <div class="scooter-banner">
      <div>
        <div class="sb-name">🛴 <?= htmlspecialchars($d['scooter_name']) ?></div>
        <div class="sb-model">Modèle : <?= htmlspecialchars($d['model'] ?? '—') ?> · Catégorie : <?= $d['category'] === 'kids' ? 'Enfant (6–14 ans)' : 'Adulte' ?></div>
      </div>
      <div class="sb-specs">
        <?php if ($d['speed_max']): ?><div class="sb-spec">⚡ <strong><?= $d['speed_max'] ?></strong> km/h max</div><?php endif; ?>
        <?php if ($d['range_km']): ?><div class="sb-spec">🔋 <strong><?= $d['range_km'] ?></strong> km autonomie</div><?php endif; ?>
        <?php if ($d['battery_level']): ?><div class="sb-spec">🔌 <strong><?= $d['battery_level'] ?></strong>% batterie</div><?php endif; ?>
      </div>
    </div>

    <!-- Prix Summary -->
    <div class="price-row">
      <div class="price-box">
        <div class="price-box-label">⏱ Durée</div>
        <div class="price-box-val"><?= $durTxt ?></div>
      </div>
      <div class="price-box">
        <div class="price-box-label">💰 Tarif/heure</div>
        <div class="price-box-val"><?= number_format($d['price_per_hour'], 2, ',', ' ') ?> DH</div>
      </div>
      <div class="price-box">
        <div class="price-box-label">🧾 Montant total</div>
        <div class="price-box-val total"><?= number_format($total, 2, ',', ' ') ?> DH</div>
      </div>
    </div>

    <!-- Articles -->
    <div class="articles">

      <!-- Art 1 -->
      <div class="article">
        <div class="article-head">
          <div class="article-num">1</div>
          <div class="article-title">Objet du contrat</div>
        </div>
        <div class="article-body">
          Le présent contrat a pour objet la location, à titre onéreux, de la trottinette électrique
          <strong><?= htmlspecialchars($d['scooter_name']) ?> (<?= htmlspecialchars($d['model'] ?? '') ?>)</strong>
          appartenant à ScootBladi, au bénéfice du locataire désigné ci-dessus.
        </div>
      </div>

      <!-- Art 2 -->
      <div class="article">
        <div class="article-head">
          <div class="article-num">2</div>
          <div class="article-title">Durée de la location</div>
        </div>
        <div class="article-body">
          <table class="mini-table">
            <tr><td>📅 Date et heure de début</td><td><?= formatDate($d['start_date']) ?></td></tr>
            <tr><td>📅 Date et heure de fin</td><td><?= $d['end_date'] ? formatDate($d['end_date']) : '<em style="color:#aaa;">En cours au moment de signature</em>' ?></td></tr>
            <tr><td>⏱ Durée totale</td><td><strong><?= $durTxt ?></strong></td></tr>
            <tr><td>📍 Lieu de prise en charge</td><td>Berrechid, Maroc</td></tr>
          </table>
          La location prend fin à la restitution effective de la trottinette à ScootBladi ou à l'heure prévue ci-dessus.
        </div>
      </div>

      <!-- Art 3 -->
      <div class="article">
        <div class="article-head">
          <div class="article-num">3</div>
          <div class="article-title">Prix et modalités de paiement</div>
        </div>
        <div class="article-body">
          <table class="mini-table">
            <tr><td>💰 Tarif horaire</td><td><?= number_format($d['price_per_hour'], 2, ',', ' ') ?> DH / heure</td></tr>
            <?php if ($d['price_per_day']): ?>
            <tr><td>📆 Tarif journalier</td><td><?= number_format($d['price_per_day'], 2, ',', ' ') ?> DH / jour</td></tr>
            <?php endif; ?>
            <tr><td>🧾 Montant total dû</td><td><strong><?= number_format($total, 2, ',', ' ') ?> DH</strong> (TVA incluse)</td></tr>
            <tr><td>💳 Mode de paiement</td><td><?= $methodLabel ?></td></tr>
            <tr><td>📊 Statut du paiement</td><td><?= htmlspecialchars($d['payment_status'] ?? '—') ?></td></tr>
            <?php if ($d['transaction_id']): ?>
            <tr><td>🔐 Réf. transaction</td><td><code style="background:#f0f0f0;padding:1px 6px;border-radius:4px;font-size:.78rem;"><?= htmlspecialchars($d['transaction_id']) ?></code></td></tr>
            <?php endif; ?>
          </table>
          Le paiement intégral doit être effectué avant ou lors de la prise en charge de la trottinette.
          ScootBladi se réserve le droit de refuser la location en cas de non-paiement.
        </div>
      </div>

      <!-- Art 4 -->
      <div class="article">
        <div class="article-head">
          <div class="article-num">4</div>
          <div class="article-title">Obligations et responsabilités du locataire</div>
        </div>
        <div class="article-body">
          Le locataire s'engage expressément à :
          <ul>
            <li>Utiliser la trottinette conformément à sa destination et aux lois en vigueur au Maroc.</li>
            <li>Respecter le code de la route, les pistes cyclables et les zones autorisées.</li>
            <li>Porter un équipement de protection adapté (casque recommandé pour adultes, obligatoire pour enfants).</li>
            <li>Ne pas dépasser la vitesse maximale de <strong><?= $d['speed_max'] ?? 25 ?> km/h</strong>.</li>
            <li>Ne pas transporter de passager supplémentaire sur la trottinette.</li>
            <li>Ne pas laisser des tiers utiliser la trottinette sans autorisation écrite de ScootBladi.</li>
            <li>Signaler immédiatement tout accident, panne ou dommage à ScootBladi.</li>
            <li>Restituer la trottinette propre, chargée et en bon état de fonctionnement.</li>
            <li>Toute dégradation volontaire ou négligente sera facturée au coût réel de réparation.</li>
          </ul>
        </div>
      </div>

      <!-- Art 5 -->
      <div class="article">
        <div class="article-head">
          <div class="article-num">5</div>
          <div class="article-title">Obligations de ScootBladi</div>
        </div>
        <div class="article-body">
          ScootBladi s'engage à :
          <ul>
            <li>Mettre à disposition une trottinette en parfait état de fonctionnement, avec batterie chargée.</li>
            <li>Fournir les instructions d'utilisation et de sécurité.</li>
            <li>Assurer la maintenance et les réparations non imputables au locataire.</li>
            <li>En cas de panne technique avérée : proposer un remplacement ou un remboursement au prorata du temps non utilisé.</li>
          </ul>
        </div>
      </div>

      <!-- Art 6 -->
      <div class="article">
        <div class="article-head">
          <div class="article-num">6</div>
          <div class="article-title">Responsabilité et assurance</div>
        </div>
        <div class="article-body">
          Le locataire est seul responsable de tous dommages corporels, matériels ou immatériels causés à lui-même
          ou à des tiers lors de l'utilisation de la trottinette. ScootBladi décline toute responsabilité en cas d'accident
          résultant d'une utilisation non conforme au présent contrat ou aux lois en vigueur.
          Il est fortement recommandé au locataire de vérifier sa couverture personnelle (assurance habitation
          ou responsabilité civile) avant utilisation.
        </div>
      </div>

      <!-- Art 7 -->
      <div class="article">
        <div class="article-head">
          <div class="article-num">7</div>
          <div class="article-title">Annulation et résiliation</div>
        </div>
        <div class="article-body">
          <ul>
            <li><strong>Annulation par le client :</strong> remboursement à 100% si annulée plus de 24h avant. 50% si moins de 24h.</li>
            <li><strong>Résiliation par ScootBladi :</strong> en cas de non-respect du présent contrat, la location est résiliée immédiatement sans remboursement.</li>
            <li>En cas de perte ou de vol de la trottinette, le locataire est tenu responsable et devra en rembourser la valeur intégrale.</li>
          </ul>
        </div>
      </div>

      <!-- Art 8 -->
      <div class="article">
        <div class="article-head">
          <div class="article-num">8</div>
          <div class="article-title">Données personnelles & confidentialité</div>
        </div>
        <div class="article-body">
          Les données personnelles collectées (nom, CIN, email, téléphone) sont utilisées exclusivement pour la gestion
          de la location et la facturation. Elles ne seront pas transmises à des tiers sans consentement. Conformément 
          à la loi marocaine 09-08 relative à la protection des personnes physiques à l'égard du traitement des données 
          à caractère personnel.
        </div>
      </div>

      <!-- Art 9 -->
      <div class="article">
        <div class="article-head">
          <div class="article-num">9</div>
          <div class="article-title">Juridiction et loi applicable</div>
        </div>
        <div class="article-body">
          Le présent contrat est soumis au droit marocain. En cas de litige, les parties s'engagent à rechercher une
          solution amiable. À défaut d'accord, le tribunal compétent de la province de Settat (Berrechid) sera saisi.
        </div>
      </div>

    </div><!-- /articles -->

    <!-- Signature -->
    <div class="sig-section">
      <div class="sig-top">
        Fait à Berrechid, le <strong><?= $today ?></strong>. Les deux parties déclarent avoir lu et accepté l'intégralité des clauses du présent contrat.
      </div>
      <div class="sig-grid">
        <div class="sig-block">
          <div class="sig-line">
            <div class="sig-name"><?= htmlspecialchars($d['client_name']) ?></div>
            <div class="sig-role">Locataire<?php if (!empty($d['client_cin'])): ?> · CIN : <?= htmlspecialchars($d['client_cin']) ?><?php endif; ?></div>
          </div>
        </div>
        <div class="sig-block">
          <div class="sig-line">
            <div class="sig-name">Direction ScootBladi</div>
            <div class="sig-role">Bailleur · Cachet officiel</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Ref bar -->
    <div class="ref-bar">
      <span>📄 Réf. : <strong><?= $contractNum ?></strong></span>
      <span>🛴 Location : <strong>#<?= $rentalNum ?></strong></span>
      <span>👤 Client ID : <strong><?= $userId ?></strong></span>
      <span>🕐 Généré : <strong><?= date('d/m/Y à H:i') ?></strong></span>
    </div>

  </div><!-- /doc-body -->

  <!-- Footer -->
  <div class="doc-foot">
    <span class="doc-foot-brand">ScootBladi</span>
    <span>Berrechid, Maroc · contact@scootbladi.ma</span>
    <span>© <?= date('Y') ?> Tous droits réservés</span>
  </div>
</div><!-- /document -->
</div><!-- /doc-wrapper -->

<script>
<?php if ($autoPrint): ?>
window.addEventListener('load', () => setTimeout(() => window.print(), 700));
<?php endif; ?>
</script>
</body>
</html>
