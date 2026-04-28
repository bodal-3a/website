<?php
error_reporting(E_ALL); ini_set('display_errors','1');
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/fraud.php';
require_once __DIR__ . '/includes/notify.php';

$auth_instance->requireLogin();
$userId = $_SESSION['user_id'];

// Test scooter fetch
$scooterId = 1;
$stmt = $conn->prepare("SELECT * FROM scooters WHERE id=? AND status='Disponible'");
$stmt->bind_param('i', $scooterId);
$stmt->execute();
$scooter = $stmt->get_result()->fetch_assoc();
$stmt->close();

echo "<h3>Scooter #1:</h3><pre>"; var_dump($scooter); echo "</pre>";

// Test pricing
$pricing = [];
$pr = $conn->query("SELECT type_key, price FROM pricing");
if ($pr) while ($row = $pr->fetch_assoc()) $pricing[$row['type_key']] = (float)$row['price'];
echo "<h3>Pricing:</h3><pre>"; var_dump($pricing); echo "</pre>";

// Test promos
$promos = [];
$pr2 = $conn->query("SELECT * FROM promotions WHERE is_active=1 ORDER BY discount_pct DESC");
if ($pr2) while ($row = $pr2->fetch_assoc()) $promos[] = $row;
echo "<h3>Promos:</h3><pre>"; var_dump($promos); echo "</pre>";

// Test student cards
$t = $conn->query("SHOW TABLES LIKE 'student_cards'");
echo "<h3>student_cards table exists: " . ($t && $t->num_rows > 0 ? 'YES' : 'NO') . "</h3>";

echo "<h3>ALL OK ✅</h3>";
echo "<p><a href='/scooter-rental/rent.php?id=1'>→ Test rent.php?id=1</a></p>";
?>
