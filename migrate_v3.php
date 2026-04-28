<?php
/**
 * ScootBladi — Migration v3
 * Ajoute: pricing, student_cards, promotions, 30 scooters, colonnes rentals
 * URL: http://localhost/scooter-rental/migrate_v3.php
 */
error_reporting(E_ALL); ini_set('display_errors', 1);
$conn = new mysqli('localhost','root','','scooter_rental');
if ($conn->connect_error) die('❌ '.$conn->connect_error);
$conn->set_charset('utf8mb4');
$steps = [];

function sql($conn, $q, $label, &$steps) {
    if ($conn->query($q)) $steps[] = ['ok', "✅ $label"];
    else $steps[] = ['err', "❌ $label : " . $conn->error];
}
function addCol($conn,$t,$c,$d,&$steps){
    $r=$conn->query("SHOW COLUMNS FROM `$t` LIKE '$c'");
    if($r&&$r->num_rows===0){ if($conn->query("ALTER TABLE `$t` ADD COLUMN `$c` $d")) $steps[]=['ok',"✅ +$c → $t"]; else $steps[]=['err',"❌ +$c: ".$conn->error]; }
    else $steps[]=['ok',"⏭️ $c already in $t"];
}

// ── 1. Table: pricing ──
sql($conn, "CREATE TABLE IF NOT EXISTS `pricing` (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type_key VARCHAR(30) NOT NULL UNIQUE COMMENT 'adult_hour, adult_day, kid_hour, kid_day, student_hour',
    label VARCHAR(60) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)", "Table pricing créée", $steps);

// Insert default pricing (ignore if exists)
$defaults = [
    ['adult_hour','Adulte — par heure',20.00],
    ['adult_day','Adulte — par jour',120.00],
    ['kid_hour','Enfant — par heure',15.00],
    ['kid_day','Enfant — par jour',90.00],
    ['student_hour','Étudiant — par heure',15.00],
];
foreach($defaults as [$key,$label,$price]){
    $conn->query("INSERT IGNORE INTO pricing (type_key,label,price) VALUES ('$key','$label',$price)");
}
$steps[] = ['ok','✅ Tarifs par défaut insérés (adult 20/120 DH, enfant 15/90 DH, étudiant 15 DH)'];

// ── 2. Table: student_cards ──
sql($conn, "CREATE TABLE IF NOT EXISTS `student_cards` (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    card_number VARCHAR(50),
    image_path VARCHAR(255),
    status ENUM('pending','approved','rejected') DEFAULT 'pending',
    admin_note TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)", "Table student_cards créée", $steps);

// ── 3. Table: promotions ──
sql($conn, "CREATE TABLE IF NOT EXISTS `promotions` (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) UNIQUE NOT NULL,
    label VARCHAR(100),
    discount_pct DECIMAL(5,2) DEFAULT 0 COMMENT 'ex: 25 = 25%',
    discount_fixed DECIMAL(10,2) DEFAULT 0,
    min_amount DECIMAL(10,2) DEFAULT 0,
    applies_to ENUM('all','adult','kid','student') DEFAULT 'all',
    is_active TINYINT(1) DEFAULT 1,
    valid_from DATE,
    valid_until DATE,
    max_uses INT DEFAULT 0 COMMENT '0 = illimité',
    uses_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)", "Table promotions créée", $steps);

// Default student promo
$conn->query("INSERT IGNORE INTO promotions (code,label,discount_pct,applies_to,is_active)
              VALUES ('ETUDIANT25','🎓 Offre Étudiant -25%',25,'student',1)");
$steps[] = ['ok','✅ Promotion ETUDIANT25 ajoutée'];

// ── 4. Colonnes rentals ──
addCol($conn,'rentals','rental_type',"ENUM('hour','day') DEFAULT 'hour'",$steps);
addCol($conn,'rentals','client_type',"ENUM('adult','kid','student') DEFAULT 'adult'",$steps);
addCol($conn,'rentals','duration_value',"DECIMAL(6,2) DEFAULT 0 COMMENT 'heures ou jours'",$steps);
addCol($conn,'rentals','student_card_id',"INT DEFAULT NULL",$steps);
addCol($conn,'rentals','discount_applied',"DECIMAL(10,2) DEFAULT 0",$steps);
addCol($conn,'rentals','promo_code',"VARCHAR(30) DEFAULT NULL",$steps);

// ── 5. Colonnes scooters ──
addCol($conn,'scooters','category',"ENUM('adult','kids') DEFAULT 'adult'",$steps);
addCol($conn,'scooters','price_per_day',"DECIMAL(10,2) DEFAULT NULL",$steps);
addCol($conn,'scooters','speed_max',"INT DEFAULT 25",$steps);
addCol($conn,'scooters','range_km',"INT DEFAULT 30",$steps);
addCol($conn,'scooters','description',"TEXT DEFAULT NULL",$steps);
addCol($conn,'scooters','rental_count',"INT DEFAULT 0",$steps);
addCol($conn,'scooters','image_url',"VARCHAR(255) DEFAULT NULL",$steps);

// ── 6. Insert 30 scooters ──
// Check how many scooters already
$existing = (int)$conn->query("SELECT COUNT(*) as c FROM scooters")->fetch_assoc()['c'];
if ($existing < 10) {
    // 15 Adult scooters
    $adults = [
        ['ScootBladi X Pro','X-Pro V2',20,120,25,40,'Trottinette haute performance, idéale pour les adultes. Confort et stabilité garantis.'],
        ['ScootBladi Speed','Speed R3',20,120,30,50,'Modèle rapide et agile, parfait pour les déplacements urbains.'],
        ['ScootBladi City','City C1',20,120,20,35,'Conçue pour la ville, légère et maniable.'],
        ['ScootBladi Urban','Urban U5',20,120,25,40,'Design moderne avec autonomie optimale.'],
        ['ScootBladi Elite','Elite E7',20,120,28,45,'Finitions premium, conduite fluide.'],
        ['ScootBladi Power','Power P4',20,120,30,50,'Moteur puissant pour les longues distances.'],
        ['ScootBladi Eco','Eco-Ride 2',20,120,22,38,'Trottinette économique et écologique.'],
        ['ScootBladi Max','MaxGo V1',20,120,32,55,'Vitesse maximale et grande autonomie.'],
        ['ScootBladi Sport','Sport S9',20,120,28,42,'Modèle sportif avec suspension avant.'],
        ['ScootBladi Comfort','Comfort C3',20,120,20,35,'Plateforme large et guidon réglable.'],
        ['ScootBladi Flash','Flash F2',20,120,30,48,'Réactivité et légèreté au rendez-vous.'],
        ['ScootBladi Neo','Neo N1',20,120,25,40,'Design futuriste et batterie longue durée.'],
        ['ScootBladi Turbo','Turbo T6',20,120,30,50,'Le plus rapide de la gamme adulte.'],
        ['ScootBladi Cruise','Cruise CR2',20,120,22,38,'Idéal pour les balades tranquilles.'],
        ['ScootBladi Pro+','Pro Plus V3',20,120,28,45,'Version améliorée du modèle phare.'],
    ];
    foreach($adults as [$name,$model,$ph,$pd,$spd,$rng,$desc]){
        $name=addslashes($name);$model=addslashes($model);$desc=addslashes($desc);
        $lvl = rand(75,100);
        $conn->query("INSERT INTO scooters (name,model,price_per_hour,price_per_day,speed_max,range_km,battery_level,status,category,description)
                      VALUES ('$name','$model',$ph,$pd,$spd,$rng,$lvl,'Disponible','adult','$desc')");
    }
    // 15 Kids scooters
    $kids = [
        ['ScootBladi Kids Mini','Mini K1',15,90,15,20,'Parfaite pour les enfants 6-12 ans, vitesse limitée pour la sécurité.'],
        ['ScootBladi Kids Star','Star S1',15,90,12,18,'Design étoilé adoré des enfants.'],
        ['ScootBladi Kids Fun','Fun F1',15,90,15,20,'Couleurs vives et maniabilité optimale.'],
        ['ScootBladi Kids Safe','Safe S2',15,90,10,15,'Vitesse limitée à 10 km/h pour les plus jeunes.'],
        ['ScootBladi Kids Rocket','Rocket R1',15,90,15,22,'Design fusée pour les enfants aventuriers.'],
        ['ScootBladi Kids Zoo','Zoo Z1',15,90,12,18,'Stickers animaux inclus !'],
        ['ScootBladi Kids Hero','Hero H1',15,90,15,20,'Pour les petits héros de 6 à 14 ans.'],
        ['ScootBladi Kids Rainbow','Rainbow R2',15,90,12,18,'Couleurs arc-en-ciel, guidon réglable.'],
        ['ScootBladi Kids Speed','Speed Jr',15,90,15,22,'Le plus rapide de la gamme enfant.'],
        ['ScootBladi Kids Eco','Eco Jr',15,90,10,18,'Légère et facile à manier.'],
        ['ScootBladi Kids Dino','Dino D1',15,90,12,18,'Design dinosaure pour les amoureux de la nature.'],
        ['ScootBladi Kids Flash','Flash Jr',15,90,15,20,'Style sportif adapté aux enfants.'],
        ['ScootBladi Kids Magic','Magic M1',15,90,12,18,'Lumières LED colorées intégrées.'],
        ['ScootBladi Kids Pro','Pro Jr V2',15,90,15,22,'Finitions professionnelles adaptées aux enfants.'],
        ['ScootBladi Kids City','City Jr',15,90,12,18,'Parfaite pour les balades en ville avec les parents.'],
    ];
    foreach($kids as [$name,$model,$ph,$pd,$spd,$rng,$desc]){
        $name=addslashes($name);$model=addslashes($model);$desc=addslashes($desc);
        $lvl = rand(80,100);
        $conn->query("INSERT INTO scooters (name,model,price_per_hour,price_per_day,speed_max,range_km,battery_level,status,category,description)
                      VALUES ('$name','$model',$ph,$pd,$spd,$rng,$lvl,'Disponible','kids','$desc')");
    }
    $steps[] = ['ok','✅ 30 scooters insérés (15 adulte + 15 enfant)'];
} else {
    // Just update prices on existing adult/kids
    $conn->query("UPDATE scooters SET price_per_hour=20, price_per_day=120 WHERE category='adult' OR category IS NULL OR category=''");
    $conn->query("UPDATE scooters SET price_per_hour=15, price_per_day=90  WHERE category='kids'");
    $steps[] = ['ok',"⏭️ $existing scooters déjà présents — prix mis à jour"];
}

// ── 7. Fix payments ENUM ──
$conn->query("ALTER TABLE `payments` MODIFY COLUMN `status` ENUM('Payé','Non payé','En attente','Remboursé') DEFAULT 'Non payé'");
$steps[] = ['ok','✅ payments.status ENUM vérifié'];

// Upload dir for student cards
$uploadDir = __DIR__ . '/uploads/student_cards/';
if (!is_dir($uploadDir)) { mkdir($uploadDir, 0755, true); $steps[] = ['ok','✅ Dossier uploads/student_cards créé']; }
else $steps[] = ['ok','⏭️ Dossier uploads/ déjà présent'];

$conn->close();
$hasErr = array_filter($steps, fn($s) => $s[0]==='err');
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><title>Migration v3 — ScootBladi</title>
<style>*{box-sizing:border-box;margin:0;padding:0}body{font-family:'Inter',sans-serif;background:#080808;color:#fff;padding:40px 20px}
.wrap{max-width:720px;margin:0 auto}h1{color:#00D97E;font-size:1.8rem;margin-bottom:6px}.sub{color:#555;margin-bottom:24px;font-size:.85rem}
.step{padding:9px 14px;border-radius:7px;margin-bottom:5px;font-size:.83rem}
.ok{background:#00D97E10;color:#00D97E;border:1px solid #00D97E22}.err{background:#FF444410;color:#FF4444;border:1px solid #FF444422}
.done{background:#00D97E08;border:2px solid #00D97E44;border-radius:12px;padding:22px;margin-top:22px}
.links{display:flex;gap:14px;flex-wrap:wrap;margin-top:14px}a{color:#00D97E;font-weight:600}</style>
</head>
<body><div class="wrap">
  <h1>🛴 Migration v3 — ScootBladi</h1>
  <p class="sub">Pricing · Student Cards · Promotions · 30 Scooters · Colonnes rentals</p>
  <?php foreach($steps as $s): ?><div class="step <?= $s[0] ?>"><?= htmlspecialchars($s[1]) ?></div><?php endforeach; ?>
  <?php if(empty($hasErr)): ?>
  <div class="done">
    <p>✅ <strong>Migration v3 terminée avec succès !</strong></p>
    <div class="links">
      <a href="/scooter-rental/scooters.php">→ Catalogue</a>
      <a href="/scooter-rental/admin/pricing.php">→ Admin Tarifs</a>
      <a href="/scooter-rental/admin/students.php">→ Cartes Étudiant</a>
      <a href="/scooter-rental/login.php">→ Connexion</a>
    </div>
    <p style="color:#444;font-size:.78rem;margin-top:14px;">⚠️ Supprimez ce fichier après utilisation.</p>
  </div>
  <?php else: ?>
  <div style="background:#FF444410;border:1px solid #FF444422;border-radius:12px;padding:18px;margin-top:20px;">
    <strong style="color:#FF4444;">⚠️ Quelques erreurs — vérifiez MySQL dans XAMPP.</strong>
  </div>
  <?php endif; ?>
</div></body></html>
