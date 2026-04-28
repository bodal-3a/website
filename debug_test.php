<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
echo '<pre>';
echo 'DB connected: ' . ($conn ? 'yes' : 'no') . "\n";
// Test rentals+payments query
$r = $conn->query("SELECT r.*, s.name as scooter_name, s.model, s.price_per_hour, s.category, p.status as payment_status, p.payment_method, p.transaction_id, p.payment_date, p.amount as paid_amount FROM rentals r JOIN scooters s ON r.scooter_id = s.id LEFT JOIN payments p ON p.rental_id = r.id LIMIT 3");
if ($r) { echo "Query OK: " . $r->num_rows . " rows\n"; while($row=$r->fetch_assoc()) print_r($row); }
else { echo "Query Error: " . $conn->error . "\n"; }
// Check notify.php
echo "\nChecking includes:\n";
if(file_exists(__DIR__.'/includes/notify.php')) echo "notify.php: EXISTS\n"; else echo "notify.php: MISSING\n";
echo '</pre>';
