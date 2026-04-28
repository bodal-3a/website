<?php
/**
 * ScootBladi — User Profile Page
 * Allows user to update personal info including CIN (required for contracts)
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$auth_instance->requireLogin();
$userId = $_SESSION['user_id'];
$success = $error = '';

// Check if CIN column exists
$hasCinCol = false;
$cinCheck = $conn->query("SHOW COLUMNS FROM `users` LIKE 'cin'");
if ($cinCheck && $cinCheck->num_rows > 0) $hasCinCol = true;

// Fetch current user
$user = $conn->query("SELECT * FROM users WHERE id = $userId")->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $cin     = trim($_POST['cin'] ?? '');

    if (empty($name)) {
        $error = 'Le nom complet est requis.';
    } else {
        if ($hasCinCol) {
            $stmt = $conn->prepare("UPDATE users SET name=?, phone=?, address=?, cin=? WHERE id=?");
            $stmt->bind_param('ssssi', $name, $phone, $address, $cin, $userId);
        } else {
            $stmt = $conn->prepare("UPDATE users SET name=?, phone=?, address=? WHERE id=?");
            $stmt->bind_param('sssi', $name, $phone, $address, $userId);
        }
        if ($stmt->execute()) {
            $success = '✅ Profil mis à jour avec succès !';
            $user['name']    = $name;
            $user['phone']   = $phone;
            $user['address'] = $address;
            if ($hasCinCol) $user['cin'] = $cin;
        } else {
            $error = '❌ Erreur lors de la mise à jour: ' . $conn->error;
        }
        $stmt->close();
    }
}

$pageTitle = 'Mon Profil — ScootBladi';
$basePath  = '/scooter-rental';
require_once __DIR__ . '/includes/header.php';
?>

<div class="app-layout" style="padding-top:var(--nav-h);">
<aside class="sidebar" style="position:fixed;top:var(--nav-h);height:calc(100vh - var(--nav-h));">
  <div class="sidebar-nav">
    <div class="sidebar-section-label">Mon espace</div>
    <a href="/scooter-rental/dashboard.php" class="sidebar-link">📊 Dashboard</a>
    <a href="/scooter-rental/scooters.php"  class="sidebar-link">🛴 Scooters</a>
    <a href="/scooter-rental/payments.php"  class="sidebar-link">💳 Paiements</a>
    <a href="/scooter-rental/documents.php" class="sidebar-link">📄 Documents</a>
    <a href="/scooter-rental/favorites.php" class="sidebar-link">❤️ Favoris</a>
    <div class="sidebar-section-label" style="margin-top:16px;">Compte</div>
    <a href="/scooter-rental/profile.php"  class="sidebar-link active">👤 Mon Profil</a>
    <a href="/scooter-rental/contact.php"  class="sidebar-link">💬 Support</a>
    <div style="padding:24px 12px 0;">
      <a href="/scooter-rental/logout.php" class="btn btn-danger btn-sm btn-full">🚪 Déconnexion</a>
    </div>
  </div>
</aside>

<main class="main-content" style="margin-left:260px;">
  <h1 class="page-title">👤 Mon Profil</h1>
  <p class="page-desc">Mettez à jour vos informations personnelles utilisées dans vos documents officiels.</p>

  <?php if ($success): ?>
  <div class="alert alert-success alert-auto-dismiss" style="margin-bottom:24px;"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
  <div class="alert alert-error alert-auto-dismiss" style="margin-bottom:24px;"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <?php if (!$hasCinCol): ?>
  <div style="background:rgba(255,184,0,.08);border:1px solid rgba(255,184,0,.3);border-radius:12px;padding:16px 20px;margin-bottom:24px;display:flex;gap:12px;align-items:flex-start;">
    <span style="font-size:1.4rem;">⚠️</span>
    <div>
      <strong>CIN non disponible</strong>
      <p style="font-size:.85rem;color:var(--text-2);margin-top:4px;">
        Exécutez d'abord 
        <a href="/scooter-rental/migrate_docs.php" style="color:#FFB800;font-weight:700;">migrate_docs.php</a>
        pour activer le champ CIN.
      </p>
    </div>
  </div>
  <?php endif; ?>

  <div style="display:grid;grid-template-columns:1fr 380px;gap:24px;align-items:start;">

    <!-- Profile Form -->
    <div class="card animate-in">
      <div class="card-header">
        <h2 class="card-title">✏️ Modifier mes informations</h2>
      </div>
      <div class="card-body" style="padding:28px;">
        <form method="POST">

          <!-- Name -->
          <div style="margin-bottom:20px;">
            <label style="display:block;font-size:.82rem;font-weight:600;color:var(--text-2);margin-bottom:8px;text-transform:uppercase;letter-spacing:.05em;">Nom complet *</label>
            <input type="text" name="name" value="<?= htmlspecialchars($user['name'] ?? '') ?>" required
              style="width:100%;background:var(--surface-2);border:1px solid var(--border);border-radius:10px;padding:12px 16px;color:var(--text);font-size:.95rem;outline:none;transition:border-color .2s;"
              onfocus="this.style.borderColor='var(--green)'" onblur="this.style.borderColor='var(--border)'">
          </div>

          <!-- Email (read-only) -->
          <div style="margin-bottom:20px;">
            <label style="display:block;font-size:.82rem;font-weight:600;color:var(--text-2);margin-bottom:8px;text-transform:uppercase;letter-spacing:.05em;">Email (non modifiable)</label>
            <input type="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" readonly disabled
              style="width:100%;background:var(--surface);border:1px solid var(--border);border-radius:10px;padding:12px 16px;color:var(--text-3);font-size:.95rem;cursor:not-allowed;opacity:.6;">
          </div>

          <!-- Phone -->
          <div style="margin-bottom:20px;">
            <label style="display:block;font-size:.82rem;font-weight:600;color:var(--text-2);margin-bottom:8px;text-transform:uppercase;letter-spacing:.05em;">📞 Téléphone</label>
            <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>"
              placeholder="+212 6XX-XXXXXX"
              style="width:100%;background:var(--surface-2);border:1px solid var(--border);border-radius:10px;padding:12px 16px;color:var(--text);font-size:.95rem;outline:none;transition:border-color .2s;"
              onfocus="this.style.borderColor='var(--green)'" onblur="this.style.borderColor='var(--border)'">
          </div>

          <!-- CIN -->
          <?php if ($hasCinCol): ?>
          <div style="margin-bottom:20px;">
            <label style="display:block;font-size:.82rem;font-weight:600;color:var(--text-2);margin-bottom:8px;text-transform:uppercase;letter-spacing:.05em;">🪪 CIN / Numéro de pièce d'identité</label>
            <input type="text" name="cin" value="<?= htmlspecialchars($user['cin'] ?? '') ?>"
              placeholder="AB123456"
              style="width:100%;background:var(--surface-2);border:1px solid var(--border);border-radius:10px;padding:12px 16px;color:var(--text);font-size:.95rem;outline:none;transition:border-color .2s;"
              onfocus="this.style.borderColor='var(--green)'" onblur="this.style.borderColor='var(--border)'">
            <p style="font-size:.78rem;color:var(--text-3);margin-top:6px;">Requis pour les contrats de location officiels.</p>
          </div>
          <?php else: ?>
          <input type="hidden" name="cin" value="">
          <?php endif; ?>

          <!-- Address -->
          <div style="margin-bottom:28px;">
            <label style="display:block;font-size:.82rem;font-weight:600;color:var(--text-2);margin-bottom:8px;text-transform:uppercase;letter-spacing:.05em;">📍 Adresse complète</label>
            <textarea name="address" rows="3" placeholder="Rue, Ville, Code Postal..."
              style="width:100%;background:var(--surface-2);border:1px solid var(--border);border-radius:10px;padding:12px 16px;color:var(--text);font-size:.95rem;outline:none;transition:border-color .2s;resize:vertical;"
              onfocus="this.style.borderColor='var(--green)'" onblur="this.style.borderColor='var(--border)'"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
          </div>

          <button type="submit" class="btn btn-primary btn-full">💾 Enregistrer les modifications</button>
        </form>
      </div>
    </div>

    <!-- Info Sidebar -->
    <div style="display:flex;flex-direction:column;gap:16px;">

      <!-- Avatar Card -->
      <div class="card animate-in">
        <div class="card-body" style="padding:28px;text-align:center;">
          <div style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,var(--green),#00b36b);display:flex;align-items:center;justify-content:center;font-size:2rem;margin:0 auto 16px;font-weight:800;color:#000;">
            <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
          </div>
          <div style="font-weight:700;font-size:1.1rem;margin-bottom:4px;"><?= htmlspecialchars($user['name'] ?? '') ?></div>
          <div style="color:var(--text-3);font-size:.85rem;"><?= htmlspecialchars($user['email'] ?? '') ?></div>
          <div style="margin-top:12px;">
            <span class="badge badge-green"><?= ($_SESSION['role'] ?? 'user') === 'admin' ? '🔧 Admin' : '👤 Client' ?></span>
          </div>
        </div>
      </div>

      <!-- Document Completeness -->
      <div class="card animate-in animate-delay-1">
        <div class="card-body" style="padding:20px;">
          <div style="font-size:.82rem;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.05em;margin-bottom:16px;">Complétude du profil</div>
          <?php
          $fields = [
            ['Nom', !empty($user['name'])],
            ['Email', !empty($user['email'])],
            ['Téléphone', !empty($user['phone'])],
            ['CIN', $hasCinCol && !empty($user['cin'])],
            ['Adresse', !empty($user['address'])],
          ];
          $done = count(array_filter($fields, fn($f) => $f[1]));
          $pct = intval(($done / count($fields)) * 100);
          ?>
          <div style="margin-bottom:12px;">
            <div style="display:flex;justify-content:space-between;font-size:.82rem;margin-bottom:6px;">
              <span style="color:var(--text-2);"><?= $done ?>/<?= count($fields) ?> champs</span>
              <span style="color:var(--green);font-weight:700;"><?= $pct ?>%</span>
            </div>
            <div style="background:var(--surface-2);border-radius:999px;height:8px;overflow:hidden;">
              <div style="background:var(--green);height:100%;width:<?= $pct ?>%;border-radius:999px;transition:width .5s;"></div>
            </div>
          </div>
          <?php foreach ($fields as [$label, $filled]): ?>
          <div style="display:flex;align-items:center;gap:8px;padding:6px 0;border-bottom:1px solid var(--border);font-size:.85rem;">
            <span style="color:<?= $filled ? 'var(--green)' : '#FF4444' ?>;"><?= $filled ? '✅' : '⬜' ?></span>
            <span style="color:<?= $filled ? 'var(--text)' : 'var(--text-3)' ?>;"><?= $label ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Quick Links -->
      <div class="card animate-in animate-delay-2">
        <div class="card-body" style="padding:20px;">
          <div style="font-size:.82rem;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.05em;margin-bottom:12px;">Accès rapide</div>
          <a href="/scooter-rental/documents.php" style="display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--border);color:var(--text);text-decoration:none;font-size:.875rem;transition:color .2s;" onmouseover="this.style.color='var(--green)'" onmouseout="this.style.color='var(--text)'">
            📄 Mes Documents →
          </a>
          <a href="/scooter-rental/payments.php" style="display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--border);color:var(--text);text-decoration:none;font-size:.875rem;transition:color .2s;" onmouseover="this.style.color='var(--green)'" onmouseout="this.style.color='var(--text)'">
            💳 Mes Paiements →
          </a>
          <a href="/scooter-rental/dashboard.php" style="display:flex;align-items:center;gap:10px;padding:10px 0;color:var(--text);text-decoration:none;font-size:.875rem;transition:color .2s;" onmouseover="this.style.color='var(--green)'" onmouseout="this.style.color='var(--text)'">
            📊 Dashboard →
          </a>
        </div>
      </div>
    </div>
  </div>
</main>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
