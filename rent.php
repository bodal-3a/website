<?php
/**
 * ScootBladi — Rent Page v3
 * Modes: Par heure / Par jour
 * Types: Adulte / Enfant / Étudiant
 * Tarifs dynamiques depuis DB pricing
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/fraud.php';
require_once __DIR__ . '/includes/notify.php';

$auth_instance->requireLogin();
$userId = $_SESSION['user_id'];

$scooterId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$scooterId) { header('Location: /scooter-rental/scooters.php'); exit(); }

$stmt = $conn->prepare("SELECT * FROM scooters WHERE id=? AND status='Disponible'");
$stmt->bind_param('i', $scooterId); $stmt->execute();
$scooter = $stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$scooter) { header('Location: /scooter-rental/scooters.php?err=unavailable'); exit(); }

// Load pricing
$pricing = [];
$pr = $conn->query("SELECT type_key, price FROM pricing");
if ($pr) while ($row = $pr->fetch_assoc()) $pricing[$row['type_key']] = (float)$row['price'];
// Fallbacks
$pricing += ['adult_hour'=>20,'adult_day'=>120,'kid_hour'=>15,'kid_day'=>90,'student_hour'=>15];

// Load active promotions
$promos = [];
$pr2 = $conn->query("SELECT * FROM promotions WHERE is_active=1 AND (valid_until IS NULL OR valid_until >= CURDATE()) AND (max_uses=0 OR uses_count < max_uses) ORDER BY discount_pct DESC");
if ($pr2) while ($row = $pr2->fetch_assoc()) $promos[] = $row;

// Ratings (safe: table may not exist)
$avgRating   = 0;
$reviewCount = 0;
$revTable = $conn->query("SHOW TABLES LIKE 'reviews'");
if ($revTable && $revTable->num_rows > 0) {
    $ratingRow = $conn->query("SELECT AVG(rating) as avg, COUNT(*) as cnt FROM reviews WHERE scooter_id=$scooterId AND is_approved=1")->fetch_assoc();
    $avgRating   = round((float)($ratingRow['avg'] ?? 0), 1);
    $reviewCount = (int)($ratingRow['cnt'] ?? 0);
}

// Fraud check
$error = '';
if (function_exists('isUserFlagged') && isUserFlagged($conn, $userId))
    $error = '🚨 Votre compte a été temporairement restreint. Contactez le support.';

// Check student card status
$studentStatus = null;
$t = $conn->query("SHOW TABLES LIKE 'student_cards'");
if ($t && $t->num_rows > 0) {
    $sc = $conn->query("SELECT status FROM student_cards WHERE user_id=$userId ORDER BY id DESC LIMIT 1");
    if ($sc) $studentStatus = $sc->fetch_assoc()['status'] ?? null;
}

// ── Handle POST ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    $rentalType   = in_array($_POST['rental_type'] ?? '', ['hour','day']) ? $_POST['rental_type'] : 'hour';
    $clientType   = in_array($_POST['client_type'] ?? '', ['adult','kid','student']) ? $_POST['client_type'] : 'adult';
    $startDate    = $_POST['start_date'] ?? '';
    $endDate      = $_POST['end_date'] ?? '';
    $numHours     = max(1, (int)($_POST['num_hours'] ?? 1));
    $totalPrice   = (float)($_POST['total_price'] ?? 0);
    $payMethod    = in_array($_POST['payment_method'] ?? '', ['cash','card']) ? $_POST['payment_method'] : 'card';
    $promoCode    = strtoupper(trim($_POST['promo_code'] ?? ''));

    // ── Sécurité : correspondance catégorie scooter ↔ type client ──
    if ($isKids && $clientType !== 'kid') {
        $error = '❌ Ce scooter est réservé exclusivement aux enfants.';
    } elseif (!$isKids && $clientType === 'kid') {
        $error = '❌ Le tarif enfant ne s\'applique qu\'aux scooters de la catégorie Enfant.';
    }


    // Duration calc
    if ($rentalType === 'hour') {
        // Build end date from start + hours
        if (!empty($startDate)) {
            $endDate = date('Y-m-d H:i:s', strtotime($startDate) + $numHours * 3600);
            $startDate = date('Y-m-d H:i:s', strtotime($startDate));
        }
        $durationVal = $numHours;
    } else {
        if (!empty($startDate)) $startDate = date('Y-m-d H:i:s', strtotime($startDate));
        if (!empty($endDate))   $endDate   = date('Y-m-d H:i:s', strtotime($endDate . ' 23:59:59'));
        $durationVal = !empty($startDate) && !empty($endDate) ? max(1, (int)ceil((strtotime($endDate) - strtotime($startDate)) / 86400)) : 1;
    }

    // Student card upload
    $studentCardId = null;
    if ($clientType === 'student') {
        if ($studentStatus !== 'approved') {
            $cardNumber = trim($_POST['card_number'] ?? '');
            $uploadPath = null;
            if (!empty($_FILES['card_image']['tmp_name'])) {
                $ext = pathinfo($_FILES['card_image']['name'], PATHINFO_EXTENSION);
                $fn  = 'card_' . $userId . '_' . time() . '.' . $ext;
                $dir = __DIR__ . '/uploads/student_cards/';
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                if (move_uploaded_file($_FILES['card_image']['tmp_name'], $dir . $fn))
                    $uploadPath = '/scooter-rental/uploads/student_cards/' . $fn;
            }
            $cn = $cardNumber ? $conn->real_escape_string($cardNumber) : '';
            $ip = $uploadPath ? $conn->real_escape_string($uploadPath) : '';
            $conn->query("INSERT INTO student_cards (user_id, card_number, image_path, status) VALUES ($userId, '$cn', '$ip', 'pending')
                          ON DUPLICATE KEY UPDATE card_number='$cn', image_path='$ip', status='pending', updated_at=NOW()");
            $studentCardId = $conn->insert_id ?: null;
        } else {
            $sc2 = $conn->query("SELECT id FROM student_cards WHERE user_id=$userId AND status='approved' LIMIT 1");
            if ($sc2) $studentCardId = $sc2->fetch_assoc()['id'] ?? null;
        }
    }

    // Promo validation
    $discountAmt = 0;
    $validPromo  = null;
    if ($promoCode) {
        $pRow = $conn->query("SELECT * FROM promotions WHERE code='$promoCode' AND is_active=1 AND (valid_until IS NULL OR valid_until>=CURDATE()) AND (max_uses=0 OR uses_count<max_uses)")->fetch_assoc();
        if ($pRow && ($pRow['applies_to']==='all' || $pRow['applies_to']===$clientType)) {
            if ($pRow['discount_pct'] > 0) $discountAmt = round($totalPrice * $pRow['discount_pct'] / 100, 2);
            if ($pRow['discount_fixed'] > 0) $discountAmt += $pRow['discount_fixed'];
            $totalPrice = max(0, $totalPrice - $discountAmt);
            $validPromo = $pRow;
        }
    }

    // Validations
    if (empty($startDate) || empty($endDate)) {
        $error = 'Veuillez renseigner les dates.';
    } elseif (strtotime($endDate) <= strtotime($startDate)) {
        $error = 'La date de fin doit être après la date de début.';
    } elseif ($totalPrice <= 0) {
        $error = 'Montant invalide.';
    } else {
        // Fraud checks
        if (function_exists('detectRapidBooking') && detectRapidBooking($conn, $userId, 3, 10)) {
            if (function_exists('logFraudFlag')) logFraudFlag($conn, $userId, 'Tentative de réservation multiple rapide', 'medium');
            $error = '⚠️ Trop de réservations en peu de temps. Attendez quelques minutes.';
        } elseif (function_exists('detectDoubleBooking') && detectDoubleBooking($conn, $scooterId, $startDate, $endDate)) {
            $error = '❌ Ce scooter est déjà réservé pour cette période.';
        } else {
            // ── Create rental ──
            $hasRentalType = (bool)$conn->query("SHOW COLUMNS FROM `rentals` LIKE 'rental_type'")->num_rows;
            $hasClientType = (bool)$conn->query("SHOW COLUMNS FROM `rentals` LIKE 'client_type'")->num_rows;
            $hasDuration   = (bool)$conn->query("SHOW COLUMNS FROM `rentals` LIKE 'duration_value'")->num_rows;
            $hasStudentCol = (bool)$conn->query("SHOW COLUMNS FROM `rentals` LIKE 'student_card_id'")->num_rows;
            $hasPayConf    = (bool)$conn->query("SHOW COLUMNS FROM `rentals` LIKE 'payment_confirmed'")->num_rows;
            $hasPayMeth    = (bool)$conn->query("SHOW COLUMNS FROM `rentals` LIKE 'payment_method'")->num_rows;
            $hasDiscount   = (bool)$conn->query("SHOW COLUMNS FROM `rentals` LIKE 'discount_applied'")->num_rows;
            $hasPromoCode  = (bool)$conn->query("SHOW COLUMNS FROM `rentals` LIKE 'promo_code'")->num_rows;

            $cols = "user_id, scooter_id, start_date, end_date, status, total_price";
            $vals = "?, ?, ?, ?, 'En cours', ?";
            $types = "iissd";
            $params = [$userId, $scooterId, $startDate, $endDate, $totalPrice];

            if ($hasPayMeth)    { $cols .= ", payment_method";    $vals .= ", ?"; $types .= "s"; $params[] = $payMethod; }
            if ($hasPayConf)    { $cols .= ", payment_confirmed";  $vals .= ", 0"; }
            if ($hasRentalType) { $cols .= ", rental_type";        $vals .= ", ?"; $types .= "s"; $params[] = $rentalType; }
            if ($hasClientType) { $cols .= ", client_type";        $vals .= ", ?"; $types .= "s"; $params[] = $clientType; }
            if ($hasDuration)   { $cols .= ", duration_value";     $vals .= ", ?"; $types .= "d"; $params[] = $durationVal; }
            if ($hasStudentCol && $studentCardId) { $cols .= ", student_card_id"; $vals .= ", ?"; $types .= "i"; $params[] = $studentCardId; }
            if ($hasDiscount)   { $cols .= ", discount_applied";   $vals .= ", ?"; $types .= "d"; $params[] = $discountAmt; }
            if ($hasPromoCode && $promoCode) { $cols .= ", promo_code"; $vals .= ", ?"; $types .= "s"; $params[] = $promoCode; }
            $cols .= ", created_at"; $vals .= ", NOW()";

            $stmt = $conn->prepare("INSERT INTO rentals ($cols) VALUES ($vals)");
            $stmt->bind_param($types, ...$params);

            if ($stmt->execute()) {
                $rentalId = $conn->insert_id; $stmt->close();
                $conn->query("UPDATE scooters SET status='Louée', rental_count=rental_count+1 WHERE id=$scooterId");

                // Payment record
                $payStatus = $payMethod === 'cash' ? 'En attente' : 'Non payé';
                $txnId = 'TXN-' . strtoupper(substr(md5($rentalId.$userId.time()), 0, 10));
                $hasTxn = (bool)$conn->query("SHOW COLUMNS FROM `payments` LIKE 'transaction_id'")->num_rows;
                $pmSel = $hasPayMeth ? ", payment_method, transaction_id" : "";
                $pmVal = $hasPayMeth ? ", '$payMethod', '$txnId'" : "";

                $conn->query("INSERT INTO payments (user_id, rental_id, amount, status $pmSel) VALUES ($userId, $rentalId, $totalPrice, '$payStatus' $pmVal)");

                if ($payMethod === 'card') {
                    $conn->query("UPDATE payments SET status='Payé', payment_date=NOW() WHERE rental_id=$rentalId");
                    if ($hasPayConf) $conn->query("UPDATE rentals SET payment_confirmed=1 WHERE id=$rentalId");
                    if (function_exists('notifyPaymentRecorded')) notifyPaymentRecorded($conn, $userId, $rentalId, $totalPrice);
                }

                // Promo usage++
                if ($validPromo) $conn->query("UPDATE promotions SET uses_count=uses_count+1 WHERE id={$validPromo['id']}");

                if (function_exists('notifyBookingConfirmed')) notifyBookingConfirmed($conn, $userId, $rentalId, $scooter['name']);
                if (function_exists('notifyContractGenerated')) notifyContractGenerated($conn, $userId, $rentalId);

                header("Location: /scooter-rental/documents.php?rental_id=$rentalId&new=1"); exit();
            } else {
                $error = 'Erreur lors de la réservation : ' . $conn->error;
                $stmt->close();
            }
        }
    }
}

// Page vars
$isKids = $scooter['category'] === 'kids';
$catLabel = $isKids ? '👶 Enfant' : '👨 Adulte';
$defaultClientType = $isKids ? 'kid' : 'adult';
$minDate  = date('Y-m-d\TH:i', strtotime('+30 minutes'));
$minDate2 = date('Y-m-d', strtotime('+1 day'));
$defEnd2  = date('Y-m-d', strtotime('+2 days'));
$imgSrc   = !empty($scooter['image_url']) ? $scooter['image_url'] : '/scooter-rental/assets/images/' . ($isKids ? 'scooter_kids.png' : 'scooter_adult.png');

$pageTitle = 'Réserver — ' . htmlspecialchars($scooter['name']) . ' — ScootBladi';
$basePath  = '/scooter-rental';
require_once __DIR__ . '/includes/header.php';
?>

<style>
.mode-card{cursor:pointer;border:2px solid var(--border);border-radius:14px;padding:18px;text-align:center;background:var(--surface);transition:all .2s;flex:1}
.mode-card:hover{border-color:var(--green);transform:translateY(-2px)}
.mode-card.active{border-color:#00D97E;background:rgba(0,217,126,.08)}
.mode-card.active .mode-icon{filter:none}
.mode-icon{font-size:2rem;margin-bottom:8px;transition:.2s}
.mode-label{font-weight:700;font-size:.92rem}
.mode-sub{font-size:.72rem;color:var(--text-3);margin-top:3px}
.client-card{cursor:pointer;border:2px solid var(--border);border-radius:12px;padding:14px;text-align:center;background:var(--surface);transition:all .2s;flex:1;position:relative}
.client-card:hover{border-color:var(--green)}
.client-card.active{border-color:#00D97E;background:rgba(0,217,126,.08)}
.client-card.active-student{border-color:#a855f7;background:rgba(168,85,247,.08)}
.student-badge{position:absolute;top:-8px;right:-8px;background:linear-gradient(135deg,#a855f7,#7c3aed);color:#fff;font-size:.62rem;font-weight:700;padding:2px 7px;border-radius:100px;white-space:nowrap}
.count-input{display:flex;align-items:center;gap:0;border:1px solid var(--border);border-radius:10px;overflow:hidden}
.count-btn{background:var(--surface);border:none;color:var(--text);width:44px;height:44px;font-size:1.3rem;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:background .2s}
.count-btn:hover{background:rgba(0,217,126,.15);color:var(--green)}
.count-val{flex:1;text-align:center;font-family:var(--font-head);font-size:1.2rem;font-weight:700;background:transparent;border:none;color:var(--text)}
.price-row{display:flex;justify-content:space-between;align-items:center;padding:8px 0}
.price-row+.price-row{border-top:1px dashed var(--border)}
.discount-row{color:#a855f7;font-weight:600}
.total-row{border-top:2px solid var(--border);margin-top:8px;padding-top:12px;display:flex;justify-content:space-between;align-items:center}
.promo-input-wrap{display:flex;gap:8px}
.promo-input{background:var(--surface-2);border:1px solid var(--border);color:var(--text);padding:9px 14px;border-radius:8px;font-size:.85rem;flex:1;outline:none;text-transform:uppercase;letter-spacing:.05em}
.promo-input:focus{border-color:#a855f7}
.student-upload-box{border:2px dashed var(--border);border-radius:12px;padding:24px;text-align:center;cursor:pointer;transition:all .2s}
.student-upload-box:hover{border-color:#a855f7;background:rgba(168,85,247,.05)}
</style>

<div style="padding-top:var(--nav-h);">
<section class="section-sm">
<div class="container" style="max-width:1000px;">

  <div style="margin-bottom:24px;display:flex;align-items:center;gap:12px;">
    <a href="/scooter-rental/scooters.php" class="btn btn-ghost btn-sm">← Retour</a>
    <span style="color:var(--text-3);">/ Réserver</span>
  </div>

  <?php if ($error): ?>
  <div class="alert alert-error alert-auto-dismiss" style="margin-bottom:20px;"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="grid-2" style="gap:28px;align-items:start;">

    <!-- ── Scooter Info ── -->
    <div>
      <div class="card card-hover animate-in">
        <div class="scooter-card-img-wrap" style="height:220px;">
          <div class="scooter-card-badge">
            <span class="badge <?= $isKids ? 'badge-kids' : 'badge-adult' ?>"><?= $catLabel ?></span>
            <?php if (!$isKids): ?><span style="background:rgba(168,85,247,.15);color:#a855f7;border:1px solid rgba(168,85,247,.3);border-radius:100px;padding:3px 10px;font-size:.7rem;font-weight:700;">🎓 Offre Étudiant</span><?php endif; ?>
          </div>
          <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($scooter['name']) ?>" class="scooter-card-img" style="height:170px;" onerror="this.style.display='none'">
        </div>
        <div class="card-body">
          <h2 style="font-family:var(--font-head);font-size:1.4rem;font-weight:700;margin-bottom:4px;"><?= htmlspecialchars($scooter['name']) ?></h2>
          <div style="color:var(--text-3);margin-bottom:10px;"><?= htmlspecialchars($scooter['model'] ?? '') ?></div>
          <?php if ($reviewCount > 0): ?>
          <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px;font-size:.85rem;">
            <span><?= str_repeat('⭐', round($avgRating)) ?></span>
            <span style="font-weight:700;color:var(--green);"><?= $avgRating ?></span>
            <span style="color:var(--text-3);">(<?= $reviewCount ?> avis)</span>
          </div>
          <?php endif; ?>

          <!-- Specs Grid -->
          <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:8px;margin-bottom:14px;">
            <?php if (!empty($scooter['speed_max'])): ?>
            <div style="background:var(--surface);border-radius:8px;padding:10px;text-align:center;">
              <div style="font-size:1.1rem;">⚡</div>
              <div style="font-weight:700;font-size:.9rem;"><?= $scooter['speed_max'] ?> km/h</div>
              <div style="font-size:.68rem;color:var(--text-3);">Vitesse max</div>
            </div>
            <?php endif; ?>
            <?php if (!empty($scooter['range_km'])): ?>
            <div style="background:var(--surface);border-radius:8px;padding:10px;text-align:center;">
              <div style="font-size:1.1rem;">🗺️</div>
              <div style="font-weight:700;font-size:.9rem;"><?= $scooter['range_km'] ?> km</div>
              <div style="font-size:.68rem;color:var(--text-3);">Autonomie</div>
            </div>
            <?php endif; ?>
          </div>

          <!-- Tarifs display (selon catégorie) -->
          <div style="background:var(--surface);border-radius:10px;padding:14px;">
            <div style="font-size:.72rem;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.07em;margin-bottom:10px;">💰 Tarifs applicables</div>
            <?php if ($isKids): ?>
            <!-- Scooter enfant : tarif enfant uniquement -->
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;text-align:center;">
              <div style="background:rgba(74,158,255,.08);border-radius:8px;padding:10px;">
                <div style="font-size:.7rem;color:#4A9EFF;">👶 Enfant / heure</div>
                <div style="font-weight:800;color:#4A9EFF;font-size:1.2rem;"><?= $pricing['kid_hour'] ?> DH</div>
              </div>
              <div style="background:rgba(74,158,255,.08);border-radius:8px;padding:10px;">
                <div style="font-size:.7rem;color:#4A9EFF;">👶 Enfant / jour</div>
                <div style="font-weight:800;color:#4A9EFF;font-size:1.2rem;"><?= $pricing['kid_day'] ?> DH</div>
              </div>
            </div>
            <?php else: ?>
            <!-- Scooter adulte : adulte + étudiant -->
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;text-align:center;">
              <div>
                <div style="font-size:.7rem;color:var(--text-3);">👨 /heure</div>
                <div style="font-weight:800;color:var(--green);font-size:1rem;"><?= $pricing['adult_hour'] ?> DH</div>
                <div style="font-size:.65rem;color:var(--text-3);margin-top:3px;">/jour : <?= $pricing['adult_day'] ?> DH</div>
              </div>
              <div style="background:rgba(168,85,247,.08);border-radius:8px;padding:6px 4px;">
                <div style="font-size:.7rem;color:#a855f7;">🎓 Étudiant</div>
                <div style="font-weight:800;color:#a855f7;font-size:1rem;"><?= $pricing['student_hour'] ?> DH</div>
                <div style="font-size:.65rem;color:#a855f7;margin-top:3px;">-25% vs adulte</div>
              </div>
              <div style="opacity:.3;border-radius:8px;border:1px dashed var(--border);padding:6px 4px;text-align:center;">
                <div style="font-size:.7rem;color:var(--text-3);">👶 Enfant</div>
                <div style="font-size:.65rem;color:var(--text-3);margin-top:6px;">Scooter<br>dédié</div>
              </div>
            </div>
            <?php endif; ?>
          </div>

          <!-- Battery -->
          <div class="scooter-battery" style="margin-top:12px;">
            <span style="font-size:.8rem;color:var(--text-3);">🔋</span>
            <div class="battery-bar">
              <?php $bc = $scooter['battery_level']>=60?'high':($scooter['battery_level']>=30?'medium':'low'); ?>
              <div class="battery-fill <?= $bc ?>" style="width:<?= $scooter['battery_level'] ?>%"></div>
            </div>
            <span class="battery-pct"><?= $scooter['battery_level'] ?>%</span>
          </div>
        </div>
      </div>
    </div>

    <!-- ── Booking Form ── -->
    <div class="card animate-in animate-delay-1">
      <div class="card-header">
        <h3 class="card-title">📅 Réserver ce scooter</h3>
      </div>
      <div class="card-body">
        <form method="POST" id="bookingForm" enctype="multipart/form-data">

          <!-- STEP 1 — Mode -->
          <div style="margin-bottom:22px;">
            <div style="font-size:.78rem;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.07em;margin-bottom:10px;">Étape 1 — Mode de location</div>
            <div style="display:flex;gap:10px;">
              <div class="mode-card active" id="modeHour" onclick="setMode('hour')">
                <div class="mode-icon">⏱</div>
                <div class="mode-label">Par heure</div>
                <div class="mode-sub">Flexible · Min 1h</div>
              </div>
              <div class="mode-card" id="modeDay" onclick="setMode('day')">
                <div class="mode-icon">📅</div>
                <div class="mode-label">Par jour</div>
                <div class="mode-sub">Économique · 24h</div>
              </div>
            </div>
            <input type="hidden" name="rental_type" id="rentalType" value="hour">
          </div>

          <!-- STEP 2 — Type de client (verrouillé selon catégorie scooter) -->
          <div style="margin-bottom:22px;">
            <div style="font-size:.78rem;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.07em;margin-bottom:10px;">Étape 2 — Type de client</div>

            <?php if ($isKids): ?>
            <!-- Scooter ENFANT → uniquement type Enfant -->
            <div style="background:rgba(74,158,255,.06);border:1px solid rgba(74,158,255,.25);border-radius:12px;padding:14px;display:flex;align-items:center;gap:14px;">
              <div style="font-size:2.2rem;">👶</div>
              <div>
                <div style="font-weight:700;color:#4A9EFF;">Scooter Enfant</div>
                <div style="font-size:.78rem;color:var(--text-3);margin-top:2px;">Ce scooter est réservé exclusivement aux <strong>enfants</strong>. Tarif : <strong><?= $pricing['kid_hour'] ?> DH/h – <?= $pricing['kid_day'] ?> DH/jour</strong></div>
              </div>
              <span class="badge badge-kids" style="margin-left:auto;">Enfant uniquement</span>
            </div>
            <input type="hidden" name="client_type" id="clientType" value="kid">

            <?php else: ?>
            <!-- Scooter ADULTE → Adulte + Étudiant uniquement -->
            <div style="display:flex;gap:8px;">
              <div class="client-card active" id="typeAdult" onclick="setClientType('adult')">
                <div style="font-size:1.6rem;">👨</div>
                <div style="font-weight:700;font-size:.85rem;margin-top:4px;">Adulte</div>
                <div style="font-size:.7rem;color:var(--text-3);" id="priceAdultLabel"><?= $pricing['adult_hour'] ?> DH/h</div>
              </div>
              <div class="client-card" id="typeStudent" onclick="setClientType('student')" style="position:relative;">
                <span class="student-badge">-25%</span>
                <div style="font-size:1.6rem;">🎓</div>
                <div style="font-weight:700;font-size:.85rem;margin-top:4px;">Étudiant</div>
                <div style="font-size:.7rem;color:#a855f7;"><?= $pricing['student_hour'] ?> DH/h</div>
              </div>
            </div>
            <input type="hidden" name="client_type" id="clientType" value="adult">
            <?php endif; ?>
          </div>

          <!-- STEP 3 — Dates -->
          <div style="margin-bottom:22px;">
            <div style="font-size:.78rem;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.07em;margin-bottom:10px;">Étape 3 — Dates</div>

            <!-- By HOUR -->
            <div id="hourFields">
              <div class="form-group">
                <label class="form-label" for="start_hour">📅 Date & heure de début</label>
                <input type="datetime-local" id="start_hour" name="start_date" class="form-control" min="<?= $minDate ?>" value="<?= $minDate ?>" oninput="calcTotal()">
              </div>
              <div class="form-group">
                <label class="form-label">⏱ Nombre d'heures</label>
                <div class="count-input">
                  <button type="button" class="count-btn" onclick="changeHours(-1)">−</button>
                  <input type="number" class="count-val" id="numHours" name="num_hours" value="1" min="1" max="72" oninput="calcTotal()">
                  <button type="button" class="count-btn" onclick="changeHours(1)">+</button>
                </div>
              </div>
            </div>

            <!-- By DAY -->
            <div id="dayFields" style="display:none;">
              <div class="form-group">
                <label class="form-label" for="start_day">📅 Date de début</label>
                <input type="date" id="start_day" name="start_date_day" class="form-control" min="<?= $minDate2 ?>" value="<?= $minDate2 ?>" oninput="calcTotal()">
              </div>
              <div class="form-group">
                <label class="form-label" for="end_day">📅 Date de fin</label>
                <input type="date" id="end_day" name="end_date_day" class="form-control" min="<?= $defEnd2 ?>" value="<?= $defEnd2 ?>" oninput="calcTotal()">
              </div>
            </div>
          </div>

          <!-- STEP 4 — Student card (if student) -->
          <div id="studentSection" style="display:none;margin-bottom:22px;">
            <div style="font-size:.78rem;font-weight:700;color:#a855f7;text-transform:uppercase;letter-spacing:.07em;margin-bottom:10px;">🎓 Carte étudiant</div>
            <?php if ($studentStatus === 'approved'): ?>
            <div style="background:rgba(0,217,126,.08);border:1px solid rgba(0,217,126,.3);border-radius:10px;padding:14px;font-size:.85rem;color:#00D97E;">
              ✅ Votre carte étudiant est validée. Le tarif étudiant sera appliqué automatiquement.
            </div>
            <?php elseif ($studentStatus === 'pending'): ?>
            <div style="background:rgba(255,184,0,.08);border:1px solid rgba(255,184,0,.3);border-radius:10px;padding:14px;font-size:.85rem;color:#FFB800;">
              ⏳ Votre carte est en cours de validation par un administrateur. Vous pouvez réserver, le tarif étudiant sera appliqué après validation.
            </div>
            <?php else: ?>
            <div class="student-upload-box" onclick="document.getElementById('cardImage').click()">
              <div style="font-size:2rem;margin-bottom:8px;">📸</div>
              <div style="font-weight:600;font-size:.9rem;">Photo de carte étudiant</div>
              <div style="font-size:.75rem;color:var(--text-3);margin-top:4px;">Cliquez pour choisir une image (JPG, PNG)</div>
              <input type="file" id="cardImage" name="card_image" accept="image/*" style="display:none;" onchange="showPreview(this)">
              <img id="cardPreview" style="max-width:100%;max-height:120px;margin-top:12px;border-radius:8px;display:none;" alt="Aperçu">
            </div>
            <div class="form-group" style="margin-top:12px;">
              <label class="form-label">N° de carte étudiant (optionnel)</label>
              <input type="text" name="card_number" class="form-control" placeholder="Ex: ETU-2025-12345" style="letter-spacing:.05em;">
            </div>
            <div style="font-size:.75rem;color:var(--text-3);margin-top:8px;">
              ℹ️ Votre carte sera validée par un administrateur. La réservation est confirmée immédiatement, le tarif sera ajusté après validation.
            </div>
            <?php endif; ?>
          </div>

          <!-- STEP 5 — Price Calculator -->
          <div style="background:var(--surface);border:1px solid var(--border);border-radius:12px;padding:18px;margin-bottom:18px;" id="priceBox">
            <div style="font-size:.78rem;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.07em;margin-bottom:12px;">📊 Estimation</div>
            <div class="price-row">
              <span style="font-size:.875rem;color:var(--text-2);" id="priceLabel">Tarif :</span>
              <span id="priceRate" style="font-weight:600;">— DH/h</span>
            </div>
            <div class="price-row">
              <span style="font-size:.875rem;color:var(--text-2);">Durée :</span>
              <span id="durationDisplay" style="font-weight:600;">—</span>
            </div>
            <div class="price-row discount-row" id="discountRow" style="display:none;">
              <span style="font-size:.875rem;">🎓 Réduction :</span>
              <span id="discountVal">—</span>
            </div>
            <div class="total-row">
              <span style="font-weight:700;font-size:1rem;">Total</span>
              <span id="totalPrice" style="font-family:var(--font-head);font-size:1.9rem;font-weight:800;color:var(--green);">— DH</span>
            </div>
          </div>

          <!-- Promo code -->
          <div class="form-group" style="margin-bottom:16px;">
            <label class="form-label" style="font-size:.8rem;">🏷️ Code promo (optionnel)</label>
            <div class="promo-input-wrap">
              <input type="text" name="promo_code" id="promoCode" class="promo-input" placeholder="Ex: ETUDIANT25" maxlength="30">
              <button type="button" class="btn btn-ghost btn-sm" onclick="applyPromo()">Appliquer</button>
            </div>
            <div id="promoMsg" style="font-size:.75rem;margin-top:6px;"></div>
          </div>

          <!-- Payment method -->
          <div class="form-group" style="margin-bottom:18px;">
            <label class="form-label">💳 Mode de paiement</label>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:8px;">
              <label id="cardMethodBtn" style="cursor:pointer;border:2px solid var(--green);border-radius:12px;padding:14px;text-align:center;background:rgba(0,217,126,.06);transition:all .2s;">
                <input type="radio" name="payment_method" value="card" checked style="display:none">
                <div style="font-size:1.6rem;margin-bottom:4px;">💳</div>
                <div style="font-weight:700;font-size:.85rem;">Carte bancaire</div>
                <div style="font-size:.7rem;color:var(--green);margin-top:3px;">✅ Immédiat</div>
              </label>
              <label id="cashMethodBtn" style="cursor:pointer;border:2px solid var(--border);border-radius:12px;padding:14px;text-align:center;background:var(--surface);transition:all .2s;">
                <input type="radio" name="payment_method" value="cash" style="display:none">
                <div style="font-size:1.6rem;margin-bottom:4px;">💵</div>
                <div style="font-weight:700;font-size:.85rem;">Espèces</div>
                <div style="font-size:.7rem;color:var(--text-3);margin-top:3px;">⏳ Admin confirme</div>
              </label>
            </div>
          </div>

          <!-- Hidden fields -->
          <input type="hidden" name="total_price" id="hiddenTotal" value="0">
          <input type="hidden" name="end_date" id="hiddenEndDate" value="">

          <div style="background:rgba(0,217,126,.05);border:1px solid rgba(0,217,126,.2);border-radius:8px;padding:12px;margin-bottom:16px;font-size:.8rem;color:var(--text-2);">
            ✅ En confirmant, vous acceptez les <a href="/scooter-rental/contrat.php" style="color:var(--green);">conditions de location</a> et vous engagez à retourner le scooter en bon état.
          </div>

          <button type="submit" class="btn btn-primary btn-full btn-lg" id="rentBtn">🛴 Confirmer la réservation</button>
          <a href="/scooter-rental/scooters.php" class="btn btn-ghost btn-full" style="margin-top:10px;">Annuler</a>
        </form>
      </div>
    </div>
  </div>
</div>
</section>
</div>

<script>
// ── Config from PHP ──
const PRICING = {
  adult: { hour: <?= $pricing['adult_hour'] ?>, day: <?= $pricing['adult_day'] ?> },
  kid:   { hour: <?= $pricing['kid_hour'] ?>,   day: <?= $pricing['kid_day'] ?>   },
  student:{ hour: <?= $pricing['student_hour'] ?>, day: <?= $pricing['student_hour'] ?> }
};
const IS_KIDS = <?= $isKids ? 'true' : 'false' ?>;

let mode = 'hour';
let clientType = IS_KIDS ? 'kid' : 'adult';

// ── Mode toggle ──
function setMode(m) {
  mode = m;
  document.getElementById('rentalType').value = m;
  document.getElementById('modeHour').classList.toggle('active', m === 'hour');
  document.getElementById('modeDay').classList.toggle('active',  m === 'day');
  document.getElementById('hourFields').style.display = m === 'hour' ? '' : 'none';
  document.getElementById('dayFields').style.display  = m === 'day'  ? '' : 'none';

  // Update price labels
  const prAdult   = document.getElementById('priceAdultLabel');
  const prKid     = document.getElementById('priceKidLabel');
  if (prAdult) prAdult.textContent = m === 'hour' ? PRICING.adult.hour + ' DH/h' : PRICING.adult.day + ' DH/jour';
  if (prKid)   prKid.textContent   = m === 'hour' ? PRICING.kid.hour   + ' DH/h' : PRICING.kid.day   + ' DH/jour';
  calcTotal();
}

// ── Client type toggle (adult scooters only) ──
function setClientType(ct) {
  if (IS_KIDS) return; // verrouillé pour scooters enfants
  clientType = ct;
  document.getElementById('clientType').value = ct;
  ['Adult','Student'].forEach(t => {
    const el = document.getElementById('type' + t);
    if (el) { el.classList.remove('active','active-student'); }
  });
  const el = document.getElementById('type' + ct.charAt(0).toUpperCase() + ct.slice(1));
  if (el) el.classList.add(ct === 'student' ? 'active-student' : 'active');
  const ss = document.getElementById('studentSection');
  if (ss) ss.style.display = ct === 'student' ? '' : 'none';
  calcTotal();
}

// ── Hours counter ──
function changeHours(d) {
  const inp = document.getElementById('numHours');
  let v = parseInt(inp.value) + d;
  if (v < 1) v = 1; if (v > 72) v = 72;
  inp.value = v;
  calcTotal();
}

// ── Calculate total ──
function calcTotal() {
  const price = PRICING[clientType][mode];
  let total = 0, durTxt = '—';

  if (mode === 'hour') {
    const h = parseInt(document.getElementById('numHours').value) || 1;
    total = price * h;
    durTxt = h + ' heure' + (h > 1 ? 's' : '');
    // Set hidden end_date
    const startInput = document.getElementById('start_hour');
    if (startInput && startInput.value) {
      const d = new Date(startInput.value);
      d.setHours(d.getHours() + h);
      document.getElementById('hiddenEndDate').value = d.toISOString().slice(0,16);
    }
  } else {
    const s = document.getElementById('start_day')?.value;
    const e = document.getElementById('end_day')?.value;
    if (s && e) {
      const diff = Math.ceil((new Date(e) - new Date(s)) / 86400000);
      const days = Math.max(1, diff);
      total = price * days;
      durTxt = days + ' jour' + (days > 1 ? 's' : '');
      document.getElementById('hiddenEndDate').value = e + 'T23:59';
    }
  }

  document.getElementById('priceRate').textContent   = price.toFixed(2) + ' DH/' + (mode === 'hour' ? 'h' : 'jour');
  document.getElementById('durationDisplay').textContent = durTxt;
  document.getElementById('priceLabel').textContent  = 'Tarif ' + (clientType === 'adult' ? '👨 Adulte' : clientType === 'kid' ? '👶 Enfant' : '🎓 Étudiant') + ' :';

  // Student shows discount vs adult
  if (clientType === 'student' && mode === 'hour') {
    const adultTotal = PRICING.adult.hour * (parseInt(document.getElementById('numHours')?.value)||1);
    const disc = (adultTotal - total).toFixed(2);
    document.getElementById('discountRow').style.display = '';
    document.getElementById('discountVal').textContent = '-' + disc + ' DH (tarif spécial étudiant)';
  } else {
    document.getElementById('discountRow').style.display = 'none';
  }

  document.getElementById('totalPrice').textContent  = total.toFixed(2).replace('.',',') + ' DH';
  document.getElementById('hiddenTotal').value        = total.toFixed(2);
}

// ── Promo ──
const PROMOS = <?= json_encode(array_map(fn($p) => ['code'=>$p['code'],'label'=>$p['label'],'pct'=>$p['discount_pct'],'fixed'=>$p['discount_fixed'],'applies_to'=>$p['applies_to']], $promos)) ?>;
function applyPromo() {
  const code = document.getElementById('promoCode').value.toUpperCase().trim();
  const msg  = document.getElementById('promoMsg');
  const promo = PROMOS.find(p => p.code === code && (p.applies_to === 'all' || p.applies_to === clientType));
  if (!promo) { msg.style.color='#FF4444'; msg.textContent = '❌ Code invalide ou non applicable à votre profil.'; return; }
  msg.style.color = '#a855f7';
  msg.textContent = '✅ ' + promo.label + ' — ' + (promo.pct > 0 ? '-' + promo.pct + '%' : '') + (promo.fixed > 0 ? ' -' + promo.fixed + ' DH' : '') + ' appliqué!';
}

// ── Payment method UI ──
document.querySelectorAll('input[name="payment_method"]').forEach(r => {
  r.addEventListener('change', function() {
    document.getElementById('cardMethodBtn').style.borderColor = this.value==='card' ? 'var(--green)' : 'var(--border)';
    document.getElementById('cardMethodBtn').style.background  = this.value==='card' ? 'rgba(0,217,126,.06)' : 'var(--surface)';
    document.getElementById('cashMethodBtn').style.borderColor = this.value==='cash' ? '#FFB800' : 'var(--border)';
    document.getElementById('cashMethodBtn').style.background  = this.value==='cash' ? 'rgba(255,184,0,.06)' : 'var(--surface)';
  });
});
document.querySelectorAll('label[id$=MethodBtn]').forEach(l => {
  l.addEventListener('click', function() {
    const r = this.querySelector('input[type=radio]');
    if (r) { r.checked = true; r.dispatchEvent(new Event('change')); }
  });
});

// ── Student card preview ──
function showPreview(input) {
  const preview = document.getElementById('cardPreview');
  if (input.files?.[0]) {
    const reader = new FileReader();
    reader.onload = e => { preview.src = e.target.result; preview.style.display = ''; };
    reader.readAsDataURL(input.files[0]);
  }
}

// ── Form guard ──
document.getElementById('rentBtn').addEventListener('click', function(e) {
  if (parseFloat(document.getElementById('hiddenTotal').value) <= 0) {
    e.preventDefault();
    alert('Veuillez compléter les dates pour calculer le prix.');
  }
  // Sync: for hour mode, copy start_hour to the form's start_date hidden handling
  if (mode === 'hour') {
    const sh = document.getElementById('start_hour');
    const clone = document.createElement('input');
    clone.type='hidden'; clone.name='start_date'; clone.value=sh.value;
    // The field already has name="start_date", just remove the day ones
    document.getElementById('start_day').removeAttribute('name');
    if(document.getElementById('end_day')) document.getElementById('end_day').removeAttribute('name');
  } else {
    const sd = document.getElementById('start_day');
    const ed = document.getElementById('end_day');
    sd.name = 'start_date'; ed.name = 'end_date';
    document.getElementById('start_hour').removeAttribute('name');
    document.getElementById('numHours').removeAttribute('name');
  }
});

// Init
calcTotal();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
