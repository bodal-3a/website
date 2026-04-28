<?php
/**
 * ScootBladi — Admin Student Cards Management
 * URL: /scooter-rental/admin/students.php
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
$auth_instance->requireAdmin();

$success = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cardId = (int)($_POST['card_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $note   = $conn->real_escape_string($_POST['note'] ?? '');
    if ($cardId && in_array($action, ['approved','rejected'])) {
        $conn->query("UPDATE student_cards SET status='$action', admin_note='$note', updated_at=NOW() WHERE id=$cardId");
        $label = $action === 'approved' ? '✅ approuvée' : '❌ refusée';
        $_SESSION['flash_success'] = "Carte étudiant #$cardId $label.";
    }
    header('Location: /scooter-rental/admin/students.php'); exit;
}

if (!empty($_SESSION['flash_success'])) { $success = $_SESSION['flash_success']; unset($_SESSION['flash_success']); }

// Load cards
$cards = [];
$t = $conn->query("SHOW TABLES LIKE 'student_cards'");
if ($t && $t->num_rows > 0) {
    $filterStatus = $_GET['status'] ?? 'pending';
    $where = $filterStatus !== 'all' ? "WHERE sc.status='$filterStatus'" : '';
    $r = $conn->query("SELECT sc.*, u.name as user_name, u.email as user_email, u.phone as user_phone
                       FROM student_cards sc JOIN users u ON sc.user_id=u.id $where ORDER BY sc.created_at DESC");
    if ($r) while ($row = $r->fetch_assoc()) $cards[] = $row;
}
$counts = ['pending'=>0,'approved'=>0,'rejected'=>0];
$cr = $conn->query("SELECT status, COUNT(*) as c FROM student_cards GROUP BY status");
if ($cr) while ($row = $cr->fetch_assoc()) $counts[$row['status']] = $row['c'];

$filterStatus = $_GET['status'] ?? 'pending';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Cartes Étudiant — Admin ScootBladi</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/scooter-rental/assets/css/style.css">
  <style>
    .card-student{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:20px;margin-bottom:14px;transition:border-color .2s}
    .card-student.pending{border-left:4px solid #FFB800}
    .card-student.approved{border-left:4px solid #00D97E}
    .card-student.rejected{border-left:4px solid #FF4444}
    .sc-header{display:flex;align-items:center;gap:14px;margin-bottom:14px;flex-wrap:wrap}
    .sc-img{width:100px;height:70px;object-fit:cover;border-radius:8px;border:1px solid var(--border);cursor:pointer}
    .sc-img-placeholder{width:100px;height:70px;background:var(--surface);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:2rem;border:1px dashed var(--border)}
    .filter-btn{background:var(--surface-2);border:1px solid var(--border);color:var(--text-2);padding:7px 16px;border-radius:8px;font-size:.8rem;font-weight:600;text-decoration:none;transition:all .2s}
    .filter-btn:hover,.filter-btn.active{background:rgba(0,217,126,.1);border-color:rgba(0,217,126,.4);color:#00D97E}
    .filter-btn.yellow.active{background:rgba(255,184,0,.1);border-color:rgba(255,184,0,.4);color:#FFB800}
    .filter-btn.red.active{background:rgba(255,68,68,.1);border-color:rgba(255,68,68,.4);color:#FF4444}
  </style>
</head>
<body>
<div class="app-layout">
<aside class="sidebar" style="position:fixed;height:100vh;overflow-y:auto;">
  <div class="sidebar-logo"><div class="app-name">Admin</div></div>
  <div class="sidebar-nav">
    <div class="sidebar-section-label">Principal</div>
    <a href="/scooter-rental/admin/dashboard.php" class="sidebar-link">📊 Dashboard</a>
    <a href="/scooter-rental/admin/scooters.php"  class="sidebar-link">🛴 Scooters</a>
    <a href="/scooter-rental/admin/users.php"     class="sidebar-link">👥 Utilisateurs</a>
    <a href="/scooter-rental/admin/payments.php"  class="sidebar-link">💳 Paiements</a>
    <a href="/scooter-rental/admin/pricing.php"   class="sidebar-link">🏷️ Tarifs & Promos</a>
    <a href="/scooter-rental/admin/students.php"  class="sidebar-link active">
      🎓 Cartes étudiant
      <?php if ($counts['pending'] > 0): ?><span class="badge badge-yellow" style="margin-left:auto;padding:2px 8px;"><?= $counts['pending'] ?></span><?php endif; ?>
    </a>
    <a href="/scooter-rental/admin/messages.php"  class="sidebar-link">💬 Messages</a>
    <a href="/scooter-rental/admin/stats.php"     class="sidebar-link">📈 Statistiques</a>
    <div class="sidebar-section-label" style="margin-top:20px;">Navigation</div>
    <a href="/scooter-rental/"          class="sidebar-link">🏠 Voir le site</a>
    <a href="/scooter-rental/logout.php" class="sidebar-link" style="color:var(--red,#FF4444);">🚪 Déconnexion</a>
  </div>
</aside>

<main class="main-content" style="margin-left:260px;">
  <div style="margin-bottom:24px;">
    <h1 class="page-title" style="margin-bottom:4px;">🎓 Cartes étudiants</h1>
    <p style="color:var(--text-3);font-size:.875rem;">Validez ou refusez les demandes de tarif étudiant</p>
  </div>

  <?php if ($success): ?><div class="alert alert-success alert-auto-dismiss" style="margin-bottom:20px;"><?= htmlspecialchars($success) ?></div><?php endif; ?>

  <!-- Stats -->
  <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:24px;">
    <div style="background:var(--card);border:1px solid rgba(255,184,0,.3);border-radius:12px;padding:16px;text-align:center;">
      <div style="font-size:1.8rem;font-weight:800;color:#FFB800;"><?= $counts['pending'] ?></div>
      <div style="font-size:.75rem;color:var(--text-3);text-transform:uppercase;margin-top:4px;">⏳ En attente</div>
    </div>
    <div style="background:var(--card);border:1px solid rgba(0,217,126,.3);border-radius:12px;padding:16px;text-align:center;">
      <div style="font-size:1.8rem;font-weight:800;color:#00D97E;"><?= $counts['approved'] ?></div>
      <div style="font-size:.75rem;color:var(--text-3);text-transform:uppercase;margin-top:4px;">✅ Approuvées</div>
    </div>
    <div style="background:var(--card);border:1px solid rgba(255,68,68,.3);border-radius:12px;padding:16px;text-align:center;">
      <div style="font-size:1.8rem;font-weight:800;color:#FF4444;"><?= $counts['rejected'] ?></div>
      <div style="font-size:.75rem;color:var(--text-3);text-transform:uppercase;margin-top:4px;">❌ Refusées</div>
    </div>
  </div>

  <!-- Filters -->
  <div style="display:flex;gap:8px;margin-bottom:20px;">
    <a href="?status=pending"  class="filter-btn yellow <?= $filterStatus==='pending'  ?'active':'' ?>">⏳ En attente (<?= $counts['pending'] ?>)</a>
    <a href="?status=approved" class="filter-btn <?= $filterStatus==='approved'?'active':'' ?>">✅ Approuvées (<?= $counts['approved'] ?>)</a>
    <a href="?status=rejected" class="filter-btn red <?= $filterStatus==='rejected'?'active':'' ?>">❌ Refusées (<?= $counts['rejected'] ?>)</a>
    <a href="?status=all"      class="filter-btn <?= $filterStatus==='all'     ?'active':'' ?>">Toutes</a>
  </div>

  <?php if (empty($cards)): ?>
  <div class="card" style="text-align:center;padding:60px;">
    <div style="font-size:3rem;margin-bottom:12px;">🎓</div>
    <p style="color:var(--text-3);">Aucune carte étudiant <?= $filterStatus !== 'all' ? "($filterStatus)" : '' ?>.</p>
  </div>
  <?php else: ?>
  <?php foreach ($cards as $card): ?>
  <div class="card-student <?= $card['status'] ?>">
    <div class="sc-header">
      <!-- Card image -->
      <?php if ($card['image_path']): ?>
      <img src="<?= htmlspecialchars($card['image_path']) ?>" class="sc-img" alt="Carte étudiant"
           onclick="document.getElementById('modal-<?= $card['id'] ?>').style.display='flex'" title="Voir en grand">
      <?php else: ?>
      <div class="sc-img-placeholder">📋</div>
      <?php endif; ?>

      <!-- User info -->
      <div style="flex:1;">
        <div style="font-weight:700;font-size:1rem;"><?= htmlspecialchars($card['user_name']) ?></div>
        <div style="font-size:.8rem;color:var(--text-3);"><?= htmlspecialchars($card['user_email']) ?></div>
        <?php if ($card['card_number']): ?>
        <div style="font-size:.8rem;color:var(--text-2);margin-top:3px;">N° carte : <code style="background:var(--surface-2);padding:1px 6px;border-radius:4px;"><?= htmlspecialchars($card['card_number']) ?></code></div>
        <?php endif; ?>
        <div style="font-size:.75rem;color:var(--text-3);margin-top:4px;">📅 Soumis : <?= date('d/m/Y H:i', strtotime($card['created_at'])) ?></div>
      </div>

      <!-- Status badge -->
      <div>
        <?php if ($card['status'] === 'pending'): ?>
        <span class="badge badge-yellow">⏳ En attente</span>
        <?php elseif ($card['status'] === 'approved'): ?>
        <span class="badge badge-green">✅ Approuvée</span>
        <?php else: ?>
        <span class="badge badge-red">❌ Refusée</span>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($card['admin_note']): ?>
    <div style="background:var(--surface);border-radius:8px;padding:10px;font-size:.8rem;color:var(--text-2);margin-bottom:12px;">
      📝 Note admin : <?= htmlspecialchars($card['admin_note']) ?>
    </div>
    <?php endif; ?>

    <?php if ($card['status'] === 'pending'): ?>
    <form method="POST" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
      <input type="hidden" name="card_id" value="<?= $card['id'] ?>">
      <div style="flex:1;min-width:200px;">
        <label style="font-size:.75rem;color:var(--text-3);display:block;margin-bottom:4px;">Note (optionnel)</label>
        <input type="text" name="note" class="form-control" placeholder="Raison du refus ou commentaire..." style="padding:8px 12px;">
      </div>
      <button type="submit" name="action" value="approved" class="btn btn-primary btn-sm">✅ Approuver</button>
      <button type="submit" name="action" value="rejected" class="btn btn-sm" style="background:rgba(255,68,68,.1);border-color:rgba(255,68,68,.3);color:#FF4444;"
              onclick="return confirm('Refuser cette carte ?')">❌ Refuser</button>
    </form>
    <?php endif; ?>

    <!-- Image modal -->
    <?php if ($card['image_path']): ?>
    <div id="modal-<?= $card['id'] ?>" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.85);z-index:9999;align-items:center;justify-content:center;" onclick="this.style.display='none'">
      <img src="<?= htmlspecialchars($card['image_path']) ?>" style="max-width:90vw;max-height:85vh;border-radius:12px;box-shadow:0 30px 80px rgba(0,0,0,.6);" alt="Carte étudiant">
    </div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>
</main>
</div>
<script src="/scooter-rental/assets/js/app.js"></script>
</body>
</html>
