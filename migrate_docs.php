<?php
/**
 * ScootBladi — Migration Docs v2
 * Ajoute toutes les colonnes manquantes : cin, transaction_id, price_per_day, etc.
 * Run at: http://localhost/scooter-rental/migrate_docs.php
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);
$host = 'localhost'; $user = 'root'; $pass = ''; $db = 'scooter_rental';
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die('❌ ' . $conn->connect_error);
$conn->set_charset('utf8mb4');

$steps = [];

function addCol($conn, $table, $col, $def, &$steps) {
    $c = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$col'");
    if ($c && $c->num_rows === 0) {
        if ($conn->query("ALTER TABLE `$table` ADD COLUMN `$col` $def"))
            $steps[] = ['ok',  "✅ Ajouté `$col` → `$table`"];
        else
            $steps[] = ['err', "❌ Erreur `$col`: " . $conn->error];
    } else {
        $steps[] = ['ok', "⏭️ `$col` déjà présent dans `$table`"];
    }
}

// ── users ──
addCol($conn, 'users', 'cin',        "VARCHAR(20) DEFAULT NULL AFTER `phone`",     $steps);
addCol($conn, 'users', 'is_active',  "TINYINT(1) DEFAULT 1 AFTER `role`",          $steps);

// ── payments ──
addCol($conn, 'payments', 'transaction_id', "VARCHAR(64) DEFAULT NULL",              $steps);
addCol($conn, 'payments', 'payment_method', "ENUM('cash','card','pending') DEFAULT 'card'", $steps);

// ── rentals ──
addCol($conn, 'rentals', 'payment_confirmed', "TINYINT(1) DEFAULT 0",               $steps);
addCol($conn, 'rentals', 'payment_method',    "ENUM('cash','card','pending') DEFAULT 'pending'", $steps);

// ── scooters ──
addCol($conn, 'scooters', 'price_per_day', "DECIMAL(10,2) DEFAULT NULL AFTER `price_per_hour`", $steps);
addCol($conn, 'scooters', 'category',      "ENUM('kids','adult') NOT NULL DEFAULT 'adult'",      $steps);
addCol($conn, 'scooters', 'image_url',     "VARCHAR(255) DEFAULT NULL",              $steps);
addCol($conn, 'scooters', 'speed_max',     "INT DEFAULT 25",                         $steps);
addCol($conn, 'scooters', 'range_km',      "INT DEFAULT 30",                         $steps);
addCol($conn, 'scooters', 'weight_kg',     "DECIMAL(5,2) DEFAULT 12.5",              $steps);
addCol($conn, 'scooters', 'rental_count',  "INT DEFAULT 0",                          $steps);
addCol($conn, 'scooters', 'description',   "TEXT DEFAULT NULL",                      $steps);

// Fix payments status ENUM if needed
$conn->query("ALTER TABLE `payments` MODIFY COLUMN `status` ENUM('Payé','Non payé','En attente','Remboursé') DEFAULT 'Non payé'");
$steps[] = ['ok', '✅ payments.status ENUM vérifié'];

$conn->close();
$hasErr = array_filter($steps, fn($s) => $s[0] === 'err');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Migration Docs v2 — ScootBladi</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:#080808;color:#fff;padding:40px 24px;min-height:100vh}
.wrap{max-width:680px;margin:0 auto}
h1{color:#00D97E;font-size:1.8rem;margin-bottom:6px}
.sub{color:#555;margin-bottom:28px;font-size:.85rem}
.step{padding:10px 16px;border-radius:8px;margin-bottom:6px;font-size:.875rem}
.ok{background:#00D97E10;color:#00D97E;border:1px solid #00D97E22}
.err{background:#FF444410;color:#FF4444;border:1px solid #FF444422}
.done{background:#00D97E08;border:2px solid #00D97E44;border-radius:12px;padding:24px;margin-top:24px}
.links{display:flex;gap:16px;flex-wrap:wrap;margin-top:16px}
a{color:#00D97E;font-weight:600}
</style>
</head>
<body>
<div class="wrap">
  <h1>🛴 Migration Docs v2</h1>
  <p class="sub">Ajoute les colonnes manquantes : cin, transaction_id, price_per_day, category, etc.</p>
  <?php foreach ($steps as $s): ?>
  <div class="step <?= $s[0] ?>"><?= htmlspecialchars($s[1]) ?></div>
  <?php endforeach; ?>
  <?php if (empty($hasErr)): ?>
  <div class="done">
    <p>✅ <strong>Migration terminée avec succès !</strong></p>
    <div class="links">
      <a href="/scooter-rental/profile.php">→ Mon Profil</a>
      <a href="/scooter-rental/documents.php">→ Documents</a>
      <a href="/scooter-rental/login.php">→ Connexion</a>
    </div>
    <p style="color:#444;font-size:.8rem;margin-top:16px;">⚠️ Supprimez ce fichier après utilisation.</p>
  </div>
  <?php else: ?>
  <div style="background:#FF444410;border:1px solid #FF444422;border-radius:12px;padding:20px;margin-top:20px;">
    <strong style="color:#FF4444;">⚠️ Erreurs détectées</strong>
    <p style="color:#aaa;margin-top:8px;font-size:.85rem;">Vérifiez que MySQL est démarré dans XAMPP.</p>
  </div>
  <?php endif; ?>
</div>
</body>
</html>
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Migration Documents — ScootBladi</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:#080808;color:#fff;padding:40px 24px;min-height:100vh}
.wrap{max-width:600px;margin:0 auto}
h1{color:#00D97E;font-size:1.8rem;margin-bottom:24px}
.step{padding:12px 16px;border-radius:8px;margin-bottom:8px;font-size:.9rem}
.ok{background:#00D97E10;color:#00D97E;border:1px solid #00D97E22}
.err{background:#FF444410;color:#FF4444;border:1px solid #FF444422}
.done{background:#00D97E0A;border:2px solid #00D97E44;border-radius:12px;padding:24px;margin-top:24px}
a{color:#00D97E;font-weight:600}
</style>
</head>
<body>
<div class="wrap">
  <h1>🛴 Migration Documents</h1>
  <?php foreach ($steps as $s): ?>
  <div class="step <?= $s[0] ?>"><?= htmlspecialchars($s[1]) ?></div>
  <?php endforeach; ?>
  <div class="done">
    <p>✅ Migration terminée. <a href="/scooter-rental/profile.php">→ Mettre à jour votre CIN</a> · <a href="/scooter-rental/documents.php">→ Documents</a></p>
    <p style="color:#555;font-size:.8rem;margin-top:12px;">⚠️ Supprimez ce fichier après utilisation.</p>
  </div>
</div>
</body>
</html>
