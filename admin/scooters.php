<?php
/**
 * ScootBladi — Admin Scooters CRUD
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$auth_instance->requireAdmin();

$action  = $_GET['action'] ?? 'list';
$scooterId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$success = $error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = $conn->real_escape_string(trim($_POST['name'] ?? ''));
    $model       = $conn->real_escape_string(trim($_POST['model'] ?? ''));
    $category    = in_array($_POST['category'] ?? '', ['kids','adult']) ? $_POST['category'] : 'adult';
    $priceHour   = (float)($_POST['price_per_hour'] ?? 0);
    $priceDay    = (float)($_POST['price_per_day'] ?? 0);
    $battery     = (int)($_POST['battery_level'] ?? 100);
    $status      = $conn->real_escape_string($_POST['status'] ?? 'Disponible');
    $speedMax    = (int)($_POST['speed_max'] ?? 25);
    $rangeKm     = (int)($_POST['range_km'] ?? 30);
    $imageUrl    = $conn->real_escape_string(trim($_POST['image_url'] ?? ''));
    $description = $conn->real_escape_string(trim($_POST['description'] ?? ''));

    if (isset($_POST['save_scooter'])) {
        if ($scooterId) {
            // Update
            $sql = "UPDATE scooters SET name='$name', model='$model', category='$category',
                    price_per_hour=$priceHour, price_per_day=$priceDay, battery_level=$battery,
                    status='$status', speed_max=$speedMax, range_km=$rangeKm,
                    image_url='$imageUrl', description='$description' WHERE id=$scooterId";
        } else {
            // Insert
            $sql = "INSERT INTO scooters (name,model,category,price_per_hour,price_per_day,battery_level,status,speed_max,range_km,image_url,description)
                    VALUES ('$name','$model','$category',$priceHour,$priceDay,$battery,'$status',$speedMax,$rangeKm,'$imageUrl','$description')";
        }
        if ($conn->query($sql)) {
            $success = $scooterId ? 'Scooter mis à jour !' : 'Scooter ajouté !';
            $action = 'list';
        } else {
            $error = 'Erreur: ' . $conn->error;
        }
    }
}

// Delete
if ($action === 'delete' && $scooterId) {
    $conn->query("DELETE FROM scooters WHERE id=$scooterId");
    $success = 'Scooter supprimé.';
    $action = 'list';
}

// Fetch scooter for edit
$editScooter = null;
if (($action === 'edit' || $action === 'add') && $scooterId) {
    $r = $conn->query("SELECT * FROM scooters WHERE id=$scooterId");
    if ($r) $editScooter = $r->fetch_assoc();
}

// Fetch all scooters for list
$scooters = [];
if ($action === 'list') {
    $r = $conn->query("SELECT * FROM scooters ORDER BY created_at DESC");
    if ($r) while ($row = $r->fetch_assoc()) $scooters[] = $row;
}

$pageTitle = 'Gestion Scooters — Admin ScootBladi';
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
    <a href="/scooter-rental/admin/scooters.php" class="sidebar-link active">🛴 Scooters</a>
    <a href="/scooter-rental/admin/users.php" class="sidebar-link">👥 Utilisateurs</a>
    <a href="/scooter-rental/admin/stats.php" class="sidebar-link">📈 Statistiques</a>
    <a href="/scooter-rental/admin/messages.php" class="sidebar-link">💬 Messages</a>
    <div class="sidebar-section-label" style="margin-top:16px;">Navigation</div>
    <a href="/scooter-rental/" class="sidebar-link">🏠 Site public</a>
    <a href="/scooter-rental/logout.php" class="sidebar-link" style="color:var(--red);">🚪 Déconnexion</a>
  </div>
</aside>

<main class="main-content" style="margin-left:260px;">

  <?php if ($success): ?>
    <div class="alert alert-success alert-auto-dismiss"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <?php if ($action === 'list'): ?>
  <!-- ========== SCOOTER LIST ========== -->
  <div class="flex-between mb-32">
    <div>
      <h1 class="page-title">🛴 Gestion des Scooters</h1>
      <p class="page-desc"><?= count($scooters) ?> scooters dans la flotte</p>
    </div>
    <a href="?action=add" class="btn btn-primary">+ Ajouter un scooter</a>
  </div>

  <div class="card animate-in">
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Photo</th>
            <th>Nom / Modèle</th>
            <th>Catégorie</th>
            <th>Prix/h</th>
            <th>Prix/j</th>
            <th>Batterie</th>
            <th>Vitesse</th>
            <th>Locations</th>
            <th>Statut</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($scooters as $s):
            $sc = ['Disponible'=>'badge-green','Louée'=>'badge-blue','En maintenance'=>'badge-yellow','Endommagée'=>'badge-red'];
            $sc = $sc[$s['status']] ?? 'badge-gray';
            $imgSrc = !empty($s['image_url']) ? $s['image_url'] : '';
          ?>
          <tr>
            <td>
              <?php if ($imgSrc): ?>
              <img src="<?= htmlspecialchars($imgSrc) ?>" style="width:48px;height:38px;object-fit:contain;background:var(--surface);border-radius:6px;padding:4px;">
              <?php else: ?>
              <div style="width:48px;height:38px;background:var(--surface);border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:20px;">🛴</div>
              <?php endif; ?>
            </td>
            <td>
              <div style="font-weight:600;"><?= htmlspecialchars($s['name']) ?></div>
              <div style="font-size:.75rem;color:var(--text-3);"><?= htmlspecialchars($s['model'] ?? '') ?></div>
            </td>
            <td>
              <span class="badge <?= $s['category']==='kids' ? 'badge-kids' : 'badge-adult' ?>">
                <?= $s['category']==='kids' ? '👶 Enfant' : '👨 Adulte' ?>
              </span>
            </td>
            <td style="color:var(--green);font-weight:700;"><?= number_format($s['price_per_hour'],2) ?> DH</td>
            <td style="color:var(--text-2);"><?= !empty($s['price_per_day']) ? number_format($s['price_per_day'],2).' DH' : '—' ?></td>
            <td>
              <div style="display:flex;align-items:center;gap:6px;">
                <div class="battery-bar" style="width:50px;">
                  <?php $bc = $s['battery_level']>=60?'high':($s['battery_level']>=30?'medium':'low'); ?>
                  <div class="battery-fill <?= $bc ?>" style="width:<?= $s['battery_level'] ?>%"></div>
                </div>
                <span style="font-size:.75rem;color:var(--text-3);"><?= $s['battery_level'] ?>%</span>
              </div>
            </td>
            <td style="font-size:.85rem;"><?= $s['speed_max'] ?? '—' ?> km/h</td>
            <td style="font-size:.85rem;text-align:center;"><?= $s['rental_count'] ?? 0 ?></td>
            <td><span class="badge <?= $sc ?>"><?= htmlspecialchars($s['status']) ?></span></td>
            <td>
              <div style="display:flex;gap:6px;">
                <a href="?action=edit&id=<?= $s['id'] ?>" class="btn btn-outline btn-sm">✏️</a>
                <a href="?action=delete&id=<?= $s['id'] ?>"
                   class="btn btn-danger btn-sm"
                   data-confirm="Supprimer définitivement <?= htmlspecialchars($s['name']) ?> ? Toutes ses locations seront supprimées.">🗑️</a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php else: // ========== ADD / EDIT FORM ========== ?>
  <div style="margin-bottom:24px;">
    <a href="?action=list" class="btn btn-ghost btn-sm">← Retour à la liste</a>
  </div>
  <h1 class="page-title"><?= $editScooter ? '✏️ Modifier' : '➕ Ajouter' ?> un scooter</h1>
  <p class="page-desc" style="margin-bottom:32px;">Remplissez les informations du scooter.</p>

  <div class="card animate-in" style="max-width:800px;">
    <div class="card-body">
      <form method="POST" action="?action=<?= $editScooter?'edit':'add' ?>&id=<?= $scooterId ?>">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Nom du scooter *</label>
            <input type="text" name="name" class="form-control" required
                   value="<?= htmlspecialchars($editScooter['name'] ?? '') ?>" placeholder="ScootBladi X Pro">
          </div>
          <div class="form-group">
            <label class="form-label">Modèle</label>
            <input type="text" name="model" class="form-control"
                   value="<?= htmlspecialchars($editScooter['model'] ?? '') ?>" placeholder="X-Pro V2">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Catégorie *</label>
            <select name="category" class="form-control">
              <option value="adult" <?= ($editScooter['category'] ?? 'adult')==='adult' ? 'selected' : '' ?>>👨 Adultes</option>
              <option value="kids"  <?= ($editScooter['category'] ?? '')==='kids' ? 'selected' : '' ?>>👶 Enfants (6-14 ans)</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Statut</label>
            <select name="status" class="form-control">
              <?php
              $statuses = ['Disponible','Louée','En maintenance','Endommagée'];
              foreach ($statuses as $st):
              ?>
              <option value="<?= $st ?>" <?= ($editScooter['status'] ?? 'Disponible')===$st ? 'selected' : '' ?>><?= $st ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Prix / heure (DH) *</label>
            <input type="number" name="price_per_hour" class="form-control" step="0.01" min="0" required
                   value="<?= $editScooter['price_per_hour'] ?? '' ?>" placeholder="20, 35 ou 55">
            <div class="form-hint">Enfants: 20 DH/h &nbsp;·&nbsp; Adultes Standard: 35 DH/h &nbsp;·&nbsp; Adultes Premium: 55 DH/h</div>
          </div>
          <div class="form-group">
            <label class="form-label">Prix / jour (DH)</label>
            <input type="number" name="price_per_day" class="form-control" step="0.01" min="0"
                   value="<?= $editScooter['price_per_day'] ?? '' ?>" placeholder="150, 250 ou 400">
            <div class="form-hint">Enfants: 150 DH/j &nbsp;·&nbsp; Standard: 250 DH/j &nbsp;·&nbsp; Premium: 400 DH/j</div>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Vitesse max (km/h)</label>
            <input type="number" name="speed_max" class="form-control" min="0" max="80"
                   value="<?= $editScooter['speed_max'] ?? 25 ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Autonomie (km)</label>
            <input type="number" name="range_km" class="form-control" min="0"
                   value="<?= $editScooter['range_km'] ?? 30 ?>">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Niveau batterie (%)</label>
          <input type="range" name="battery_level" min="0" max="100" value="<?= $editScooter['battery_level'] ?? 100 ?>"
                 class="range-slider" oninput="document.getElementById('battVal').textContent=this.value+'%'">
          <div style="font-size:.85rem;color:var(--green);margin-top:4px;" id="battVal"><?= $editScooter['battery_level'] ?? 100 ?>%</div>
        </div>

        <div class="form-group">
          <label class="form-label">URL de l'image</label>
          <input type="text" name="image_url" class="form-control"
                 value="<?= htmlspecialchars($editScooter['image_url'] ?? '') ?>"
                 placeholder="/scooter-rental/assets/images/scooter_adult.png">
          <div class="form-hint">Utilisez un chemin relatif ou une URL absolue.</div>
        </div>

        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($editScooter['description'] ?? '') ?></textarea>
        </div>

        <div style="display:flex;gap:12px;">
          <button type="submit" name="save_scooter" class="btn btn-primary">
            <?= $editScooter ? '💾 Sauvegarder' : '➕ Ajouter le scooter' ?>
          </button>
          <a href="?action=list" class="btn btn-ghost">Annuler</a>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>

</main>
</div>
<script src="/scooter-rental/assets/js/app.js"></script>
</body>
</html>
