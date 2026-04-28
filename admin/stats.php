<?php
/**
 * ScootBladi — Admin Stats Page
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$auth_instance->requireAdmin();

// Monthly revenue
$monthlyRev = [];
$r = $conn->query("SELECT DATE_FORMAT(payment_date,'%b %Y') as lbl, DATE_FORMAT(payment_date,'%Y-%m') as val, SUM(amount) as rev
                   FROM payments WHERE status='Payé' AND payment_date IS NOT NULL
                   GROUP BY val, lbl ORDER BY val LIMIT 12");
if ($r) while ($row = $r->fetch_assoc()) $monthlyRev[] = $row;

// Popular scooters
$topScooters = [];
$r = $conn->query("SELECT s.name, s.category, COUNT(r.id) as total FROM rentals r JOIN scooters s ON r.scooter_id=s.id GROUP BY s.id ORDER BY total DESC LIMIT 5");
if ($r) while ($row = $r->fetch_assoc()) $topScooters[] = $row;

// Rentals by status
$statusStats = [];
$r = $conn->query("SELECT status, COUNT(*) as c FROM rentals GROUP BY status");
if ($r) while ($row = $r->fetch_assoc()) $statusStats[$row['status']] = $row['c'];

$pageTitle = 'Statistiques — Admin ScootBladi';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $pageTitle ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/scooter-rental/assets/css/style.css">
</head>
<body>
<div class="app-layout">
<aside class="sidebar" style="position:fixed;height:100vh;">
  <div class="sidebar-logo">
    <img src="/scooter-rental/assets/images/logo.png" alt="ScootBladi" style="height:32px;" onerror="this.style.display='none'">
    <div class="app-name">ScootBladi Admin</div>
  </div>
  <div class="sidebar-nav">
    <div class="sidebar-section-label">Tableau de bord</div>
    <a href="/scooter-rental/admin/dashboard.php" class="sidebar-link">📊 Dashboard</a>
    <a href="/scooter-rental/admin/scooters.php" class="sidebar-link">🛴 Scooters</a>
    <a href="/scooter-rental/admin/users.php" class="sidebar-link">👥 Utilisateurs</a>
    <a href="/scooter-rental/admin/stats.php" class="sidebar-link active">📈 Statistiques</a>
    <a href="/scooter-rental/admin/messages.php" class="sidebar-link">💬 Messages</a>
    <div class="sidebar-section-label" style="margin-top:16px;">Navigation</div>
    <a href="/scooter-rental/" class="sidebar-link">🏠 Site public</a>
    <a href="/scooter-rental/logout.php" class="sidebar-link" style="color:var(--red);">🚪 Déconnexion</a>
  </div>
</aside>

<main class="main-content" style="margin-left:260px;">
  <h1 class="page-title">📈 Statistiques</h1>
  <p class="page-desc">Analyse des performances et revenus de ScootBladi</p>

  <div class="grid-2" style="gap:28px;margin-bottom:28px;">
    <!-- Revenue Line Chart -->
    <div class="card animate-in">
      <div class="card-header"><h2 class="card-title">💰 Revenus mensuels</h2></div>
      <div class="card-body"><canvas id="lineChart" height="220"></canvas></div>
    </div>

    <!-- Rental Status Pie -->
    <div class="card animate-in animate-delay-1">
      <div class="card-header"><h2 class="card-title">📊 Statuts des locations</h2></div>
      <div class="card-body" style="display:flex;align-items:center;gap:24px;">
        <div style="max-width:180px;flex:1;"><canvas id="statusChart"></canvas></div>
        <div style="flex:1;">
          <?php
          $statusColors = ['Terminé'=>'var(--green)','En cours'=>'var(--blue)','Annulé'=>'var(--red)'];
          foreach ($statusStats as $status => $count):
          ?>
          <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;">
            <div style="width:10px;height:10px;border-radius:50%;background:<?= $statusColors[$status] ?? 'var(--text-3)' ?>;flex-shrink:0;"></div>
            <span style="font-size:.875rem;color:var(--text-2);"><?= $status ?></span>
            <span style="margin-left:auto;font-weight:700;"><?= $count ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Top Scooters -->
  <div class="card animate-in">
    <div class="card-header"><h2 class="card-title">🏆 Scooters les plus loués</h2></div>
    <div class="card-body">
      <?php
      $maxCount = !empty($topScooters) ? max(array_column($topScooters,'total')) : 1;
      foreach ($topScooters as $i => $ts):
        $pct = round(($ts['total'] / $maxCount) * 100);
        $catBadge = $ts['category']==='kids' ? 'badge-kids' : 'badge-adult';
        $catLabel = $ts['category']==='kids' ? '👶' : '👨';
      ?>
      <div style="margin-bottom:16px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
          <div style="display:flex;align-items:center;gap:8px;">
            <span style="font-size:.75rem;font-weight:700;color:var(--text-3);min-width:16px;">#<?= $i+1 ?></span>
            <span style="font-size:.875rem;font-weight:600;"><?= htmlspecialchars($ts['name']) ?></span>
            <span class="badge <?= $catBadge ?>"><?= $catLabel ?></span>
          </div>
          <span style="font-weight:700;color:var(--green);"><?= $ts['total'] ?> locations</span>
        </div>
        <div class="battery-bar" style="height:8px;">
          <div class="battery-fill high" style="width:<?= $pct ?>%;transition:width 1s ease;"></div>
        </div>
      </div>
      <?php endforeach; ?>
      <?php if (empty($topScooters)): ?>
        <p style="color:var(--text-3);text-align:center;">Aucune donnée disponible.</p>
      <?php endif; ?>
    </div>
  </div>

</main>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="/scooter-rental/assets/js/app.js"></script>
<script>
// Line Chart
const lineCtx = document.getElementById('lineChart');
if (lineCtx) {
  const labels  = <?= json_encode(array_column($monthlyRev, 'lbl')) ?>;
  const amounts = <?= json_encode(array_map(fn($r) => (float)$r['rev'], $monthlyRev)) ?>;
  new Chart(lineCtx, {
    type: 'line',
    data: {
      labels: labels.length ? labels : ['Aucune donnée'],
      datasets: [{
        label: 'Revenus (DH)',
        data: amounts.length ? amounts : [0],
        borderColor: '#00D97E',
        backgroundColor: 'rgba(0,217,126,0.1)',
        borderWidth: 2,
        fill: true,
        tension: 0.4,
        pointBackgroundColor: '#00D97E',
        pointRadius: 4,
      }]
    },
    options: {
      responsive: true,
      plugins: { legend: { display: false } },
      scales: {
        x: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#777' } },
        y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#777' } },
      }
    }
  });
}

// Status Pie
const statusCtx = document.getElementById('statusChart');
if (statusCtx) {
  const statuses  = <?= json_encode(array_keys($statusStats)) ?>;
  const statusVals = <?= json_encode(array_values($statusStats)) ?>;
  new Chart(statusCtx, {
    type: 'doughnut',
    data: {
      labels: statuses.length ? statuses : ['Aucune'],
      datasets: [{ data: statusVals.length ? statusVals : [1], backgroundColor: ['#00D97E','#4A9EFF','#FF4444'], borderWidth: 0 }]
    },
    options: { cutout: '65%', plugins: { legend: { display: false } } }
  });
}
</script>
</body>
</html>
