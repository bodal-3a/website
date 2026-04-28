<?php
/**
 * ScootBladi — Admin Users
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
$auth_instance->requireAdmin();

$users = [];
$r = $conn->query("SELECT u.*, 
    (SELECT COUNT(*) FROM rentals WHERE user_id=u.id) as rental_count,
    (SELECT SUM(amount) FROM payments WHERE user_id=u.id AND status='Payé') as total_spent
    FROM users u ORDER BY u.created_at DESC");
if ($r) while ($row = $r->fetch_assoc()) $users[] = $row;

$pageTitle = 'Utilisateurs — Admin ScootBladi';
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
    <a href="/scooter-rental/admin/users.php" class="sidebar-link active">👥 Utilisateurs</a>
    <a href="/scooter-rental/admin/stats.php" class="sidebar-link">📈 Statistiques</a>
    <a href="/scooter-rental/admin/messages.php" class="sidebar-link">💬 Messages</a>
    <div class="sidebar-section-label" style="margin-top:16px;">Navigation</div>
    <a href="/scooter-rental/" class="sidebar-link">🏠 Site public</a>
    <a href="/scooter-rental/logout.php" class="sidebar-link" style="color:var(--red);">🚪 Déconnexion</a>
  </div>
</aside>

<main class="main-content" style="margin-left:260px;">
  <h1 class="page-title">👥 Utilisateurs</h1>
  <p class="page-desc"><?= count($users) ?> compte(s) enregistré(s)</p>

  <div class="card animate-in">
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>#</th>
            <th>Utilisateur</th>
            <th>Email</th>
            <th>Téléphone</th>
            <th>Rôle</th>
            <th>Locations</th>
            <th>Total dépensé</th>
            <th>Inscrit le</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
          <tr>
            <td style="color:var(--text-3);"><?= $u['id'] ?></td>
            <td>
              <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:36px;height:36px;border-radius:50%;background:var(--green-dim);border:1px solid rgba(0,217,126,0.3);display:flex;align-items:center;justify-content:center;font-weight:700;color:var(--green);font-size:.85rem;flex-shrink:0;">
                  <?= strtoupper(substr($u['name'], 0, 1)) ?>
                </div>
                <span style="font-weight:600;"><?= htmlspecialchars($u['name']) ?></span>
              </div>
            </td>
            <td style="color:var(--text-2);"><?= htmlspecialchars($u['email']) ?></td>
            <td style="color:var(--text-2);"><?= htmlspecialchars($u['phone'] ?? '—') ?></td>
            <td>
              <span class="badge <?= $u['role']==='admin' ? 'badge-yellow' : 'badge-gray' ?>">
                <?= $u['role']==='admin' ? '🔧 Admin' : '👤 Utilisateur' ?>
              </span>
            </td>
            <td style="text-align:center;font-weight:700;"><?= $u['rental_count'] ?></td>
            <td style="color:var(--green);font-weight:700;"><?= number_format($u['total_spent'] ?? 0,2,',',' ') ?> DH</td>
            <td style="font-size:.8rem;color:var(--text-3);"><?= formatDate($u['created_at']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
</div>
<script src="/scooter-rental/assets/js/app.js"></script>
</body>
</html>
