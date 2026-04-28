<?php
/**
 * ScootBladi — Admin Pricing & Promotions Management
 * URL: /scooter-rental/admin/pricing.php
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
$auth_instance->requireAdmin();

$success = ''; $error = '';

// ── Update price ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_price'])) {
    $key   = $conn->real_escape_string($_POST['type_key'] ?? '');
    $price = (float)$_POST['price'];
    if ($price > 0 && $key) {
        $conn->query("UPDATE pricing SET price=$price WHERE type_key='$key'");
        $_SESSION['flash_success'] = "✅ Tarif mis à jour.";
    }
    header('Location: /scooter-rental/admin/pricing.php'); exit;
}

// ── Add promotion ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_promo'])) {
    $code    = strtoupper($conn->real_escape_string($_POST['code'] ?? ''));
    $label   = $conn->real_escape_string($_POST['label'] ?? '');
    $pct     = (float)($_POST['discount_pct'] ?? 0);
    $fixed   = (float)($_POST['discount_fixed'] ?? 0);
    $applies = in_array($_POST['applies_to']??'', ['all','adult','kid','student']) ? $_POST['applies_to'] : 'all';
    $until   = !empty($_POST['valid_until']) ? "'{$_POST['valid_until']}'" : 'NULL';
    $maxU    = (int)($_POST['max_uses'] ?? 0);
    if ($code && $label && ($pct > 0 || $fixed > 0)) {
        $conn->query("INSERT INTO promotions (code,label,discount_pct,discount_fixed,applies_to,valid_until,max_uses,is_active)
                      VALUES ('$code','$label',$pct,$fixed,'$applies',$until,$maxU,1)");
        $_SESSION['flash_success'] = "✅ Promotion $code créée.";
    } else $error = 'Code, libellé et réduction requis.';
    header('Location: /scooter-rental/admin/pricing.php'); exit;
}

// ── Toggle promo ──
if (isset($_GET['toggle_promo'])) {
    $id = (int)$_GET['toggle_promo'];
    $conn->query("UPDATE promotions SET is_active = 1-is_active WHERE id=$id");
    header('Location: /scooter-rental/admin/pricing.php'); exit;
}

// ── Delete promo ──
if (isset($_GET['del_promo'])) {
    $id = (int)$_GET['del_promo'];
    $conn->query("DELETE FROM promotions WHERE id=$id");
    header('Location: /scooter-rental/admin/pricing.php'); exit;
}

// Flash
if (!empty($_SESSION['flash_success'])) { $success = $_SESSION['flash_success']; unset($_SESSION['flash_success']); }

// Load pricing
$pricing = [];
$pr = $conn->query("SELECT * FROM pricing ORDER BY id");
if ($pr) while ($row = $pr->fetch_assoc()) $pricing[] = $row;

// Load promotions
$promos = [];
$pr2 = $conn->query("SELECT * FROM promotions ORDER BY created_at DESC");
if ($pr2) while ($row = $pr2->fetch_assoc()) $promos[] = $row;

// Pending student cards
$pendingSC = 0;
$t = $conn->query("SHOW TABLES LIKE 'student_cards'");
if ($t && $t->num_rows > 0) {
    $pendingSC = (int)$conn->query("SELECT COUNT(*) as c FROM student_cards WHERE status='pending'")->fetch_assoc()['c'];
}

$pageTitle = 'Tarifs & Promotions — Admin ScootBladi';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= $pageTitle ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/scooter-rental/assets/css/style.css">
  <style>
    .price-card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:22px;transition:transform .2s,box-shadow .2s}
    .price-card:hover{transform:translateY(-2px);box-shadow:0 12px 40px rgba(0,0,0,.3)}
    .price-card-icon{font-size:2.2rem;margin-bottom:10px}
    .price-card-label{font-size:.72rem;text-transform:uppercase;letter-spacing:.07em;color:var(--text-3);font-weight:700;margin-bottom:6px}
    .price-val-input{background:var(--surface-2);border:2px solid var(--border);color:var(--text);font-family:var(--font-head);font-size:1.6rem;font-weight:700;width:120px;padding:6px 12px;border-radius:8px;outline:none;text-align:center;transition:border-color .2s}
    .price-val-input:focus{border-color:var(--green)}
    .price-unit{font-size:.8rem;color:var(--text-3);margin-top:4px}
    .promo-row{display:flex;align-items:center;gap:10px;padding:12px 0;border-bottom:1px solid var(--border);flex-wrap:wrap}
    .promo-row:last-child{border-bottom:none}
    .badge-promo{font-size:.72rem;font-weight:700;padding:3px 9px;border-radius:100px}
    .badge-active{background:rgba(0,217,126,.12);color:#00D97E;border:1px solid rgba(0,217,126,.3)}
    .badge-inactive{background:rgba(255,68,68,.1);color:#FF4444;border:1px solid rgba(255,68,68,.3)}
    .action-btn{padding:5px 12px;border-radius:7px;font-size:.75rem;font-weight:600;cursor:pointer;border:1px solid;background:transparent;transition:all .15s;text-decoration:none}
    .btn-toggle-on{color:#FFB800;border-color:rgba(255,184,0,.35)}.btn-toggle-on:hover{background:rgba(255,184,0,.12)}
    .btn-toggle-off{color:#00D97E;border-color:rgba(0,217,126,.35)}.btn-toggle-off:hover{background:rgba(0,217,126,.12)}
    .btn-del{color:#FF4444;border-color:rgba(255,68,68,.3)}.btn-del:hover{background:rgba(255,68,68,.12)}
    .form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px}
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
    <a href="/scooter-rental/admin/pricing.php"   class="sidebar-link active">🏷️ Tarifs & Promos</a>
    <a href="/scooter-rental/admin/students.php"  class="sidebar-link">
      🎓 Cartes étudiant
      <?php if ($pendingSC > 0): ?><span class="badge badge-yellow" style="margin-left:auto;padding:2px 8px;"><?= $pendingSC ?></span><?php endif; ?>
    </a>
    <a href="/scooter-rental/admin/messages.php"  class="sidebar-link">💬 Messages</a>
    <a href="/scooter-rental/admin/stats.php"     class="sidebar-link">📈 Statistiques</a>
    <div class="sidebar-section-label" style="margin-top:20px;">Navigation</div>
    <a href="/scooter-rental/"          class="sidebar-link">🏠 Voir le site</a>
    <a href="/scooter-rental/logout.php" class="sidebar-link" style="color:var(--red,#FF4444);">🚪 Déconnexion</a>
  </div>
</aside>

<main class="main-content" style="margin-left:260px;">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:28px;flex-wrap:wrap;gap:12px;">
    <div>
      <h1 class="page-title" style="margin-bottom:4px;">🏷️ Tarifs & Promotions</h1>
      <p style="color:var(--text-3);font-size:.875rem;">Gérez les prix et les codes promotionnels</p>
    </div>
    <a href="/scooter-rental/admin/students.php" class="btn btn-outline btn-sm">
      🎓 Cartes étudiant<?= $pendingSC > 0 ? " ($pendingSC)" : '' ?>
    </a>
  </div>

  <?php if ($success): ?><div class="alert alert-success alert-auto-dismiss" style="margin-bottom:20px;"><?= htmlspecialchars($success) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-error" style="margin-bottom:20px;"><?= htmlspecialchars($error) ?></div><?php endif; ?>

  <!-- ── PRICING CARDS ── -->
  <div class="card animate-in" style="margin-bottom:28px;">
    <div class="card-header">
      <h2 class="card-title">💰 Grille tarifaire</h2>
      <span style="font-size:.8rem;color:var(--text-3);">Modifiez et sauvegardez chaque tarif indépendamment</span>
    </div>
    <div class="card-body">
      <?php
      $icons = ['adult_hour'=>['👨⏱','Adulte — Par heure','var(--green)'],
                'adult_day' =>['👨📅','Adulte — Par jour','var(--green)'],
                'kid_hour'  =>['👶⏱','Enfant — Par heure','#4A9EFF'],
                'kid_day'   =>['👶📅','Enfant — Par jour','#4A9EFF'],
                'student_hour'=>['🎓⏱','Étudiant — Par heure','#a855f7']];
      ?>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;">
        <?php foreach ($pricing as $p):
          [$icon,$lbl,$color] = $icons[$p['type_key']] ?? ['💰',$p['label'],'var(--green)'];
          $unit = str_contains($p['type_key'],'_day') ? '/jour' : '/heure';
        ?>
        <div class="price-card">
          <form method="POST">
            <input type="hidden" name="type_key" value="<?= $p['type_key'] ?>">
            <div class="price-card-icon"><?= $icon ?></div>
            <div class="price-card-label"><?= $lbl ?></div>
            <div style="display:flex;align-items:center;gap:6px;margin-bottom:8px;">
              <input type="number" name="price" value="<?= $p['price'] ?>" class="price-val-input" step="0.5" min="1" style="border-color:<?= $color ?>22">
              <span style="color:var(--text-3);font-size:.9rem;">DH</span>
            </div>
            <div class="price-unit"><?= $unit ?></div>
            <button type="submit" name="update_price" class="btn btn-primary btn-sm btn-full" style="margin-top:12px;background:<?= $color ?>;border-color:<?= $color ?>;">
              💾 Sauvegarder
            </button>
          </form>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- ── PROMOTIONS ── -->
  <div class="card animate-in" style="margin-bottom:28px;">
    <div class="card-header">
      <h2 class="card-title">🎟️ Promotions actives</h2>
    </div>
    <div class="card-body" style="padding-top:8px;">
      <?php if (empty($promos)): ?>
      <p style="color:var(--text-3);text-align:center;padding:30px;">Aucune promotion. Créez-en une ci-dessous.</p>
      <?php else: ?>
      <?php foreach ($promos as $pr): ?>
      <div class="promo-row">
        <code style="background:var(--surface-2);padding:4px 10px;border-radius:6px;font-size:.85rem;font-weight:700;color:var(--green);border:1px solid var(--border);"><?= htmlspecialchars($pr['code']) ?></code>
        <div style="flex:1;">
          <div style="font-weight:600;font-size:.9rem;"><?= htmlspecialchars($pr['label']) ?></div>
          <div style="font-size:.75rem;color:var(--text-3);">
            <?= $pr['discount_pct'] > 0 ? '-'.$pr['discount_pct'].'%' : '' ?>
            <?= $pr['discount_fixed'] > 0 ? ' -'.$pr['discount_fixed'].' DH' : '' ?>
            · Cible : <?= ucfirst($pr['applies_to']) ?>
            <?= $pr['valid_until'] ? ' · Expire: '.$pr['valid_until'] : '' ?>
            <?= $pr['max_uses'] > 0 ? " · {$pr['uses_count']}/{$pr['max_uses']} utilisations" : ' · Illimité' ?>
          </div>
        </div>
        <span class="badge-promo <?= $pr['is_active'] ? 'badge-active' : 'badge-inactive' ?>"><?= $pr['is_active'] ? 'Actif' : 'Inactif' ?></span>
        <a href="?toggle_promo=<?= $pr['id'] ?>" class="action-btn <?= $pr['is_active'] ? 'btn-toggle-on' : 'btn-toggle-off' ?>"><?= $pr['is_active'] ? '⏸ Désactiver' : '▶ Activer' ?></a>
        <a href="?del_promo=<?= $pr['id'] ?>" class="action-btn btn-del" onclick="return confirm('Supprimer cette promotion ?')">🗑 Supprimer</a>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- ── CREATE PROMO ── -->
  <div class="card animate-in">
    <div class="card-header"><h2 class="card-title">➕ Créer une promotion</h2></div>
    <div class="card-body">
      <form method="POST">
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Code *</label>
            <input type="text" name="code" class="form-control" placeholder="EX: SUMMER20" maxlength="30" style="text-transform:uppercase;" required>
          </div>
          <div class="form-group">
            <label class="form-label">Libellé *</label>
            <input type="text" name="label" class="form-control" placeholder="☀️ Offre été -20%" required>
          </div>
          <div class="form-group">
            <label class="form-label">Réduction % *</label>
            <input type="number" name="discount_pct" class="form-control" placeholder="Ex: 20" step="0.5" min="0" max="100" value="0">
          </div>
          <div class="form-group">
            <label class="form-label">Réduction fixe (DH)</label>
            <input type="number" name="discount_fixed" class="form-control" placeholder="Ex: 10" step="0.5" min="0" value="0">
          </div>
          <div class="form-group">
            <label class="form-label">S'applique à</label>
            <select name="applies_to" class="form-control">
              <option value="all">Tout le monde</option>
              <option value="adult">Adultes seulement</option>
              <option value="kid">Enfants seulement</option>
              <option value="student">Étudiants seulement</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Expire le</label>
            <input type="date" name="valid_until" class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label">Nb. utilisations max (0=illimité)</label>
            <input type="number" name="max_uses" class="form-control" value="0" min="0">
          </div>
        </div>
        <div style="margin-top:16px;">
          <button type="submit" name="add_promo" class="btn btn-primary">🎟️ Créer la promotion</button>
        </div>
      </form>
    </div>
  </div>
</main>
</div>
<script src="/scooter-rental/assets/js/app.js"></script>
</body>
</html>
