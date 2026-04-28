<?php
/**
 * ScootBladi — Admin Dashboard v2
 * Includes: fraud alerts, login logs, new analytics link
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/fraud.php';
$auth_instance->requireAdmin();

$stats = getAdminStats($conn);

// Recent rentals
$recentRentals = [];
$r = $conn->query("SELECT r.*, u.name as user_name, s.name as scooter_name, s.category
                   FROM rentals r JOIN users u ON r.user_id=u.id JOIN scooters s ON r.scooter_id=s.id
                   ORDER BY r.created_at DESC LIMIT 8");
if ($r) while ($row = $r->fetch_assoc()) $recentRentals[] = $row;

// Monthly revenue chart data
$monthlyRev = [];
$r = $conn->query("SELECT DATE_FORMAT(payment_date,'%b') as lbl, SUM(amount) as rev
                   FROM payments WHERE status='Payé' AND payment_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                   GROUP BY DATE_FORMAT(payment_date,'%Y-%m'), lbl ORDER BY payment_date");
if ($r) while ($row = $r->fetch_assoc()) $monthlyRev[] = $row;

// Scooter status counts
$scooterStatusCounts = ['Disponible'=>0,'Réservé'=>0,'Louée'=>0,'En maintenance'=>0,'Endommagée'=>0];
$r = $conn->query("SELECT status, COUNT(*) as c FROM scooters GROUP BY status");
if ($r) while ($row = $r->fetch_assoc()) $scooterStatusCounts[$row['status']] = $row['c'];

// Unread messages (safe)
$unreadMsg = 0;
if ($conn->query("SHOW TABLES LIKE 'messages'")->num_rows > 0)
    $unreadMsg = (int)($conn->query("SELECT COUNT(*) as c FROM messages WHERE is_read=0")->fetch_assoc()['c'] ?? 0);

// Fraud flags (last 24h — safe)
$recentFraud = getRecentFraudFlags($conn, 24, 5);

// Recent logins (safe)
$recentLogins = getRecentLogins($conn, 8);

// Platform stats
$totalRevenue = (float)($conn->query("SELECT SUM(amount) as t FROM payments WHERE status='Payé'")->fetch_assoc()['t'] ?? 0);
$avgRating    = 0;
if ($conn->query("SHOW TABLES LIKE 'reviews'")->num_rows > 0)
    $avgRating = round((float)($conn->query("SELECT AVG(rating) as a FROM reviews")->fetch_assoc()['a'] ?? 0), 1);
$fraudCount = 0;
if ($conn->query("SHOW TABLES LIKE 'fraud_flags'")->num_rows > 0)
    $fraudCount = (int)($conn->query("SELECT COUNT(*) as c FROM fraud_flags WHERE created_at >= DATE_SUB(NOW(),INTERVAL 7 DAY)")->fetch_assoc()['c'] ?? 0);

// Reviews count (safe)
$reviewCount = 0;
if ($conn->query("SHOW TABLES LIKE 'reviews'")->num_rows > 0)
    $reviewCount = (int)($conn->query("SELECT COUNT(*) as c FROM reviews")->fetch_assoc()['c'] ?? 0);

// Pending student cards (safe)
$pendingStudents = 0;
if ($conn->query("SHOW TABLES LIKE 'student_cards'")->num_rows > 0)
    $pendingStudents = (int)($conn->query("SELECT COUNT(*) as c FROM student_cards WHERE status='pending'")->fetch_assoc()['c'] ?? 0);

$pageTitle = 'Admin Dashboard — ScootBladi';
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
  <style>
  .admin-kpi { display:grid !important; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)) !important; gap:18px; margin-bottom:28px; }
  .kpi-card  { background:var(--card); border:1px solid var(--border); border-radius:16px; padding:22px; position:relative; overflow:hidden; transition:transform .2s,box-shadow .2s; }
  .kpi-card:hover { transform:translateY(-2px); box-shadow:0 10px 36px rgba(0,0,0,.3); }
  .kpi-card::before { content:''; position:absolute; top:0; left:0; right:0; height:3px; background:var(--green); border-radius:16px 16px 0 0; }
  .kpi-card.orange::before { background:#FF8800; }
  .kpi-card.blue::before   { background:#4A9EFF; }
  .kpi-card.red::before    { background:#FF4444; }
  .kpi-card.purple::before { background:#9B59B6; }
  .kpi-card.yellow::before { background:#FFB800; }
  .kpi-icon  { font-size:1.75rem; margin-bottom:10px; }
  .kpi-num   { font-family:'Space Grotesk',sans-serif; font-size:1.8rem; font-weight:700; color:var(--text-1); margin-bottom:4px; line-height:1; }
  .kpi-label { font-size:.72rem; color:var(--text-3); text-transform:uppercase; letter-spacing:.06em; font-weight:500; }
  .kpi-trend { font-size:.75rem; color:var(--green); margin-top:8px; }
  .status-dot { width:8px; height:8px; border-radius:50%; display:inline-block; margin-right:6px; flex-shrink:0; }
  .dot-dispo  { background:#00D97E; } .dot-res { background:#FFB800; }
  .dot-loue   { background:#4A9EFF; } .dot-maint { background:#FF8800; } .dot-end { background:#FF4444; }

  .fraud-item { display:flex; align-items:flex-start; gap:12px; padding:12px 0; border-bottom:1px solid var(--border); }
  .fraud-item:last-child { border:none; }
  .fraud-sev { padding:3px 8px; border-radius:6px; font-size:.7rem; font-weight:700; }
  .sev-high   { background:#FF444420; color:#FF4444; }
  .sev-medium { background:#FF880020; color:#FF8800; }
  .sev-low    { background:#FFB80020; color:#FFB800; }

  .login-item { display:flex; align-items:center; gap:12px; padding:10px 0; border-bottom:1px solid var(--border); font-size:.8rem; }
  .login-item:last-child { border:none; }

  .quick-action { display:block; text-decoration:none; background:var(--card); border:1px solid var(--border); border-radius:14px; padding:20px; text-align:center; transition:all .2s; }
  .quick-action:hover { border-color:var(--green); transform:translateY(-2px); background:rgba(0,217,126,.04); }
  </style>
</head>
<body>
<div class="app-layout">

<!-- SIDEBAR -->
<aside class="sidebar" style="position:fixed;height:100vh;overflow-y:auto;">
  <div class="sidebar-logo">
    <img src="/scooter-rental/assets/images/logo.png" alt="ScootBladi" style="height:28px;" onerror="this.style.display='none'">
    <div class="app-name">Admin</div>
  </div>
    <div class="sidebar-nav">
    <div class="sidebar-section-label">Principal</div>
    <a href="/scooter-rental/admin/dashboard.php"  class="sidebar-link active">📊 Dashboard</a>
    <a href="/scooter-rental/admin/scooters.php"   class="sidebar-link">🛴 Scooters</a>
    <a href="/scooter-rental/admin/users.php"      class="sidebar-link">👥 Utilisateurs</a>
    <a href="/scooter-rental/admin/payments.php"   class="sidebar-link">💳 Paiements</a>
    <a href="/scooter-rental/admin/pricing.php"    class="sidebar-link">🏷️ Tarifs & Promos</a>
    <a href="/scooter-rental/admin/students.php"   class="sidebar-link">
      🎓 Cartes étudiant
      <?php if ($pendingStudents > 0): ?><span class="badge badge-yellow" style="margin-left:auto;padding:2px 8px;"><?= $pendingStudents ?></span><?php endif; ?>
    </a>
    <a href="/scooter-rental/admin/messages.php"   class="sidebar-link">
      💬 Messages <?php if ($unreadMsg > 0): ?><span class="badge badge-green" style="margin-left:auto;padding:2px 8px;"><?= $unreadMsg ?></span><?php endif; ?>
    </a>
    <a href="/scooter-rental/admin/stats.php"      class="sidebar-link">📈 Statistiques</a>
    <a href="/scooter-rental/admin/analytics.php"  class="sidebar-link">
      📊 Analytics
      <?php if ($fraudCount > 0): ?>
      <span class="badge" style="margin-left:auto;padding:2px 7px;background:#FF444422;color:#FF4444;font-size:.65rem;">🚨</span>
      <?php endif; ?>
    </a>
    <div class="sidebar-section-label" style="margin-top:20px;">Navigation</div>
    <a href="/scooter-rental/"         class="sidebar-link">🏠 Voir le site</a>
    <a href="/scooter-rental/logout.php" class="sidebar-link" style="color:var(--red,#FF4444);">🚪 Déconnexion</a>
  </div>
</aside>

<main class="main-content" style="margin-left:260px;">

  <!-- Header -->
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:32px;">
    <div>
      <h1 class="page-title" style="margin-bottom:4px;">Tableau de bord</h1>
      <p style="color:var(--text-3);font-size:.875rem;">Admin ScootBladi · <?= date('d/m/Y H:i') ?></p>
    </div>
    <div style="display:flex;gap:10px;">
      <a href="/scooter-rental/admin/analytics.php" class="btn btn-outline btn-sm">📊 Analytics</a>
      <a href="/scooter-rental/admin/scooters.php?action=add" class="btn btn-primary btn-sm">+ Scooter</a>
    </div>
  </div>

  <!-- KPI CARDS -->
  <div class="admin-kpi">
    <div class="kpi-card animate-in">
      <div class="kpi-icon">🛴</div>
      <div class="kpi-num"><?= $stats['total_scooters'] ?></div>
      <div class="kpi-label">Scooters total</div>
      <div class="kpi-trend">↑ <?= $stats['available_scooters'] ?> disponibles</div>
    </div>
    <div class="kpi-card orange animate-in animate-delay-1">
      <div class="kpi-icon">📋</div>
      <div class="kpi-num"><?= $stats['total_rentals'] ?></div>
      <div class="kpi-label">Locations total</div>
      <div class="kpi-trend" style="color:#FF8800;">En cours : <?= $scooterStatusCounts['Louée'] ?></div>
    </div>
    <div class="kpi-card blue animate-in animate-delay-2">
      <div class="kpi-icon">👥</div>
      <div class="kpi-num"><?= $stats['total_users'] ?></div>
      <div class="kpi-label">Utilisateurs</div>
      <div class="kpi-trend" style="color:#4A9EFF;">Clients inscrits</div>
    </div>
    <div class="kpi-card animate-in animate-delay-3">
      <div class="kpi-icon">💰</div>
      <div class="kpi-num"><?= number_format($totalRevenue, 0, ',', ' ') ?></div>
      <div class="kpi-label">Revenus DH (payés)</div>
      <div class="kpi-trend">Total encaissé</div>
    </div>
    <div class="kpi-card yellow animate-in">
      <div class="kpi-icon">⭐</div>
      <div class="kpi-num"><?= $avgRating ?></div>
      <div class="kpi-label">Note moyenne</div>
      <div class="kpi-trend" style="color:#FFB800;"><?= $reviewCount ?> avis</div>
    </div>
    <?php if ($fraudCount > 0 || $unreadMsg > 0): ?>
    <div class="kpi-card red animate-in animate-delay-1">
      <div class="kpi-icon">🚨</div>
      <div class="kpi-num"><?= $fraudCount ?></div>
      <div class="kpi-label">Alertes fraude (7j)</div>
      <div class="kpi-trend" style="color:#FF4444;"><a href="/scooter-rental/admin/analytics.php" style="color:inherit;">Voir les détails →</a></div>
    </div>
    <?php endif; ?>
    <?php if ($unreadMsg > 0): ?>
    <div class="kpi-card purple animate-in animate-delay-2">
      <div class="kpi-icon">💬</div>
      <div class="kpi-num"><?= $unreadMsg ?></div>
      <div class="kpi-label">Messages non lus</div>
      <div class="kpi-trend" style="color:#9B59B6;"><a href="/scooter-rental/admin/messages.php" style="color:inherit;">Voir l'inbox →</a></div>
    </div>
    <?php endif; ?>
  </div>

  <!-- CHARTS ROW -->
  <div class="grid-2" style="gap:24px;margin-bottom:28px;">
    <!-- Revenue Bar -->
    <div class="card animate-in">
      <div class="card-header">
        <h2 class="card-title">💰 Revenus mensuels (DH)</h2>
        <a href="/scooter-rental/admin/analytics.php" class="btn btn-ghost btn-sm">Voir tout →</a>
      </div>
      <div class="card-body">
        <?php if (empty($monthlyRev)): ?>
        <div style="text-align:center;padding:40px;color:var(--text-3);">
          <div style="font-size:2rem;margin-bottom:8px;">📊</div>
          Aucune donnée. Les revenus apparaîtront après les premières locations payées.
        </div>
        <?php else: ?>
        <canvas id="revenueChart" height="200"></canvas>
        <?php endif; ?>
      </div>
    </div>

    <!-- Fleet Donut -->
    <div class="card animate-in animate-delay-1">
      <div class="card-header">
        <h2 class="card-title">🛴 État de la flotte</h2>
      </div>
      <div class="card-body" style="display:flex;align-items:center;gap:24px;">
        <div style="width:150px;flex-shrink:0;"><canvas id="fleetChart"></canvas></div>
        <div style="flex:1;">
          <?php
          $fleetItems = [
            ['Disponible',   $scooterStatusCounts['Disponible'],   'dot-dispo', '#00D97E'],
            ['Réservé',      $scooterStatusCounts['Réservé'],      'dot-res',   '#FFB800'],
            ['Louée',        $scooterStatusCounts['Louée'],        'dot-loue',  '#4A9EFF'],
            ['En maintenance',$scooterStatusCounts['En maintenance'],'dot-maint','#FF8800'],
            ['Endommagée',   $scooterStatusCounts['Endommagée'],   'dot-end',   '#FF4444'],
          ];
          foreach ($fleetItems as $item):
          ?>
          <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
            <span class="status-dot <?= $item[2] ?>"></span>
            <span style="font-size:.8rem;color:var(--text-2);flex:1;"><?= $item[0] ?></span>
            <span style="font-weight:700;font-size:.9rem;"><?= $item[1] ?></span>
          </div>
          <?php endforeach; ?>
          <div style="border-top:1px solid var(--border);margin-top:12px;padding-top:12px;font-size:.8rem;color:var(--text-3);">
            Total : <strong style="color:var(--text-1);"><?= $stats['total_scooters'] ?> scooters</strong>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- FRAUD ALERTS + LOGIN LOGS -->
  <?php if (!empty($recentFraud) || !empty($recentLogins)): ?>
  <div class="grid-2" style="gap:24px;margin-bottom:28px;">
    <!-- Fraud Alerts -->
    <?php if (!empty($recentFraud)): ?>
    <div class="card animate-in" style="border-color:rgba(255,68,68,.3);">
      <div class="card-header">
        <h2 class="card-title" style="color:#FF4444;">🚨 Alertes de sécurité (24h)</h2>
        <a href="/scooter-rental/admin/analytics.php" class="btn btn-ghost btn-sm">Historique →</a>
      </div>
      <div class="card-body" style="padding-top:4px;">
        <?php foreach ($recentFraud as $ff): ?>
        <div class="fraud-item">
          <div>
            <span class="fraud-sev sev-<?= $ff['severity'] ?>"><?= strtoupper($ff['severity']) ?></span>
          </div>
          <div style="flex:1;">
            <div style="font-weight:600;font-size:.85rem;margin-bottom:2px;"><?= htmlspecialchars($ff['user_name'] ?? 'Utilisateur #'.$ff['user_id']) ?></div>
            <div style="font-size:.78rem;color:var(--text-3);margin-bottom:4px;"><?= htmlspecialchars($ff['reason']) ?></div>
            <div style="font-size:.72rem;color:var(--text-3);">
              🕒 <?= date('d/m H:i', strtotime($ff['created_at'])) ?> · IP: <?= htmlspecialchars($ff['ip_address']) ?>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Login Logs -->
    <?php if (!empty($recentLogins)): ?>
    <div class="card animate-in animate-delay-1">
      <div class="card-header">
        <h2 class="card-title">🔐 Dernières connexions</h2>
      </div>
      <div class="card-body" style="padding-top:4px;">
        <?php foreach (array_slice($recentLogins,0,7) as $ll): ?>
        <div class="login-item">
          <span style="font-size:1.2rem;">👤</span>
          <div style="flex:1;">
            <div style="font-weight:600;color:var(--text-1);"><?= htmlspecialchars($ll['user_name'] ?? '#'.$ll['user_id']) ?></div>
            <div style="color:var(--text-3);font-size:.72rem;"><?= htmlspecialchars($ll['ip_address']) ?> · <?= date('d/m H:i', strtotime($ll['created_at'])) ?></div>
          </div>
          <span style="font-size:.7rem;color:var(--text-3);"><?= htmlspecialchars(strtok($ll['user_agent']??'Unknown',' ')) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <!-- RECENT RENTALS -->
  <div class="card animate-in">
    <div class="card-header" style="display:flex;align-items:center;justify-content:space-between;">
      <h2 class="card-title">📋 Dernières locations</h2>
      <span style="font-size:.8rem;color:var(--text-3);"><?= count($recentRentals) ?> affichées</span>
    </div>
    <div class="card-body" style="padding:0;">
      <?php if (empty($recentRentals)): ?>
      <div style="text-align:center;padding:48px;color:var(--text-3);">
        <div style="font-size:2.5rem;margin-bottom:12px;">📋</div>
        <p>Aucune location pour le moment.</p>
      </div>
      <?php else: ?>
      <div style="overflow-x:auto;">
        <table class="table">
          <thead>
            <tr><th>#</th><th>Client</th><th>Scooter</th><th>Catégorie</th><th>Début</th><th>Fin</th><th>Montant</th><th>Statut</th></tr>
          </thead>
          <tbody>
            <?php foreach ($recentRentals as $r): ?>
            <tr>
              <td style="color:var(--text-3);font-size:.8rem;">#<?= $r['id'] ?></td>
              <td><strong><?= htmlspecialchars($r['user_name']) ?></strong></td>
              <td><?= htmlspecialchars($r['scooter_name']) ?></td>
              <td>
                <?php if ($r['category'] === 'kids'): ?>
                  <span class="badge badge-kids">👶 Enfant</span>
                <?php else: ?>
                  <span class="badge badge-adult">👨 Adulte</span>
                <?php endif; ?>
              </td>
              <td style="font-size:.85rem;"><?= date('d/m/Y H:i', strtotime($r['start_date'])) ?></td>
              <td style="font-size:.85rem;"><?= $r['end_date'] ? date('d/m/Y H:i', strtotime($r['end_date'])) : '<span style="color:var(--green)">En cours</span>' ?></td>
              <td><strong><?= $r['total_price'] ? number_format($r['total_price'],2,',',' ').' DH' : '—' ?></strong></td>
              <td><?= getRentalStatusBadge($r['status']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- QUICK ACTIONS -->
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:14px;margin-top:24px;">
    <a href="/scooter-rental/admin/scooters.php" class="quick-action animate-in">
      <div style="font-size:2rem;margin-bottom:8px;">🛴</div>
      <div style="font-weight:600;font-size:.875rem;">Scooters</div>
    </a>
    <a href="/scooter-rental/admin/users.php" class="quick-action animate-in animate-delay-1">
      <div style="font-size:2rem;margin-bottom:8px;">👥</div>
      <div style="font-weight:600;font-size:.875rem;">Utilisateurs</div>
    </a>
    <a href="/scooter-rental/admin/payments.php" class="quick-action animate-in animate-delay-2">
      <div style="font-size:2rem;margin-bottom:8px;">💳</div>
      <div style="font-weight:600;font-size:.875rem;">Paiements</div>
    </a>
    <a href="/scooter-rental/admin/pricing.php" class="quick-action animate-in animate-delay-3">
      <div style="font-size:2rem;margin-bottom:8px;">🏷️</div>
      <div style="font-weight:600;font-size:.875rem;">Tarifs & Promos</div>
    </a>
    <a href="/scooter-rental/admin/students.php" class="quick-action animate-in">
      <div style="font-size:2rem;margin-bottom:8px;">🎓</div>
      <div style="font-weight:600;font-size:.875rem;">Étudiants<?= $pendingStudents > 0 ? " ($pendingStudents)" : '' ?></div>
    </a>
    <a href="/scooter-rental/admin/stats.php" class="quick-action animate-in animate-delay-1">
      <div style="font-size:2rem;margin-bottom:8px;">📈</div>
      <div style="font-weight:600;font-size:.875rem;">Statistiques</div>
    </a>
  </div>

</main>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="/scooter-rental/assets/js/app.js"></script>
<script>
Chart.defaults.color = '#666';
Chart.defaults.borderColor = 'rgba(255,255,255,0.05)';

// Revenue Bar
const revCtx = document.getElementById('revenueChart');
if (revCtx) {
  new Chart(revCtx, {
    type:'bar',
    data:{
      labels: <?= json_encode(array_column($monthlyRev,'lbl')) ?>,
      datasets:[{
        label:'Revenus (DH)',
        data: <?= json_encode(array_map(fn($r)=>(float)$r['rev'], $monthlyRev)) ?>,
        backgroundColor:'rgba(0,217,126,0.2)',
        borderColor:'#00D97E',borderWidth:2,borderRadius:6,
        hoverBackgroundColor:'rgba(0,217,126,0.4)',
      }]
    },
    options:{responsive:true,plugins:{legend:{display:false}},
      scales:{x:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{color:'#666'}},
              y:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{color:'#666'}}}}
  });
}

// Fleet Donut
const fCtx = document.getElementById('fleetChart');
if (fCtx) {
  new Chart(fCtx, {
    type:'doughnut',
    data:{
      labels:['Disponible','Réservé','Louée','Maintenance','Endommagée'],
      datasets:[{
        data:[<?= $scooterStatusCounts['Disponible'] ?>,<?= $scooterStatusCounts['Réservé'] ?>,<?= $scooterStatusCounts['Louée'] ?>,<?= $scooterStatusCounts['En maintenance'] ?>,<?= $scooterStatusCounts['Endommagée'] ?>],
        backgroundColor:['#00D97E','#FFB800','#4A9EFF','#FF8800','#FF4444'],
        borderWidth:0,
      }]
    },
    options:{cutout:'65%',plugins:{legend:{display:false}}}
  });
}
</script>
</body>
</html>
