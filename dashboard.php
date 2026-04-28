<?php
/**
 * ScootBladi — User Dashboard
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$auth_instance->requireLogin();
$userId   = $_SESSION['user_id'];
$userName = $_SESSION['name'];

// Stats
$stats = getUserStats($conn, $userId);

// Active rentals
$activeRentals = [];
$r = $conn->query("SELECT r.*, s.name as scooter_name, s.model, s.image_url, s.price_per_hour
                   FROM rentals r JOIN scooters s ON r.scooter_id = s.id
                   WHERE r.user_id = $userId AND r.status = 'En cours'
                   ORDER BY r.start_date DESC");
if ($r) while ($row = $r->fetch_assoc()) $activeRentals[] = $row;

// Recent rentals
$recentRentals = [];
$r = $conn->query("SELECT r.*, s.name as scooter_name, s.model, s.image_url
                   FROM rentals r JOIN scooters s ON r.scooter_id = s.id
                   WHERE r.user_id = $userId AND r.status != 'En cours'
                   ORDER BY r.created_at DESC LIMIT 5");
if ($r) while ($row = $r->fetch_assoc()) $recentRentals[] = $row;

// Payments info
$payR = $conn->query("SELECT SUM(amount) as total FROM payments WHERE user_id=$userId AND status='Payé'");
$totalPaid = $payR ? (float)$payR->fetch_assoc()['total'] : 0;

$pageTitle = 'Mon Dashboard — ScootBladi';
$basePath  = '/scooter-rental';
require_once __DIR__ . '/includes/header.php';
?>

<div class="app-layout" style="padding-top:var(--nav-h);">

<!-- Sidebar -->
<aside class="sidebar" style="position:fixed;top:var(--nav-h);height:calc(100vh - var(--nav-h));">
  <div class="sidebar-nav">
    <div class="sidebar-section-label">Mon espace</div>
    <a href="/scooter-rental/dashboard.php" class="sidebar-link active">📊 Dashboard</a>
    <a href="/scooter-rental/scooters.php" class="sidebar-link">🛴 Scooters</a>
    <a href="/scooter-rental/payments.php" class="sidebar-link">💳 Paiements</a>
    <a href="/scooter-rental/documents.php" class="sidebar-link">📄 Documents</a>
    <a href="/scooter-rental/favorites.php" class="sidebar-link">❤️ Favoris</a>
    <div class="sidebar-section-label" style="margin-top:16px;">Compte</div>
    <a href="/scooter-rental/profile.php" class="sidebar-link">👤 Mon profil</a>
    <a href="/scooter-rental/contact.php" class="sidebar-link">💬 Support</a>
    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
    <div class="sidebar-section-label" style="margin-top:16px;">Admin</div>
    <a href="/scooter-rental/admin/dashboard.php" class="sidebar-link" style="color:var(--green);">🔧 Admin Panel</a>
    <?php endif; ?>
    <div style="padding:24px 12px 0;">
      <a href="/scooter-rental/logout.php" class="btn btn-danger btn-sm btn-full">🚪 Déconnexion</a>
    </div>
  </div>
</aside>

<!-- Main Content -->
<main class="main-content" style="margin-left:260px;">

  <!-- Header -->
  <div class="flex-between mb-32">
    <div>
      <h1 class="page-title">Bonjour, <?= htmlspecialchars(explode(' ', $userName)[0]) ?> 👋</h1>
      <p class="page-desc">Bienvenue sur votre tableau de bord ScootBladi</p>
    </div>
    <a href="/scooter-rental/scooters.php" class="btn btn-primary">🛴 Louer un scooter</a>
  </div>

  <!-- KPI Cards -->
  <div class="kpi-grid">
    <div class="kpi-card animate-in">
      <div class="kpi-label">Locations totales</div>
      <div class="kpi-value" style="color:var(--green);"><?= $stats['total_rentals'] ?></div>
      <div class="kpi-change up">🛴 Toutes vos locations</div>
    </div>
    <div class="kpi-card animate-in animate-delay-1">
      <div class="kpi-label">Locations actives</div>
      <div class="kpi-value" style="color:var(--blue);"><?= $stats['active_rentals'] ?></div>
      <div class="kpi-change <?= $stats['active_rentals'] > 0 ? 'up' : '' ?>">
        <?= $stats['active_rentals'] > 0 ? '✅ En cours' : '— Aucune active' ?>
      </div>
    </div>
    <div class="kpi-card animate-in animate-delay-2">
      <div class="kpi-label">Total dépensé</div>
      <div class="kpi-value" style="color:var(--yellow);"><?= number_format($totalPaid, 2, ',', ' ') ?></div>
      <div class="kpi-change" style="color:var(--text-3);">DH payés</div>
    </div>
    <div class="kpi-card animate-in animate-delay-3">
      <div class="kpi-label">Mon compte</div>
      <div class="kpi-value" style="font-size:1.2rem;"><?= htmlspecialchars($_SESSION['email'] ?? '') ?></div>
      <div class="kpi-change" style="color:var(--text-3);">Client actif</div>
    </div>
  </div>

  <!-- Active Rentals -->
  <?php if (!empty($activeRentals)): ?>
  <div class="card mb-32 animate-in" style="border-color:rgba(0,217,126,0.3);background:linear-gradient(135deg,rgba(0,217,126,0.07) 0%,var(--card) 100%);">
    <div class="card-header">
      <h2 class="card-title" style="color:var(--green);">⚡ Location en cours</h2>
      <span class="badge badge-green" style="animation:pulse-green 2s infinite;">ACTIF</span>
    </div>
    <div class="card-body">
      <?php foreach ($activeRentals as $rental):
        $imgSrc = !empty($rental['image_url']) ? $rental['image_url'] : '/scooter-rental/assets/images/scooter_adult.png';
      ?>
      <div style="display:flex;align-items:center;gap:24px;flex-wrap:wrap;">
        <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($rental['scooter_name']) ?>"
             style="width:100px;height:80px;object-fit:contain;background:var(--surface);border-radius:var(--radius-sm);padding:8px;">
        <div style="flex:1;">
          <div style="font-family:var(--font-head);font-size:1.2rem;font-weight:700;margin-bottom:4px;">
            <?= htmlspecialchars($rental['scooter_name']) ?>
          </div>
          <div style="font-size:.85rem;color:var(--text-3);margin-bottom:12px;"><?= htmlspecialchars($rental['model'] ?? '') ?></div>
          <div style="display:flex;gap:20px;flex-wrap:wrap;">
            <span style="font-size:.875rem;color:var(--text-2);">📅 Début: <strong><?= formatDate($rental['start_date']) ?></strong></span>
            <span style="font-size:.875rem;color:var(--text-2);">💰 Tarif: <strong><?= number_format($rental['price_per_hour'],2,',',' ') ?> DH/h</strong></span>
            <span class="badge badge-green">⚡ En cours</span>
          </div>
        </div>
        <div style="display:flex;gap:10px;align-items:center;">
          <a href="/scooter-rental/documents.php?rental_id=<?= $rental['id'] ?>" class="btn btn-outline btn-sm">📄 Facture</a>
          <a href="/scooter-rental/payments.php" class="btn btn-primary btn-sm">💳 Payer</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- Quick Actions -->
  <div class="grid-4 mb-32 animate-in">
    <a href="/scooter-rental/scooters.php" class="card card-hover" style="padding:20px;display:flex;flex-direction:column;align-items:center;gap:10px;text-align:center;text-decoration:none;">
      <span style="font-size:2rem;">🛴</span>
      <span style="font-size:.875rem;font-weight:600;">Louer un scooter</span>
    </a>
    <a href="/scooter-rental/documents.php" class="card card-hover" style="padding:20px;display:flex;flex-direction:column;align-items:center;gap:10px;text-align:center;text-decoration:none;">
      <span style="font-size:2rem;">📄</span>
      <span style="font-size:.875rem;font-weight:600;">Mes factures</span>
    </a>
    <a href="/scooter-rental/favorites.php" class="card card-hover" style="padding:20px;display:flex;flex-direction:column;align-items:center;gap:10px;text-align:center;text-decoration:none;">
      <span style="font-size:2rem;">❤️</span>
      <span style="font-size:.875rem;font-weight:600;">Mes favoris</span>
    </a>
    <a href="/scooter-rental/contact.php" class="card card-hover" style="padding:20px;display:flex;flex-direction:column;align-items:center;gap:10px;text-align:center;text-decoration:none;">
      <span style="font-size:2rem;">💬</span>
      <span style="font-size:.875rem;font-weight:600;">Contacter le support</span>
    </a>
  </div>

  <!-- Rental History -->
  <div class="card animate-in">
    <div class="card-header">
      <h2 class="card-title">📜 Historique des locations</h2>
      <a href="/scooter-rental/payments.php" class="btn btn-ghost btn-sm">Voir tout →</a>
    </div>
    <div class="table-wrap">
      <?php if (empty($recentRentals)): ?>
        <div style="text-align:center;padding:60px 24px;">
          <div style="font-size:3rem;margin-bottom:16px;">🛴</div>
          <p style="color:var(--text-3);">Aucune location terminée pour le moment.</p>
          <a href="/scooter-rental/scooters.php" class="btn btn-primary" style="margin-top:16px;">Commencer à louer →</a>
        </div>
      <?php else: ?>
      <table class="table">
        <thead>
          <tr>
            <th>Scooter</th>
            <th>Début</th>
            <th>Fin</th>
            <th>Durée</th>
            <th>Montant</th>
            <th>Statut</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentRentals as $r):
            $statusColors = ['Terminé'=>'badge-green','Annulé'=>'badge-red','En cours'=>'badge-blue'];
            $statusClass = $statusColors[$r['status']] ?? 'badge-gray';
          ?>
          <tr>
            <td>
              <div style="font-weight:600;color:var(--text);"><?= htmlspecialchars($r['scooter_name']) ?></div>
              <div style="font-size:.75rem;color:var(--text-3);"><?= htmlspecialchars($r['model'] ?? '') ?></div>
            </td>
            <td><?= formatDate($r['start_date']) ?></td>
            <td><?= $r['end_date'] ? formatDate($r['end_date']) : '—' ?></td>
            <td><?= $r['end_date'] ? getRentalDuration($r['start_date'], $r['end_date']) : '—' ?></td>
            <td style="color:var(--green);font-weight:700;">
              <?= $r['total_price'] !== null ? number_format($r['total_price'],2,',',' ').' DH' : '—' ?>
            </td>
            <td><span class="badge <?= $statusClass ?>"><?= htmlspecialchars($r['status']) ?></span></td>
            <td>
              <a href="/scooter-rental/documents.php?rental_id=<?= $r['id'] ?>" class="btn btn-ghost btn-sm">📄</a>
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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
