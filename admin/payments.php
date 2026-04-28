<?php
/**
 * ScootBladi — Admin Payments Management
 * View all payments, confirm cash payments, export data
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/notify.php';
$auth_instance->requireAdmin();

$success = ''; $error = '';

// ── Confirm cash payment ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_cash'])) {
    $rentalId = (int)$_POST['confirm_cash'];
    $hasTxn   = (bool)$conn->query("SHOW COLUMNS FROM `payments` LIKE 'transaction_id'")->num_rows;
    $txnId    = 'TXN-CASH-' . strtoupper(substr(md5($rentalId . time()), 0, 8));

    $setParts = ["status='Payé'", "payment_date=NOW()"];
    if ($hasTxn) $setParts[] = "transaction_id='$txnId'";
    $conn->query('UPDATE payments SET ' . implode(',', $setParts) . " WHERE rental_id=$rentalId");
    $conn->query("UPDATE rentals SET status='Terminé', end_date=IFNULL(end_date,NOW()) WHERE id=$rentalId");
    $rRow = $conn->query("SELECT scooter_id, user_id, total_price FROM rentals WHERE id=$rentalId")->fetch_assoc();
    if ($rRow) {
        $conn->query("UPDATE scooters SET status='Disponible' WHERE id={$rRow['scooter_id']}");
        if (function_exists('notifyPaymentRecorded'))
            notifyPaymentRecorded($conn, $rRow['user_id'], $rentalId, (float)$rRow['total_price']);
    }
    $_SESSION['flash_success'] = "✅ Paiement cash #$rentalId confirmé.";
    header('Location: /scooter-rental/admin/payments.php');
    exit;
}

// ── Refund ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['refund_id'])) {
    $rentalId = (int)$_POST['refund_id'];
    $conn->query("UPDATE payments SET status='Remboursé' WHERE rental_id=$rentalId");
    $conn->query("UPDATE rentals SET status='Annulé' WHERE id=$rentalId");
    $_SESSION['flash_success'] = "↩️ Remboursement enregistré pour location #$rentalId.";
    header('Location: /scooter-rental/admin/payments.php');
    exit;
}

// Flash
if (!empty($_SESSION['flash_success'])) { $success = $_SESSION['flash_success']; unset($_SESSION['flash_success']); }
if (!empty($_SESSION['flash_error']))   { $error   = $_SESSION['flash_error'];   unset($_SESSION['flash_error']); }

// ── Filters ──
$filterStatus = $_GET['status'] ?? 'all';
$filterMethod = $_GET['method'] ?? 'all';
$search       = $_GET['q'] ?? '';

// ── Fetch payments ──
$where = [];
if ($filterStatus !== 'all') $where[] = "p.status='" . $conn->real_escape_string($filterStatus) . "'";
if ($filterMethod !== 'all') $where[] = "p.payment_method='" . $conn->real_escape_string($filterMethod) . "'";
if ($search) $where[] = "(u.name LIKE '%{$conn->real_escape_string($search)}%' OR s.name LIKE '%{$conn->real_escape_string($search)}%')";
$whereStr = $where ? 'AND ' . implode(' AND ', $where) : '';

$hasTxnCol  = (bool)$conn->query("SHOW COLUMNS FROM `payments` LIKE 'transaction_id'")->num_rows;
$hasPayMeth = (bool)$conn->query("SHOW COLUMNS FROM `payments` LIKE 'payment_method'")->num_rows;
$txnSel  = $hasTxnCol  ? ', p.transaction_id' : ", '' as transaction_id";
$methSel = $hasPayMeth ? ', p.payment_method' : ", '' as payment_method";

$payments = [];
$r = $conn->query("
    SELECT p.*, r.start_date, r.end_date, r.status as rental_status,
           u.name as client_name, u.email as client_email,
           s.name as scooter_name, s.model
           $txnSel $methSel
    FROM payments p
    JOIN rentals r ON p.rental_id = r.id
    JOIN users u   ON p.user_id   = u.id
    JOIN scooters s ON r.scooter_id = s.id
    WHERE 1=1 $whereStr
    ORDER BY p.created_at DESC
    LIMIT 200
");
if ($r) while ($row = $r->fetch_assoc()) $payments[] = $row;

// ── Summary stats ──
$totals = ['total' => 0, 'paid' => 0, 'pending' => 0, 'unpaid' => 0, 'refund' => 0];
foreach ($payments as $p) {
    $totals['total'] += (float)$p['amount'];
    if ($p['status'] === 'Payé')       $totals['paid']    += (float)$p['amount'];
    if ($p['status'] === 'En attente') $totals['pending']  += (float)$p['amount'];
    if ($p['status'] === 'Non payé')   $totals['unpaid']   += (float)$p['amount'];
    if ($p['status'] === 'Remboursé')  $totals['refund']   += (float)$p['amount'];
}

// Count cash pending for badge
$cashPending = count(array_filter($payments, fn($p) => $p['status'] === 'En attente' && $p['payment_method'] === 'cash'));

$pageTitle = 'Paiements Admin — ScootBladi';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= $pageTitle ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/scooter-rental/assets/css/style.css">
  <style>
    .kpi-card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:20px;position:relative;overflow:hidden}
    .kpi-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;border-radius:16px 16px 0 0}
    .kpi-card.green::before{background:#00D97E}.kpi-card.red::before{background:#FF4444}
    .kpi-card.yellow::before{background:#FFB800}.kpi-card.blue::before{background:#4A9EFF}
    .kpi-num{font-family:'Space Grotesk',sans-serif;font-size:1.7rem;font-weight:700;margin:6px 0 2px}
    .kpi-lbl{font-size:.7rem;text-transform:uppercase;letter-spacing:.07em;color:var(--text-3);font-weight:600}
    .filter-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
    .filter-btn{background:var(--surface-2);border:1px solid var(--border);color:var(--text-2);padding:6px 14px;border-radius:8px;font-size:.78rem;font-weight:600;cursor:pointer;text-decoration:none;transition:all .2s}
    .filter-btn:hover,.filter-btn.active{background:rgba(0,217,126,.1);border-color:rgba(0,217,126,.4);color:#00D97E}
    .filter-btn.red.active{background:rgba(255,68,68,.1);border-color:rgba(255,68,68,.4);color:#FF4444}
    .filter-btn.yellow.active{background:rgba(255,184,0,.1);border-color:rgba(255,184,0,.4);color:#FFB800}
    .action-mini{display:inline-flex;align-items:center;gap:4px;padding:4px 10px;border-radius:6px;font-size:.72rem;font-weight:600;cursor:pointer;border:1px solid;background:transparent;transition:all .18s}
    .action-mini.confirm{color:#00D97E;border-color:rgba(0,217,126,.35);background:rgba(0,217,126,.07)}
    .action-mini.confirm:hover{background:rgba(0,217,126,.16)}
    .action-mini.refund{color:#FF4444;border-color:rgba(255,68,68,.35);background:rgba(255,68,68,.07)}
    .action-mini.refund:hover{background:rgba(255,68,68,.16)}
    .search-box{background:var(--surface-2);border:1px solid var(--border);color:var(--text);padding:8px 14px;border-radius:8px;font-size:.85rem;outline:none;width:220px;transition:border-color .2s}
    .search-box:focus{border-color:var(--green)}
    .quick-action{display:block;text-decoration:none;background:var(--card);border:1px solid var(--border);border-radius:14px;padding:20px;text-align:center;transition:all .2s}
    .quick-action:hover{border-color:var(--green);transform:translateY(-2px);background:rgba(0,217,126,.04)}
  </style>
</head>
<body>
<div class="app-layout">

<!-- SIDEBAR -->
<aside class="sidebar" style="position:fixed;height:100vh;overflow-y:auto;">
  <div class="sidebar-logo">
    <div class="app-name">Admin</div>
  </div>
  <div class="sidebar-nav">
    <div class="sidebar-section-label">Principal</div>
    <a href="/scooter-rental/admin/dashboard.php" class="sidebar-link">📊 Dashboard</a>
    <a href="/scooter-rental/admin/scooters.php"  class="sidebar-link">🛴 Scooters</a>
    <a href="/scooter-rental/admin/users.php"     class="sidebar-link">👥 Utilisateurs</a>
    <a href="/scooter-rental/admin/payments.php"  class="sidebar-link active">
      💳 Paiements
      <?php if ($cashPending > 0): ?>
      <span class="badge badge-yellow" style="margin-left:auto;padding:2px 8px;"><?= $cashPending ?></span>
      <?php endif; ?>
    </a>
    <a href="/scooter-rental/admin/messages.php"  class="sidebar-link">💬 Messages</a>
    <a href="/scooter-rental/admin/stats.php"     class="sidebar-link">📈 Statistiques</a>
    <div class="sidebar-section-label" style="margin-top:20px;">Navigation</div>
    <a href="/scooter-rental/"         class="sidebar-link">🏠 Voir le site</a>
    <a href="/scooter-rental/logout.php" class="sidebar-link" style="color:var(--red,#FF4444);">🚪 Déconnexion</a>
  </div>
</aside>

<main class="main-content" style="margin-left:260px;">

  <!-- Header -->
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:28px;flex-wrap:wrap;gap:12px;">
    <div>
      <h1 class="page-title" style="margin-bottom:4px;">💳 Gestion des paiements</h1>
      <p style="color:var(--text-3);font-size:.875rem;"><?= count($payments) ?> transaction(s) · <?= date('d/m/Y H:i') ?></p>
    </div>
    <?php if ($cashPending > 0): ?>
    <div style="background:rgba(255,184,0,.1);border:1px solid rgba(255,184,0,.3);border-radius:10px;padding:10px 18px;display:flex;align-items:center;gap:10px;">
      <span style="font-size:1.2rem;">⏳</span>
      <div>
        <div style="font-weight:700;font-size:.9rem;color:#FFB800;"><?= $cashPending ?> paiement(s) cash à confirmer</div>
        <div style="font-size:.75rem;color:var(--text-3);">Action requise</div>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <?php if ($success): ?>
  <div class="alert alert-success alert-auto-dismiss" style="margin-bottom:20px;"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
  <div class="alert alert-error alert-auto-dismiss" style="margin-bottom:20px;"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <!-- KPI Cards -->
  <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:16px;margin-bottom:28px;">
    <div class="kpi-card green animate-in">
      <div class="kpi-lbl">💰 Total encaissé</div>
      <div class="kpi-num" style="color:#00D97E;"><?= number_format($totals['paid'], 0, ',', ' ') ?> DH</div>
      <div style="font-size:.75rem;color:var(--text-3);"><?= count(array_filter($payments, fn($p) => $p['status'] === 'Payé')) ?> transactions</div>
    </div>
    <div class="kpi-card yellow animate-in animate-delay-1">
      <div class="kpi-lbl">⏳ Cash en attente</div>
      <div class="kpi-num" style="color:#FFB800;"><?= number_format($totals['pending'], 0, ',', ' ') ?> DH</div>
      <div style="font-size:.75rem;color:var(--text-3);"><?= $cashPending ?> à confirmer</div>
    </div>
    <div class="kpi-card red animate-in animate-delay-2">
      <div class="kpi-lbl">❌ Non payé</div>
      <div class="kpi-num" style="color:#FF4444;"><?= number_format($totals['unpaid'], 0, ',', ' ') ?> DH</div>
      <div style="font-size:.75rem;color:var(--text-3);"><?= count(array_filter($payments, fn($p) => $p['status'] === 'Non payé')) ?> impayés</div>
    </div>
    <div class="kpi-card blue animate-in animate-delay-3">
      <div class="kpi-lbl">↩️ Remboursés</div>
      <div class="kpi-num" style="color:#4A9EFF;"><?= number_format($totals['refund'], 0, ',', ' ') ?> DH</div>
      <div style="font-size:.75rem;color:var(--text-3);"><?= count(array_filter($payments, fn($p) => $p['status'] === 'Remboursé')) ?> remboursements</div>
    </div>
    <div class="kpi-card animate-in" style="border-color:rgba(168,85,247,.3);">
      <div class="kpi-lbl">📊 Total mouvements</div>
      <div class="kpi-num" style="color:#a855f7;"><?= count($payments) ?></div>
      <div style="font-size:.75rem;color:var(--text-3);"><?= number_format($totals['total'], 0, ',', ' ') ?> DH cumulés</div>
    </div>
  </div>

  <!-- Filters + Search -->
  <div class="card animate-in" style="margin-bottom:20px;">
    <div class="card-body" style="padding:16px 20px;">
      <div class="filter-bar">
        <!-- Status filters -->
        <a href="?status=all&method=<?= $filterMethod ?>&q=<?= urlencode($search) ?>" class="filter-btn <?= $filterStatus === 'all' ? 'active' : '' ?>">Tous (<?= count($payments) ?>)</a>
        <a href="?status=Payé&method=<?= $filterMethod ?>&q=<?= urlencode($search) ?>" class="filter-btn <?= $filterStatus === 'Payé' ? 'active' : '' ?>">✅ Payés</a>
        <a href="?status=En attente&method=<?= $filterMethod ?>&q=<?= urlencode($search) ?>" class="filter-btn yellow <?= $filterStatus === 'En attente' ? 'active' : '' ?>">⏳ En attente</a>
        <a href="?status=Non payé&method=<?= $filterMethod ?>&q=<?= urlencode($search) ?>" class="filter-btn red <?= $filterStatus === 'Non payé' ? 'active' : '' ?>">❌ Non payés</a>
        <a href="?status=Remboursé&method=<?= $filterMethod ?>&q=<?= urlencode($search) ?>" class="filter-btn <?= $filterStatus === 'Remboursé' ? 'active' : '' ?>">↩️ Remboursés</a>
        <div style="width:1px;background:var(--border);height:28px;margin:0 4px;"></div>
        <!-- Method filters -->
        <a href="?status=<?= $filterStatus ?>&method=all&q=<?= urlencode($search) ?>" class="filter-btn <?= $filterMethod === 'all' ? 'active' : '' ?>">Toutes méthodes</a>
        <a href="?status=<?= $filterStatus ?>&method=card&q=<?= urlencode($search) ?>" class="filter-btn <?= $filterMethod === 'card' ? 'active' : '' ?>">💳 Carte</a>
        <a href="?status=<?= $filterStatus ?>&method=cash&q=<?= urlencode($search) ?>" class="filter-btn <?= $filterMethod === 'cash' ? 'active' : '' ?>">💵 Cash</a>
        <!-- Search -->
        <div style="margin-left:auto;">
          <form method="GET" style="display:flex;gap:8px;">
            <input type="hidden" name="status" value="<?= htmlspecialchars($filterStatus) ?>">
            <input type="hidden" name="method" value="<?= htmlspecialchars($filterMethod) ?>">
            <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" class="search-box" placeholder="🔍 Recherche client, scooter...">
            <button type="submit" class="btn btn-ghost btn-sm">Filtrer</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Payments Table -->
  <div class="card animate-in">
    <div class="table-wrap">
      <?php if (empty($payments)): ?>
      <div style="text-align:center;padding:60px 24px;">
        <div style="font-size:3rem;margin-bottom:12px;">💳</div>
        <p style="color:var(--text-3);">Aucun paiement trouvé.</p>
      </div>
      <?php else: ?>
      <table class="table">
        <thead>
          <tr>
            <th>#TXN</th>
            <th>Client</th>
            <th>Scooter</th>
            <th>Montant</th>
            <th>Méthode</th>
            <th>Date</th>
            <th>Statut</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($payments as $p):
            $statusMap = ['Payé'=>'badge-green','Non payé'=>'badge-red','En attente'=>'badge-yellow','Remboursé'=>'badge-blue'];
            $sc = $statusMap[$p['status']] ?? 'badge-gray';
            $isCashPending = ($p['status'] === 'En attente' && $p['payment_method'] === 'cash');
            $isUnpaid = $p['status'] === 'Non payé';
            $isPaid   = $p['status'] === 'Payé';
          ?>
          <tr style="<?= $isCashPending ? 'background:rgba(255,184,0,.04);' : '' ?>">
            <td style="font-family:monospace;font-size:.72rem;color:var(--text-3);"><?= htmlspecialchars($p['transaction_id'] ?? '#' . $p['id']) ?></td>
            <td>
              <div style="font-weight:600;font-size:.9rem;"><?= htmlspecialchars($p['client_name']) ?></div>
              <div style="font-size:.72rem;color:var(--text-3);"><?= htmlspecialchars($p['client_email']) ?></div>
            </td>
            <td>
              <div style="font-weight:500;"><?= htmlspecialchars($p['scooter_name']) ?></div>
              <div style="font-size:.72rem;color:var(--text-3);">Location #<?= str_pad($p['rental_id'], 5, '0', STR_PAD_LEFT) ?></div>
            </td>
            <td style="color:var(--green);font-weight:700;font-family:'Space Grotesk',sans-serif;">
              <?= number_format($p['amount'], 2, ',', ' ') ?> DH
            </td>
            <td style="font-size:.85rem;">
              <?php if ($p['payment_method'] === 'cash'): ?>
                <span style="color:#FFB800;">💵 Cash</span>
              <?php elseif ($p['payment_method'] === 'card'): ?>
                <span style="color:#4A9EFF;">💳 Carte</span>
              <?php else: ?>
                <span style="color:var(--text-3);">—</span>
              <?php endif; ?>
            </td>
            <td style="font-size:.8rem;color:var(--text-2);">
              <?= $p['payment_date'] ? date('d/m/Y H:i', strtotime($p['payment_date'])) : '<span style="color:var(--text-3);">—</span>' ?>
            </td>
            <td>
              <span class="badge <?= $sc ?>"><?= htmlspecialchars($p['status']) ?></span>
              <?php if ($isCashPending): ?>
              <div style="font-size:.65rem;color:#FFB800;margin-top:3px;">Action requise</div>
              <?php endif; ?>
            </td>
            <td>
              <div style="display:flex;gap:5px;flex-wrap:wrap;align-items:center;">
                <!-- View docs -->
                <a href="/scooter-rental/facture.php?rental_id=<?= $p['rental_id'] ?>" target="_blank" class="action-mini" style="color:var(--text-2);border-color:var(--border);" title="Voir facture">🧾</a>
                <?php if ($isPaid): ?>
                <a href="/scooter-rental/recu.php?rental_id=<?= $p['rental_id'] ?>" target="_blank" class="action-mini" style="color:#3b82f6;border-color:rgba(59,130,246,.3);" title="Voir reçu">📋</a>
                <?php endif; ?>
                <!-- Cash confirm -->
                <?php if ($isCashPending): ?>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Confirmer le paiement cash ?')">
                  <input type="hidden" name="confirm_cash" value="<?= $p['rental_id'] ?>">
                  <button type="submit" class="action-mini confirm">✅ Confirmer</button>
                </form>
                <?php endif; ?>
                <!-- Refund -->
                <?php if ($isPaid): ?>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Rembourser cette transaction ?')">
                  <input type="hidden" name="refund_id" value="<?= $p['rental_id'] ?>">
                  <button type="submit" class="action-mini refund">↩️ Remboursement</button>
                </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
    <div style="padding:12px 20px;border-top:1px solid var(--border);display:flex;justify-content:space-between;font-size:.78rem;color:var(--text-3);">
      <span><?= count($payments) ?> transactions affichées</span>
      <span>Total affiché : <strong style="color:var(--green);"><?= number_format($totals['total'], 2, ',', ' ') ?> DH</strong></span>
    </div>
  </div>

</main>
</div>
<script src="/scooter-rental/assets/js/app.js"></script>
</body>
</html>
