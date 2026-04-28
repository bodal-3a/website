<?php
/**
 * ScootBladi Database Migration Script
 * Run once at: http://localhost/scooter-rental/migrate.php
 * Compatible with MySQL 5.7+ / MariaDB
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Prevent mysqli from throwing exceptions - handle errors manually
mysqli_report(MYSQLI_REPORT_OFF);

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'scooter_rental';

// Create DB if not exists, then connect
$tmp = new mysqli($host, $user, $pass);
if (!$tmp->connect_error) {
    $tmp->query("CREATE DATABASE IF NOT EXISTS `scooter_rental` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $tmp->close();
}

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("<pre>Connection failed (is XAMPP MySQL running?): " . $conn->connect_error . "</pre>");
$conn->set_charset('utf8mb4');


$steps = [];

// Helper: add column only if it doesn't exist
function addColumnIfNotExists($conn, $table, $column, $definition) {
    $check = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    if ($check && $check->num_rows === 0) {
        $sql = "ALTER TABLE `$table` ADD COLUMN `$column` $definition";
        if ($conn->query($sql)) {
            return ['ok', "✅ Added column `$column` to `$table`"];
        } else {
            return ['err', "❌ Failed adding `$column`: " . $conn->error];
        }
    }
    return ['ok', "⏭️ Column `$column` already exists in `$table`"];
}

$conn->query("SET FOREIGN_KEY_CHECKS=0");
$conn->query("SET UNIQUE_CHECKS=0");

// ---- NUCLEAR RESET: Drop & recreate the database ----
// This is the only reliable fix for errno 150 stale FK entries
$conn->query("DROP TABLE IF EXISTS payments");
$conn->query("DROP TABLE IF EXISTS rentals");
$conn->query("DROP TABLE IF EXISTS favorites");
$conn->query("DROP TABLE IF EXISTS messages");
$conn->query("DROP TABLE IF EXISTS scooters");
$conn->query("DROP TABLE IF EXISTS users");
$steps[] = ['ok', "✅ All old tables dropped"];

// Close and recreate the DB fresh
$conn->close();
// Reconnect to mysql root (no DB) and drop+recreate
$admin = new mysqli($host, $user, $pass);
if (!$admin->connect_error) {
    $admin->query("DROP DATABASE IF EXISTS `scooter_rental`");
    $admin->query("CREATE DATABASE `scooter_rental` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $admin->close();
    $steps[] = ['ok', "✅ Database scooter_rental recreated fresh"];
} else {
    $steps[] = ['warn', "⚠️ Could not recreate DB: " . $admin->connect_error];
}

// Reconnect to the fresh database
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    echo "<pre style='color:red'>❌ Reconnect failed: " . $conn->connect_error . "</pre>";
    exit();
}
$conn->set_charset('utf8mb4');
$steps[] = ['ok', "✅ Reconnected to fresh database"];

// ---- CREATE TABLE scooters (no FK) ----


// ---- CREATE scooters ----
$sql = "CREATE TABLE scooters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    model VARCHAR(100),
    price_per_hour DECIMAL(10,2) NOT NULL,
    price_per_day DECIMAL(10,2) DEFAULT NULL,
    battery_level INT DEFAULT 100,
    status ENUM('Disponible','Louée','En maintenance','Endommagée') DEFAULT 'Disponible',
    category ENUM('kids','adult') NOT NULL DEFAULT 'adult',
    image_url VARCHAR(255) DEFAULT NULL,
    speed_max INT DEFAULT 25,
    range_km INT DEFAULT 30,
    weight_kg DECIMAL(5,2) DEFAULT 12.5,
    rental_count INT DEFAULT 0,
    description TEXT DEFAULT NULL,
    gps_location VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if ($conn->query($sql)) {
    $steps[] = ['ok', "✅ Table 'scooters' built with full ScootBladi schema"];
} else {
    $steps[] = ['err', "❌ scooters: " . $conn->error];
}

// ---- CREATE users (if not exists) ----
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    role ENUM('user','admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
$conn->query($sql);
addColumnIfNotExists($conn, 'users', 'address', 'TEXT DEFAULT NULL');
$steps[] = ['ok', "✅ Table 'users' ready"];

// ---- CREATE rentals ----
$sql = "CREATE TABLE rentals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    scooter_id INT NOT NULL,
    start_date DATETIME NOT NULL,
    end_date DATETIME,
    status ENUM('En cours','Terminé','Annulé') DEFAULT 'En cours',
    total_price DECIMAL(10,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if ($conn->query($sql)) {
    $steps[] = ['ok', "✅ Table 'rentals' ready"];
} else {
    $steps[] = ['err', "❌ rentals: " . $conn->error];
}

// ---- CREATE payments ----
$sql = "CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    rental_id INT,
    amount DECIMAL(10,2) NOT NULL,
    status ENUM('Payé','Non payé','Remboursé') DEFAULT 'Non payé',
    payment_date DATETIME,
    payment_method VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if ($conn->query($sql)) {
    $steps[] = ['ok', "✅ Table 'payments' ready"];
} else {
    $steps[] = ['err', "❌ payments: " . $conn->error];
}

// ---- CREATE messages ----
$sql = "CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    subject VARCHAR(200) DEFAULT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if ($conn->query($sql)) {
    $steps[] = ['ok', "✅ Table 'messages' ready"];
} else {
    $steps[] = ['err', "❌ messages: " . $conn->error];
}

// ---- CREATE favorites ----
$sql = "CREATE TABLE favorites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    scooter_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_favorite (user_id, scooter_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if ($conn->query($sql)) {
    $steps[] = ['ok', "✅ Table 'favorites' ready"];
} else {
    $steps[] = ['err', "❌ favorites: " . $conn->error];
}

$conn->query("SET FOREIGN_KEY_CHECKS=1");



$scooters = [
    // Adults Premium (55 DH/h)
    ['ScootBladi Speed',   'Speed R3',   55.00, 400.00, 100, 'Disponible', 'adult', '/scooter-rental/assets/images/scooter_adult.png',  50, 60, 'Trottinette premium haute performance, suspension avancée.', 15.0, 215],
    ['ScootBladi X Pro',   'X-Pro V2',   55.00, 400.00, 100, 'Disponible', 'adult', '/scooter-rental/assets/images/scooter_adult.png',  50, 45, 'Modèle premium avec GPS intégré et autonomie maximale.', 13.5, 142],
    // Adults Standard (35 DH/h)
    ['ScootBladi Urban',   'Urban S1',   35.00, 250.00,  90, 'Disponible', 'adult', '/scooter-rental/assets/images/scooter_adult2.png', 35, 40, 'Idéale pour la ville, légère et maniable.', 12.0, 98],
    ['ScootBladi Eco',     'Eco E1',     35.00, 250.00,  75, 'Disponible', 'adult', '/scooter-rental/assets/images/scooter_adult2.png', 30, 35, 'Économique et écologique pour les trajets quotidiens.', 10.5, 67],
    // Kids (20 DH/h)
    ['ScootBladi Junior',  'Junior K1',  20.00, 150.00, 100, 'Disponible', 'kids',  '/scooter-rental/assets/images/scooter_kids.png',   16, 20, 'Sécurisée pour les enfants de 6 à 14 ans. Limitée à 16 km/h.', 6.5, 89],
    ['ScootBladi Mini',    'Mini K2',    20.00, 150.00,  85, 'Disponible', 'kids',  '/scooter-rental/assets/images/scooter_kids.png',   14, 18, 'Compacte et légère, idéale pour les 6-10 ans.', 5.5, 54],
    ['ScootBladi Star',    'Star K3',    20.00, 150.00, 100, 'En maintenance', 'kids', '/scooter-rental/assets/images/scooter_kids.png', 16, 18, 'Colorée avec lumières LED intégrées.', 6.0, 71],
    ['ScootBladi Fun',     'Fun K4',     20.00, 150.00,  70, 'Disponible', 'kids',  '/scooter-rental/assets/images/scooter_kids.png',   14, 16, 'Le modèle le plus apprécié des enfants.', 5.8, 133],
];


$count = 0;
foreach ($scooters as $s) {
    // Direct escaped insert - more compatible
    $name     = $conn->real_escape_string($s[0]);
    $model    = $conn->real_escape_string($s[1]);
    $pHour    = (float)$s[2];
    $pDay     = (float)$s[3];
    $battery  = (int)$s[4];
    $status   = $conn->real_escape_string($s[5]);
    $category = $conn->real_escape_string($s[6]);
    $imgUrl   = $conn->real_escape_string($s[7]);
    $speed    = (int)$s[8];
    $range    = (int)$s[9];
    $desc     = $conn->real_escape_string($s[10]);
    $weight   = (float)$s[11];
    $rentCnt  = (int)$s[12];

    $sql = "INSERT INTO scooters (name, model, price_per_hour, price_per_day, battery_level, status, category, image_url, speed_max, range_km, description, weight_kg, rental_count)
            VALUES ('$name', '$model', $pHour, $pDay, $battery, '$status', '$category', '$imgUrl', $speed, $range, '$desc', $weight, $rentCnt)";

    if ($conn->query($sql)) {
        $count++;
    } else {
        $steps[] = ['err', "❌ Insert '{$s[0]}': " . $conn->error];
    }
}
$steps[] = ['ok', "✅ Inserted $count / " . count($scooters) . " scooters"];


// =============================================
// 5. Reset admin password
// =============================================
$hash = password_hash('admin123', PASSWORD_BCRYPT);
$stmt = $conn->prepare("UPDATE users SET password=? WHERE email='admin@scooter.com'");
if ($stmt) {
    $stmt->bind_param('s', $hash);
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();
    if ($affected > 0) {
        $steps[] = ['ok', "✅ Admin password reset → admin@scooter.com / admin123"];
    } else {
        // Insert admin if doesn't exist
        $stmt2 = $conn->prepare("INSERT IGNORE INTO users (name, email, password, phone, role) VALUES ('Admin ScootBladi', 'admin@scooter.com', ?, '+212600000000', 'admin')");
        $stmt2->bind_param('s', $hash);
        $stmt2->execute();
        $stmt2->close();
        $steps[] = ['ok', "✅ Admin user created → admin@scooter.com / admin123"];
    }
}

// =============================================
// 6. Reset user passwords
// =============================================
$hash2 = password_hash('password123', PASSWORD_BCRYPT);
$stmt = $conn->prepare("UPDATE users SET password=? WHERE role='user'");
if ($stmt) {
    $stmt->bind_param('s', $hash2);
    $stmt->execute();
    $stmt->close();
    $steps[] = ['ok', "✅ User passwords reset → password123"];
}

$conn->close();

$hasError = array_filter($steps, fn($s) => $s[0] === 'err');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ScootBladi Migration</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700&family=Inter:wght@400;500&display=swap" rel="stylesheet">
<style>
  *{box-sizing:border-box;margin:0;padding:0}
  body{font-family:'Inter',sans-serif;background:#080808;color:#fff;padding:40px 24px;min-height:100vh;}
  .wrap{max-width:700px;margin:0 auto;}
  h1{font-family:'Space Grotesk',sans-serif;color:#00D97E;font-size:2rem;margin-bottom:8px;}
  .sub{color:#666;margin-bottom:32px;}
  .step{padding:10px 16px;border-radius:8px;margin-bottom:8px;font-size:.9rem;}
  .ok  {background:#00D97E18;color:#00D97E;border:1px solid #00D97E33;}
  .warn{background:#FFB80018;color:#FFB800;border:1px solid #FFB80033;}
  .err {background:#FF444418;color:#FF4444;border:1px solid #FF444433;}
  .done{background:linear-gradient(135deg,#00D97E22,#00D97E08);border:2px solid #00D97E;border-radius:12px;padding:24px;margin-top:24px;}
  .done h2{font-family:'Space Grotesk',sans-serif;margin-bottom:12px;}
  a{color:#00D97E;text-decoration:none;font-weight:600;}
  a:hover{text-decoration:underline;}
  .error-box{background:#FF444418;border:2px solid #FF444433;border-radius:12px;padding:24px;margin-top:24px;}
  .creds{background:#ffffff08;border:1px solid #ffffff15;border-radius:8px;padding:16px;margin:16px 0;font-size:.875rem;}
  .creds div{margin-bottom:6px;}
  .creds strong{color:#00D97E;}
</style>
</head>
<body>
<div class="wrap">
  <h1>🛴 ScootBladi Migration</h1>
  <p class="sub">Mise à jour de la base de données scooter_rental</p>

  <?php foreach ($steps as $step): ?>
    <div class="step <?= $step[0] ?>"><?= htmlspecialchars($step[1]) ?></div>
  <?php endforeach; ?>

  <?php if (empty($hasError)): ?>
  <div class="done">
    <h2>✅ Migration réussie !</h2>
    <div class="creds">
      <div><strong>Admin :</strong> admin@scooter.com / admin123</div>
      <div><strong>Utilisateur :</strong> jean@email.com / password123</div>
    </div>
    <p style="margin-bottom:16px;color:#aaa;font-size:.875rem;">⚠️ Supprimez ou renommez <code>migrate.php</code> après utilisation.</p>
    <a href="/scooter-rental/">→ Aller sur ScootBladi</a>
    &nbsp;&nbsp;|&nbsp;&nbsp;
    <a href="/scooter-rental/login.php">→ Se connecter</a>
    &nbsp;&nbsp;|&nbsp;&nbsp;
    <a href="/scooter-rental/scooters.php">→ Voir les scooters</a>
  </div>
  <?php else: ?>
  <div class="error-box">
    <h2>⚠️ Migration partielle</h2>
    <p style="color:#aaa;margin-top:8px;">Des erreurs se sont produites. Vérifiez que MySQL est démarré dans XAMPP et que la base <code>scooter_rental</code> existe.</p>
  </div>
  <?php endif; ?>
</div>
</body>
</html>
