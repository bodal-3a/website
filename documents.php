<?php
/**
 * ScootBladi — Documents Page (Complete Redesign)
 * Facture · Reçu · Contrat — avec prévisualisation et téléchargement PDF
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$auth_instance->requireLogin();
$userId = $_SESSION['user_id'];

// Check CIN column
$hasCinCol = false;
$cc = $conn->query("SHOW COLUMNS FROM `users` LIKE 'cin'");
if ($cc && $cc->num_rows > 0) $hasCinCol = true;

// Fetch user
$userRow = $conn->query("SELECT * FROM users WHERE id = $userId")->fetch_assoc();

// Fetch rentals with payment info
$rentals = [];
$r = $conn->query("
    SELECT r.*,
           s.name as scooter_name, s.model, s.price_per_hour, s.category,
           p.status as payment_status, p.payment_method,
           p.transaction_id, p.payment_date, p.amount as paid_amount
    FROM rentals r
    JOIN scooters s ON r.scooter_id = s.id
    LEFT JOIN payments p ON p.rental_id = r.id
    WHERE r.user_id = $userId
    ORDER BY r.created_at DESC
");
if ($r) while ($row = $r->fetch_assoc()) $rentals[] = $row;

// Stats
$total     = count($rentals);
$paid      = count(array_filter($rentals, fn($x) => ($x['payment_status'] ?? '') === 'Payé'));
$completed = count(array_filter($rentals, fn($x) => $x['status'] === 'Terminé'));
$ongoing   = count(array_filter($rentals, fn($x) => $x['status'] === 'En cours'));
$cancelled = count(array_filter($rentals, fn($x) => $x['status'] === 'Annulé'));
$hasCin    = $hasCinCol && !empty($userRow['cin'] ?? '');

$pageTitle = 'Documents — ScootBladi';
$basePath  = '/scooter-rental';
require_once __DIR__ . '/includes/header.php';
?>

<style>
/* ── Document-page-specific styles ── */
.doc-filter-btn {
  background: var(--surface-2);
  border: 1px solid var(--border);
  color: var(--text-2);
  padding: 6px 14px;
  border-radius: 8px;
  font-size: .78rem;
  font-weight: 600;
  cursor: pointer;
  transition: all .2s;
}
.doc-filter-btn:hover { border-color: var(--green); color: var(--green); }
.doc-filter-btn.active { background: rgba(0,217,126,.12); border-color: rgba(0,217,126,.4); color: var(--green); }

.doc-action-cell { display: flex; flex-direction: column; gap: 5px; align-items: center; min-width: 110px; }
.doc-btn-row    { display: flex; gap: 4px; }
.doc-btn {
  display: inline-flex; align-items: center; gap: 4px;
  padding: 4px 9px; border-radius: 6px; font-size: .7rem; font-weight: 600;
  cursor: pointer; border: 1px solid; text-decoration: none;
  transition: all .18s; white-space: nowrap;
  background: transparent;
}
.doc-btn-view   { color: var(--text-2); border-color: var(--border); }
.doc-btn-view:hover { color: var(--text); border-color: var(--text-2); background: var(--surface-2); }
.doc-btn-pdf.green  { color: #00D97E; border-color: rgba(0,217,126,.35); background: rgba(0,217,126,.06); }
.doc-btn-pdf.green:hover { background: rgba(0,217,126,.14); }
.doc-btn-pdf.blue   { color: #3b82f6; border-color: rgba(59,130,246,.35); background: rgba(59,130,246,.06); }
.doc-btn-pdf.blue:hover  { background: rgba(59,130,246,.14); }
.doc-btn-pdf.purple { color: #a855f7; border-color: rgba(168,85,247,.35); background: rgba(168,85,247,.06); }
.doc-btn-pdf.purple:hover{ background: rgba(168,85,247,.14); }
.doc-btn-print { color: var(--text-3); border-color: var(--border); background: transparent; }
.doc-btn-print:hover { color: var(--text); border-color: var(--text-3); }

.doc-unavail { display: inline-flex; align-items: center; gap: 4px; font-size: .72rem; border-radius: 100px; padding: 3px 10px; font-weight: 600; }
.doc-unavail.red    { background: rgba(255,68,68,.08); color: #FF4444; border: 1px solid rgba(255,68,68,.25); }
.doc-unavail.orange { background: rgba(255,184,0,.08); color: #FFB800; border: 1px solid rgba(255,184,0,.25); }

/* Animate table rows in */
#docsTable tbody tr { opacity: 0; animation: fadeRowIn .35s forwards; }
#docsTable tbody tr:nth-child(1)  { animation-delay: .05s }
#docsTable tbody tr:nth-child(2)  { animation-delay: .10s }
#docsTable tbody tr:nth-child(3)  { animation-delay: .15s }
#docsTable tbody tr:nth-child(4)  { animation-delay: .20s }
#docsTable tbody tr:nth-child(5)  { animation-delay: .25s }
#docsTable tbody tr:nth-child(n+6){ animation-delay: .30s }
@keyframes fadeRowIn { to { opacity: 1; } }
</style>

<div class="app-layout" style="padding-top:var(--nav-h);">
<aside class="sidebar" style="position:fixed;top:var(--nav-h);height:calc(100vh - var(--nav-h));">
  <div class="sidebar-nav">
    <div class="sidebar-section-label">Mon espace</div>
    <a href="/scooter-rental/dashboard.php" class="sidebar-link">📊 Dashboard</a>
    <a href="/scooter-rental/scooters.php"  class="sidebar-link">🛴 Scooters</a>
    <a href="/scooter-rental/payments.php"  class="sidebar-link">💳 Paiements</a>
    <a href="/scooter-rental/documents.php" class="sidebar-link active">📄 Documents</a>
    <a href="/scooter-rental/favorites.php" class="sidebar-link">❤️ Favoris</a>
    <div class="sidebar-section-label" style="margin-top:16px;">Compte</div>
    <a href="/scooter-rental/profile.php"  class="sidebar-link">👤 Mon Profil</a>
    <a href="/scooter-rental/contact.php"  class="sidebar-link">💬 Support</a>
    <div style="padding:24px 12px 0;">
      <a href="/scooter-rental/logout.php" class="btn btn-danger btn-sm btn-full">🚪 Déconnexion</a>
    </div>
  </div>
</aside>

<main class="main-content" style="margin-left:260px;">
  <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:8px;">
    <div>
      <h1 class="page-title" style="margin-bottom:6px;">📄 Mes Documents</h1>
      <p class="page-desc">Consultez, téléchargez et imprimez vos factures, reçus et contrats de location.</p>
    </div>
    <a href="/scooter-rental/profile.php" class="btn btn-outline btn-sm" style="margin-top:4px;">👤 Mon profil →</a>
  </div>

  <!-- KPI Cards -->
  <div class="kpi-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:28px;">
    <div class="kpi-card animate-in">
      <div class="kpi-label">Total locations</div>
      <div class="kpi-value"><?= $total ?></div>
      <div class="kpi-change" style="color:var(--text-3);">Toutes</div>
    </div>
    <div class="kpi-card animate-in animate-delay-1" style="border-color:rgba(0,217,126,.3);">
      <div class="kpi-label">🧾 Factures</div>
      <div class="kpi-value" style="color:var(--green);"><?= $total ?></div>
      <div class="kpi-change up">Toujours dispo</div>
    </div>
    <div class="kpi-card animate-in animate-delay-2" style="border-color:rgba(59,130,246,.3);">
      <div class="kpi-label">📋 Reçus</div>
      <div class="kpi-value" style="color:#3b82f6;"><?= $paid ?></div>
      <div class="kpi-change" style="color:#3b82f6;">Après paiement</div>
    </div>
    <div class="kpi-card animate-in animate-delay-3" style="border-color:rgba(168,85,247,.3);">
      <div class="kpi-label">📝 Contrats</div>
      <div class="kpi-value" style="color:#a855f7;"><?= $total ?></div>
      <div class="kpi-change" style="color:#a855f7;">Toujours dispo</div>
    </div>
  </div>

  <!-- CIN Warning -->
  <?php if (!$hasCin): ?>
  <div class="animate-in" style="background:rgba(255,184,0,.07);border:1px solid rgba(255,184,0,.25);border-radius:12px;padding:14px 20px;margin-bottom:22px;display:flex;align-items:center;gap:14px;">
    <span style="font-size:1.3rem;">⚠️</span>
    <div style="flex:1;">
      <div style="font-weight:700;font-size:.9rem;">CIN / Pièce d'identité manquante</div>
      <div style="font-size:.8rem;color:var(--text-3);margin-top:2px;">Complétez votre profil pour des contrats officiels complets.</div>
    </div>
    <a href="/scooter-rental/profile.php" class="btn btn-sm" style="background:rgba(255,184,0,.12);border:1px solid rgba(255,184,0,.3);color:#FFB800;white-space:nowrap;">Compléter →</a>
  </div>
  <?php endif; ?>

  <!-- Main Table Card -->
  <div class="card animate-in">
    <div class="card-header" style="flex-wrap:wrap;gap:12px;">
      <h2 class="card-title">📁 Locations &amp; Documents</h2>
      <div style="display:flex;gap:6px;flex-wrap:wrap;">
        <button class="doc-filter-btn active" onclick="filterDocs('all',this)">Tous (<?= $total ?>)</button>
        <button class="doc-filter-btn" onclick="filterDocs('En cours',this)">🟡 En cours (<?= $ongoing ?>)</button>
        <button class="doc-filter-btn" onclick="filterDocs('Terminé',this)">✅ Terminé (<?= $completed ?>)</button>
        <button class="doc-filter-btn" onclick="filterDocs('Annulé',this)">❌ Annulé (<?= $cancelled ?>)</button>
      </div>
    </div>

    <div class="table-wrap">
      <?php if (empty($rentals)): ?>
      <div style="text-align:center;padding:70px 24px;">
        <div style="font-size:3.5rem;margin-bottom:16px;">📄</div>
        <p style="color:var(--text-3);margin-bottom:20px;">Aucune location pour le moment.</p>
        <a href="/scooter-rental/scooters.php" class="btn btn-primary">🛴 Louer un scooter →</a>
      </div>
      <?php else: ?>
      <table class="table" id="docsTable" style="table-layout:auto;">
        <thead>
          <tr>
            <th>#</th>
            <th>Scooter</th>
            <th>Période</th>
            <th>Montant</th>
            <th>Paiement</th>
            <th style="text-align:center;min-width:120px;">🧾 Facture</th>
            <th style="text-align:center;min-width:120px;">📋 Reçu</th>
            <th style="text-align:center;min-width:120px;">📝 Contrat</th>
          </tr>
        </thead>
        <tbody>
          <?php

          foreach ($rentals as $r):
            // Duration
            $durTxt = '—';
            if ($r['end_date']) {
              $ds = new DateTime($r['start_date']); $de = new DateTime($r['end_date']);
              $dd = $ds->diff($de);
              $durTxt = ($dd->days > 0 ? $dd->days . 'j ' : '') . $dd->h . 'h ' . $dd->i . 'min';
            }
            $rNum      = str_pad($r['id'], 5, '0', STR_PAD_LEFT);
            $isPaid    = ($r['payment_status'] ?? '') === 'Payé';
            $isOngoing = $r['status'] === 'En cours';
            $isAnnule  = $r['status'] === 'Annulé';

            // JSON data for jsPDF generators
            $docData = json_encode([
              'rentalId'      => $rNum,
              'rentalDate'    => date('d/m/Y'),
              'clientName'    => $userRow['name'] ?? '',
              'clientEmail'   => $userRow['email'] ?? '',
              'clientPhone'   => $userRow['phone'] ?? '',
              'clientAddress' => $userRow['address'] ?? '',
              'clientCin'     => $hasCinCol ? ($userRow['cin'] ?? '') : '',
              'scooterName'   => $r['scooter_name'] . ' (' . ($r['model'] ?? '') . ')',
              'startDate'     => formatDate($r['start_date']),
              'endDate'       => $r['end_date'] ? formatDate($r['end_date']) : 'En cours',
              'duration'      => $durTxt,
              'pricePerHour'  => number_format($r['price_per_hour'], 2, ',', ''),
              'subtotal'      => number_format($r['total_price'] ?? 0, 2, ',', ''),
              'total'         => number_format($r['total_price'] ?? 0, 2, ',', ''),
              'paidAmount'    => number_format($r['paid_amount'] ?? 0, 2, ',', ''),
              'status'        => $r['status'],
              'paymentStatus' => $r['payment_status'] ?? 'Non payé',
              'paymentMethod' => $r['payment_method'] ?? '',
              'transactionId' => $r['transaction_id'] ?? '',
              'paymentDate'   => $r['payment_date'] ? formatDate($r['payment_date']) : '',
            ]);

            // Status badge classes
            $sb = ['Terminé'=>'badge-green','Annulé'=>'badge-red','En cours'=>'badge-blue'];
            $sb = $sb[$r['status']] ?? 'badge-gray';
            $pb = ['Payé'=>'badge-green','Non payé'=>'badge-red','En attente'=>'badge-yellow','Remboursé'=>'badge-blue'];
            $pb = $pb[$r['payment_status'] ?? ''] ?? 'badge-gray';

            // Facture base URL
            $fUrl = "/scooter-rental/facture.php?rental_id={$r['id']}";
            $rcUrl = "/scooter-rental/recu.php?rental_id={$r['id']}";
            $ctUrl = "/scooter-rental/contrat.php?rental_id={$r['id']}";
          ?>
          <tr data-status="<?= htmlspecialchars($r['status']) ?>">

            <!-- # -->
            <td style="color:var(--text-3);font-size:.78rem;font-family:monospace;">#<?= $rNum ?></td>

            <!-- Scooter -->
            <td>
              <div style="font-weight:600;font-size:.9rem;"><?= htmlspecialchars($r['scooter_name']) ?></div>
              <div style="font-size:.73rem;color:var(--text-3);"><?= htmlspecialchars($r['model'] ?? '') ?> · <?= $r['category'] === 'kids' ? '👶' : '👤' ?></div>
              <span class="badge <?= $sb ?>" style="font-size:.65rem;padding:2px 8px;margin-top:4px;display:inline-block;"><?= htmlspecialchars($r['status']) ?></span>
            </td>

            <!-- Période -->
            <td style="font-size:.8rem;">
              <div style="color:var(--text-2);"><?= formatDate($r['start_date']) ?></div>
              <div style="color:var(--text-3);margin-top:2px;">→ <?= $r['end_date'] ? formatDate($r['end_date']) : '<em>En cours</em>' ?></div>
              <?php if ($durTxt !== '—'): ?>
              <div style="font-size:.7rem;color:var(--text-3);margin-top:2px;">⏱ <?= $durTxt ?></div>
              <?php endif; ?>
            </td>

            <!-- Montant -->
            <td>
              <div style="color:var(--green);font-weight:700;font-family:var(--font-head);font-size:1rem;"><?= number_format($r['total_price'] ?? 0, 2, ',', ' ') ?> DH</div>
              <div style="font-size:.72rem;color:var(--text-3);"><?= number_format($r['price_per_hour'], 2, ',', ' ') ?> DH/h</div>
            </td>

            <!-- Paiement -->
            <td>
              <span class="badge <?= $pb ?>" style="font-size:.72rem;"><?= htmlspecialchars($r['payment_status'] ?? '—') ?></span>
              <?php if ($r['payment_method'] === 'cash'): ?>
              <div style="font-size:.7rem;color:var(--text-3);margin-top:4px;">💵 Espèces</div>
              <?php elseif ($r['payment_method'] === 'card'): ?>
              <div style="font-size:.7rem;color:var(--text-3);margin-top:4px;">💳 Carte</div>
              <?php endif; ?>
            </td>

            <!-- 🧾 FACTURE -->
            <td>
              <?php if ($isAnnule): ?>
              <div style="text-align:center;"><span class="doc-unavail red">❌ Annulé</span></div>
              <?php else: ?>
              <div class="doc-action-cell">
                <div class="doc-btn-row">
                  <a href="<?= $fUrl ?>" target="_blank" class="doc-btn doc-btn-view" title="Voir la facture">👁 Voir</a>
                  <button onclick='generateInvoicePDF(<?= $docData ?>)' class="doc-btn doc-btn-pdf green" title="Télécharger PDF">📥 PDF</button>
                </div>
                <a href="<?= $fUrl ?>?print=1" target="_blank" class="doc-btn doc-btn-print" title="Imprimer">🖨️ Imprimer</a>
              </div>
              <?php endif; ?>
            </td>

            <!-- 📋 REÇU -->
            <td>
              <?php if ($isAnnule): ?>
              <div style="text-align:center;"><span class="doc-unavail red">❌ Annulé</span></div>
              <?php elseif (!$isPaid): ?>
              <div style="text-align:center;"><span class="doc-unavail orange" title="Paiement requis">🔒 Non payé</span></div>
              <?php else: ?>
              <div class="doc-action-cell">
                <div class="doc-btn-row">
                  <a href="<?= $rcUrl ?>" target="_blank" class="doc-btn doc-btn-view" title="Voir le reçu">👁 Voir</a>
                  <button onclick='generateReceiptPDF(<?= $docData ?>)' class="doc-btn doc-btn-pdf blue" title="Télécharger PDF">📥 PDF</button>
                </div>
                <a href="<?= $rcUrl ?>?print=1" target="_blank" class="doc-btn doc-btn-print" title="Imprimer">🖨️ Imprimer</a>
              </div>
              <?php endif; ?>
            </td>

            <!-- 📝 CONTRAT -->
            <td>
              <?php if ($isAnnule): ?>
              <div style="text-align:center;"><span class="doc-unavail red">❌ Annulé</span></div>
              <?php else: ?>
              <div class="doc-action-cell">
                <div class="doc-btn-row">
                  <a href="<?= $ctUrl ?>" target="_blank" class="doc-btn doc-btn-view" title="Voir le contrat">👁 Voir</a>
                  <button onclick='generateContractPDF(<?= $docData ?>)' class="doc-btn doc-btn-pdf purple" title="Télécharger PDF">📥 PDF</button>
                </div>
                <a href="<?= $ctUrl ?>?print=1" target="_blank" class="doc-btn doc-btn-print" title="Imprimer">🖨️ Imprimer</a>
              </div>
              <?php endif; ?>
            </td>

          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>

    <!-- Legend -->
    <?php if (!empty($rentals)): ?>
    <div style="padding:14px 20px;border-top:1px solid var(--border);display:flex;gap:20px;flex-wrap:wrap;font-size:.75rem;color:var(--text-3);">
      <span>👁 Voir — ouvre page imprimable</span>
      <span>📥 PDF — téléchargement direct</span>
      <span>🖨️ Imprimer — dialogue d'impression</span>
      <span style="color:rgba(255,184,0,.8);">🔒 Reçu disponible après paiement uniquement</span>
    </div>
    <?php endif; ?>
  </div>

</main>
</div>

<script>
function filterDocs(status, btn) {
  document.querySelectorAll('.doc-filter-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  let cnt = 0;
  document.querySelectorAll('#docsTable tbody tr').forEach(tr => {
    const show = status === 'all' || tr.dataset.status === status;
    tr.style.display = show ? '' : 'none';
    if (show) cnt++;
  });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
