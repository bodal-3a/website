<?php
/**
 * ScootBladi — Payments Page (Cash + Card)
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/notify.php';

$auth_instance->requireLogin();
$userId = $_SESSION['user_id'];
$success = ''; $error = '';

// ── Detect available columns (safe for old DBs without migration) ──
$hasTxnCol    = (bool)$conn->query("SHOW COLUMNS FROM `payments` LIKE 'transaction_id'")->num_rows;
$hasPayMeth   = (bool)$conn->query("SHOW COLUMNS FROM `payments` LIKE 'payment_method'")->num_rows;
$hasPayConf   = (bool)$conn->query("SHOW COLUMNS FROM `rentals`  LIKE 'payment_confirmed'")->num_rows;
$hasRentMeth  = (bool)$conn->query("SHOW COLUMNS FROM `rentals`  LIKE 'payment_method'")->num_rows;

// ── Handle payment submission ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_rental_id'])) {
    $rentalId = (int)$_POST['pay_rental_id'];
    $method   = in_array($_POST['payment_method'] ?? '', ['cash','card']) ? $_POST['payment_method'] : 'card';

    // Verify rental belongs to this user
    $check = $conn->query("SELECT id, total_price, scooter_id FROM rentals WHERE id=$rentalId AND user_id=$userId");
    if ($check && $check->num_rows > 0) {
        $rental = $check->fetch_assoc();
        $txnId  = 'TXN-' . strtoupper(substr(md5($rentalId . time()), 0, 10));

        if ($method === 'card') {
            // ── Build payments UPDATE dynamically ──
            $setParts = ["status='Payé'", "payment_date=NOW()"];
            if ($hasPayMeth) $setParts[] = "payment_method='card'";
            if ($hasTxnCol)  $setParts[] = "transaction_id='$txnId'";
            $sql = 'UPDATE payments SET ' . implode(', ', $setParts) . " WHERE rental_id=$rentalId AND user_id=$userId";
            $conn->query($sql);

            // ── Build rentals UPDATE dynamically ──
            $rParts = ["status='Terminé'", "end_date=NOW()"];
            if ($hasPayConf)  $rParts[] = 'payment_confirmed=1';
            $conn->query('UPDATE rentals SET ' . implode(', ', $rParts) . " WHERE id=$rentalId AND user_id=$userId");

            $conn->query("UPDATE scooters SET status='Disponible' WHERE id={$rental['scooter_id']}");

            // Notifications (ignore if function not available)
            if (function_exists('notifyPaymentRecorded')) notifyPaymentRecorded($conn, $userId, $rentalId, (float)$rental['total_price']);
            if (function_exists('notifyRentalComplete'))  notifyRentalComplete($conn, $userId, $rentalId, 'votre scooter');

            // POST-REDIRECT-GET to prevent double submit
            $_SESSION['flash_success'] = '✅ Paiement par carte confirmé ! Votre location est terminée.';
            header('Location: /scooter-rental/payments.php');
            exit;

        } else {
            // ── Cash: mark as pending ──
            $setParts = ["status='En attente'"];
            if ($hasPayMeth) $setParts[] = "payment_method='cash'";
            if ($hasTxnCol)  $setParts[] = "transaction_id='$txnId'";
            $conn->query('UPDATE payments SET ' . implode(', ', $setParts) . " WHERE rental_id=$rentalId AND user_id=$userId");

            if ($hasRentMeth) $conn->query("UPDATE rentals SET payment_method='cash' WHERE id=$rentalId AND user_id=$userId");

            // Notify admin
            $adminRow = $conn->query("SELECT id FROM users WHERE role='admin' LIMIT 1");
            if ($adminRow && $a = $adminRow->fetch_assoc()) {
                if (function_exists('createNotification'))
                    createNotification($conn, $a['id'], '💵 Paiement cash à confirmer',
                        "Utilisateur #$userId — location #$rentalId.",
                        'payment', '/scooter-rental/admin/dashboard.php');
            }
            $_SESSION['flash_success'] = '⏳ Paiement espèces enregistré. Un administrateur confirmera sous peu.';
            header('Location: /scooter-rental/payments.php');
            exit;
        }
    } else {
        $error = '❌ Location introuvable ou accès refusé (ID: ' . $rentalId . ').';
    }
}

// Admin confirms cash payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_confirm_cash'])
    && isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    $rentalId = (int)$_POST['admin_confirm_cash'];
    $rParts = ["status='Payé'", "payment_date=NOW()"];
    $conn->query('UPDATE payments SET ' . implode(', ', $rParts) . " WHERE rental_id=$rentalId");
    $endParts = ["status='Terminé'", "end_date=NOW()"];
    if ($hasPayConf) $endParts[] = 'payment_confirmed=1';
    $conn->query('UPDATE rentals SET ' . implode(', ', $endParts) . " WHERE id=$rentalId");
    $r = $conn->query("SELECT scooter_id, user_id, total_price FROM rentals WHERE id=$rentalId");
    if ($r && $row = $r->fetch_assoc()) {
        $conn->query("UPDATE scooters SET status='Disponible' WHERE id={$row['scooter_id']}");
        if (function_exists('notifyPaymentRecorded')) notifyPaymentRecorded($conn, $row['user_id'], $rentalId, (float)$row['total_price']);
        if (function_exists('notifyRentalComplete'))  notifyRentalComplete($conn, $row['user_id'], $rentalId, 'votre scooter');
    }
    $_SESSION['flash_success'] = '✅ Paiement cash confirmé.';
    header('Location: /scooter-rental/payments.php');
    exit;
}

// Fetch payments
$payments = [];
$r = $conn->query(
    "SELECT p.*, r.start_date, r.end_date, r.status as rental_status, r.payment_method as r_method,
            s.name as scooter_name, s.model, s.id as scooter_id
     FROM payments p
     JOIN rentals r ON p.rental_id=r.id
     JOIN scooters s ON r.scooter_id=s.id
     WHERE p.user_id=$userId
     ORDER BY p.created_at DESC"
);
if ($r) while ($row = $r->fetch_assoc()) $payments[] = $row;

$totalPaid   = array_sum(array_column(array_filter($payments, fn($p)=>$p['status']==='Payé'), 'amount'));
$totalUnpaid = array_sum(array_column(array_filter($payments, fn($p)=>$p['status']==='Non payé'), 'amount'));
$totalPending= array_sum(array_column(array_filter($payments, fn($p)=>$p['status']==='En attente'), 'amount'));

// Flash messages (after POST-Redirect-GET)
if (!empty($_SESSION['flash_success'])) {
    $success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (!empty($_SESSION['flash_error'])) {
    $error = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

$pageTitle = 'Paiements — ScootBladi';
$basePath  = '/scooter-rental';
require_once __DIR__ . '/includes/header.php';
?>

<div class="app-layout" style="padding-top:var(--nav-h);">
<aside class="sidebar" style="position:fixed;top:var(--nav-h);height:calc(100vh - var(--nav-h));">
  <div class="sidebar-nav">
    <div class="sidebar-section-label">Mon espace</div>
    <a href="/scooter-rental/dashboard.php" class="sidebar-link">📊 Dashboard</a>
    <a href="/scooter-rental/scooters.php"  class="sidebar-link">🛴 Scooters</a>
    <a href="/scooter-rental/payments.php"  class="sidebar-link active">💳 Paiements</a>
    <a href="/scooter-rental/documents.php" class="sidebar-link">📄 Documents</a>
    <a href="/scooter-rental/favorites.php" class="sidebar-link">❤️ Favoris</a>
    <div class="sidebar-section-label" style="margin-top:16px;">Compte</div>
    <a href="/scooter-rental/contact.php" class="sidebar-link">💬 Support</a>
    <div style="padding:24px 12px 0;">
      <a href="/scooter-rental/logout.php" class="btn btn-danger btn-sm btn-full">🚪 Déconnexion</a>
    </div>
  </div>
</aside>

<main class="main-content" style="margin-left:260px;">
  <h1 class="page-title">💳 Mes Paiements</h1>
  <p class="page-desc">Gérez vos factures et effectuez vos paiements</p>

  <?php if ($success): ?>
  <div class="alert alert-success alert-auto-dismiss" style="margin-bottom:24px;"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
  <div class="alert alert-error alert-auto-dismiss" style="margin-bottom:24px;"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <!-- KPIs -->
  <div class="kpi-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:32px;">
    <div class="kpi-card animate-in">
      <div class="kpi-label">Total payé</div>
      <div class="kpi-value" style="color:var(--green);"><?= number_format($totalPaid,2,',',' ') ?> DH</div>
      <div class="kpi-change up">✅ Réglé</div>
    </div>
    <div class="kpi-card animate-in animate-delay-1">
      <div class="kpi-label">Montant dû</div>
      <div class="kpi-value" style="color:var(--red);"><?= number_format($totalUnpaid,2,',',' ') ?> DH</div>
      <div class="kpi-change down"><?= $totalUnpaid > 0 ? '⚠️ À régler' : '✅ Rien dû' ?></div>
    </div>
    <div class="kpi-card animate-in animate-delay-2">
      <div class="kpi-label">En attente (cash)</div>
      <div class="kpi-value" style="color:#FFB800;"><?= number_format($totalPending,2,',',' ') ?> DH</div>
      <div class="kpi-change" style="color:var(--text-3);"><?= $totalPending > 0 ? '⏳ Admin confirme' : '—' ?></div>
    </div>
    <div class="kpi-card animate-in animate-delay-3">
      <div class="kpi-label">Nb. transactions</div>
      <div class="kpi-value"><?= count($payments) ?></div>
      <div class="kpi-change" style="color:var(--text-3);">Depuis le début</div>
    </div>
  </div>

  <!-- Payments Table -->
  <div class="card animate-in">
    <div class="card-header">
      <h2 class="card-title">📋 Historique des paiements</h2>
    </div>
    <div class="table-wrap">
      <?php if (empty($payments)): ?>
      <div style="text-align:center;padding:60px 24px;">
        <div style="font-size:3rem;margin-bottom:12px;">💳</div>
        <p style="color:var(--text-3);">Aucun paiement pour le moment.</p>
        <a href="/scooter-rental/scooters.php" class="btn btn-primary" style="margin-top:16px;">Louer un scooter →</a>
      </div>
      <?php else: ?>
      <table class="table">
        <thead>
          <tr>
            <th>#TXN</th><th>Scooter</th><th>Début</th><th>Durée</th>
            <th>Montant</th><th>Méthode</th><th>Statut</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($payments as $p):
            $statusMap = ['Payé'=>'badge-green','Non payé'=>'badge-red','En attente'=>'badge-yellow','Remboursé'=>'badge-blue'];
            $sc = $statusMap[$p['status']] ?? 'badge-gray';
            $methodIcon = $p['payment_method']==='cash' ? '💵 Cash' : ($p['payment_method']==='card' ? '💳 Carte' : '—');
          ?>
          <tr>
            <td style="color:var(--text-3);font-size:.75rem;"><?= htmlspecialchars($p['transaction_id'] ?? '#'.$p['id']) ?></td>
            <td>
              <div style="font-weight:600;"><?= htmlspecialchars($p['scooter_name']) ?></div>
              <div style="font-size:.75rem;color:var(--text-3);"><?= htmlspecialchars($p['model']??'') ?></div>
            </td>
            <td style="font-size:.85rem;"><?= formatDate($p['start_date']) ?></td>
            <td style="font-size:.85rem;"><?= $p['end_date'] ? getRentalDuration($p['start_date'],$p['end_date']) : '—' ?></td>
            <td style="color:var(--green);font-weight:700;font-family:var(--font-head);">
              <?= number_format($p['amount'],2,',',' ') ?> DH
            </td>
            <td style="font-size:.85rem;"><?= $methodIcon ?></td>
            <td><span class="badge <?= $sc ?>"><?= htmlspecialchars($p['status']) ?></span></td>
            <td>
              <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <a href="/scooter-rental/documents.php?rental_id=<?= $p['rental_id'] ?>" class="btn btn-ghost btn-sm" title="Documents">📄</a>
                <?php if ($p['status'] === 'Non payé' && $p['rental_id']): ?>
                <!-- Payment choice buttons -->
                <button class="btn btn-primary btn-sm" onclick="showPayModal(<?= $p['rental_id'] ?>, <?= $p['amount'] ?>)">
                  💳 Payer
                </button>
                <?php elseif ($p['status'] === 'En attente'): ?>
                <span class="badge badge-yellow" style="padding:6px 12px;font-size:.75rem;">⏳ Admin confirme</span>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>
</main>
</div>

<!-- Payment Modal -->
<div id="payModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:9000;align-items:center;justify-content:center;">
  <div style="background:var(--card);border:1px solid var(--border);border-radius:20px;padding:32px;width:100%;max-width:440px;position:relative;">
    <h3 style="margin-bottom:8px;">💳 Choisir le mode de paiement</h3>
    <p style="color:var(--text-3);font-size:.875rem;margin-bottom:24px;">Montant total : <strong id="payModalAmount" style="color:var(--green);">—</strong></p>
    <form method="POST" id="payForm">
      <input type="hidden" name="pay_rental_id" id="payRentalId">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:24px;">
        <label style="cursor:pointer;border:2px solid var(--green);border-radius:12px;padding:20px;text-align:center;background:rgba(0,217,126,.06);">
          <input type="radio" name="payment_method" value="card" checked style="display:none">
          <div style="font-size:2rem;margin-bottom:8px;">💳</div>
          <div style="font-weight:700;">Carte bancaire</div>
          <div style="font-size:.75rem;color:var(--green);margin-top:4px;">✅ Confirme immédiatement</div>
        </label>
        <label style="cursor:pointer;border:2px solid var(--border);border-radius:12px;padding:20px;text-align:center;background:var(--surface);">
          <input type="radio" name="payment_method" value="cash" style="display:none">
          <div style="font-size:2rem;margin-bottom:8px;">💵</div>
          <div style="font-weight:700;">Espèces</div>
          <div style="font-size:.75rem;color:var(--text-3);margin-top:4px;">⏳ Confirmation admin</div>
        </label>
      </div>
      <div style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary btn-full">Confirmer le paiement</button>
        <button type="button" class="btn btn-ghost" onclick="closePayModal()">Annuler</button>
      </div>
    </form>
  </div>
</div>

<script>
function showPayModal(rentalId, amount) {
  document.getElementById('payRentalId').value = rentalId;
  document.getElementById('payModalAmount').textContent = parseFloat(amount).toLocaleString('fr-FR',{minimumFractionDigits:2}) + ' DH';
  const modal = document.getElementById('payModal');
  modal.style.display = 'flex';
}
function closePayModal() {
  document.getElementById('payModal').style.display = 'none';
}
document.getElementById('payModal').addEventListener('click', function(e) {
  if (e.target === this) closePayModal();
});
// Style radio labels
document.querySelectorAll('#payModal input[type=radio]').forEach(r => {
  r.addEventListener('change', function() {
    document.querySelectorAll('#payModal label').forEach(l => {
      l.style.borderColor = 'var(--border)';
      l.style.background = 'var(--surface)';
    });
    const lbl = this.closest('label');
    if (lbl) {
      lbl.style.borderColor = this.value === 'card' ? 'var(--green)' : '#FFB800';
      lbl.style.background = this.value === 'card' ? 'rgba(0,217,126,.06)' : 'rgba(255,184,0,.06)';
    }
  });
  r.closest('label').addEventListener('click', function() {
    const radio = this.querySelector('input');
    if (radio) { radio.checked = true; radio.dispatchEvent(new Event('change')); }
  });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
