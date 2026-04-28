<?php
/**
 * ============================================================
 * Page : Formulaire de réservation
 * ============================================================
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$scooterId = (int) ($_GET['id'] ?? 0);
$scooter   = $scooterId ? dbFetchOne('SELECT * FROM scooters WHERE id = :id', [':id' => $scooterId]) : null;

if (!$scooter) {
    setFlash('error', 'Trottinette introuvable.');
    redirect('pages/scooters.php');
}
if ($scooter['status'] !== 'available') {
    setFlash('warning', 'Cette trottinette n\'est plus disponible.');
    redirect('pages/scooters.php');
}

$errors = [];

// ── Traitement du formulaire ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['_token'] ?? '')) {
        $errors[] = 'Session invalide.';
    } else {
        $userId       = currentUserId();
        $startTime    = sanitize($_POST['start_time']    ?? '');
        $durationType = sanitize($_POST['duration_type'] ?? 'hour');
        $durationVal  = (int)   ($_POST['duration_value'] ?? 1);
        $totalPrice   = (float) ($_POST['total_price']    ?? 0);
        $payMethod    = sanitize($_POST['payment_method'] ?? 'card');

        // Validations
        if (!$startTime)                                       $errors[] = 'La date de début est requise.';
        if (!in_array($durationType, ['hour','day'], true))    $errors[] = 'Type de durée invalide.';
        if ($durationVal < 1 || $durationVal > 30)             $errors[] = 'Durée invalide.';
        if ($totalPrice <= 0)                                   $errors[] = 'Montant invalide.';
        if (!in_array($payMethod, ['card','cash'], true))      $errors[] = 'Mode de paiement invalide.';

        // Vérifier que la scooter est toujours dispo
        $stillAvailable = dbFetchOne(
            "SELECT id FROM scooters WHERE id = :id AND status = 'available'",
            [':id' => $scooterId]
        );
        if (!$stillAvailable) $errors[] = 'Cette trottinette n\'est plus disponible.';

        if (empty($errors)) {
            // Calculer la date de fin
            $start  = new DateTime($startTime);
            $millis = $durationType === 'hour'
                ? $durationVal * 3600
                : $durationVal * 86400;
            $end = clone $start;
            $end->modify("+{$millis} seconds");

            try {
                db()->beginTransaction();

                // Créer la réservation
                $bookingId = dbInsert('bookings', [
                    'user_id'        => currentUserId(),
                    'scooter_id'     => $scooterId,
                    'start_time'     => $start->format('Y-m-d H:i:s'),
                    'end_time'       => $end->format('Y-m-d H:i:s'),
                    'duration_type'  => $durationType,
                    'duration_value' => $durationVal,
                    'total_price'    => $totalPrice,
                    'status'         => 'active',
                    'payment_method' => $payMethod,
                ]);

                // Simuler le paiement
                dbInsert('payments', [
                    'booking_id'     => $bookingId,
                    'amount'         => $totalPrice,
                    'method'         => $payMethod,
                    'status'         => 'completed',
                    'transaction_id' => generateTransactionId(),
                    'paid_at'        => date('Y-m-d H:i:s'),
                ]);

                // Mettre à jour le statut de la scooter
                dbUpdate('scooters', ['status' => 'rented'], 'id = :id', [':id' => $scooterId]);

                db()->commit();

                setFlash('success', '🎉 Réservation confirmée ! Profitez bien de votre trajet.');
                redirect('pages/my-rentals.php');

            } catch (Exception $e) {
                db()->rollBack();
                $errors[] = 'Erreur lors de la réservation. Veuillez réessayer.';
            }
        }
    }
}

$pageTitle  = 'Réserver – ' . $scooter['model'];
$activePage = 'scooters';
$extraJs    = ['booking.js'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-hero" style="padding:var(--gap-lg) 0">
    <div class="container">
        <h1>🛴 Réservation</h1>
        <p>Complétez votre réservation en quelques étapes simples.</p>
    </div>
</div>

<div class="container">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error" style="margin-bottom:var(--gap-md);flex-direction:column;align-items:flex-start;gap:4px">
            <strong>❌ Erreurs :</strong>
            <?php foreach ($errors as $e): ?>
                <span><?= e($e) ?></span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 360px;gap:var(--gap-lg);align-items:start">

        <!-- ── Formulaire ────────────────────────────────── -->
        <form action="" method="POST" id="booking_form" novalidate>
            <input type="hidden" name="_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="total_price" id="total_price" value="">
            <input type="hidden" name="end_time" id="end_time" value="">

            <!-- Étape 1 : Durée -->
            <div class="card" style="margin-bottom:var(--gap-md)">
                <div class="card-header">
                    <span class="card-title">⏱️ Étape 1 – Choisir la durée</span>
                </div>
                <div class="card-body">
                    <!-- Type de location -->
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--gap-sm);margin-bottom:var(--gap)">
                        <label style="cursor:pointer">
                            <input type="radio" name="duration_type" value="hour" checked style="display:none">
                            <div class="duration-option" id="opt_hour"
                                 style="border:2px solid var(--primary);border-radius:var(--radius-md);padding:var(--gap);text-align:center;background:var(--primary-light);transition:all .2s">
                                <div style="font-size:2rem;margin-bottom:6px">⏰</div>
                                <div style="font-weight:700;color:var(--primary)">Par heure</div>
                                <div style="font-size:.8rem;color:var(--text-muted)"><?= formatPrice($scooter['price_hour']) ?> / h</div>
                            </div>
                        </label>
                        <label style="cursor:pointer">
                            <input type="radio" name="duration_type" value="day" style="display:none">
                            <div class="duration-option" id="opt_day"
                                 style="border:2px solid var(--border);border-radius:var(--radius-md);padding:var(--gap);text-align:center;transition:all .2s">
                                <div style="font-size:2rem;margin-bottom:6px">📅</div>
                                <div style="font-weight:700">Par jour</div>
                                <div style="font-size:.8rem;color:var(--text-muted)"><?= formatPrice($scooter['price_day']) ?> / j</div>
                            </div>
                        </label>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="duration_value">
                                Durée <span class="form-required">*</span>
                            </label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="duration_value"
                                       name="duration_value" value="1" min="1" max="24" required>
                                <span class="input-addon" id="duration_label">heure(s)</span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="start_time">
                                Date de début <span class="form-required">*</span>
                            </label>
                            <input type="datetime-local" class="form-control" id="start_time"
                                   name="start_time" required>
                        </div>
                    </div>

                    <div style="background:var(--gray-50);border-radius:var(--radius);padding:var(--gap-sm) var(--gap);font-size:.875rem;color:var(--text-muted)">
                        📅 Fin estimée : <strong id="end_time_display">—</strong>
                    </div>
                </div>
            </div>

            <!-- Étape 2 : Paiement -->
            <div class="card" style="margin-bottom:var(--gap-md)">
                <div class="card-header">
                    <span class="card-title">💳 Étape 2 – Mode de paiement</span>
                </div>
                <div class="card-body">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--gap-sm);margin-bottom:var(--gap)">
                        <label style="cursor:pointer">
                            <input type="radio" name="payment_method" value="card" checked style="display:none">
                            <div style="border:2px solid var(--primary);border-radius:var(--radius);padding:var(--gap);text-align:center;background:var(--primary-light)" id="pay_card">
                                <div style="font-size:1.5rem">💳</div>
                                <div style="font-weight:600;font-size:.9rem;color:var(--primary)">Carte bancaire</div>
                            </div>
                        </label>
                        <label style="cursor:pointer">
                            <input type="radio" name="payment_method" value="cash" style="display:none">
                            <div style="border:2px solid var(--border);border-radius:var(--radius);padding:var(--gap);text-align:center" id="pay_cash">
                                <div style="font-size:1.5rem">💵</div>
                                <div style="font-weight:600;font-size:.9rem">Espèces</div>
                            </div>
                        </label>
                    </div>

                    <!-- Champs carte -->
                    <div id="card_fields">
                        <div class="form-group">
                            <label class="form-label">Numéro de carte</label>
                            <input class="form-control" type="text" id="card_number"
                                   placeholder="1234 5678 9012 3456" maxlength="19">
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Expiration</label>
                                <input class="form-control" type="text" id="card_expiry" placeholder="MM/YY" maxlength="5">
                            </div>
                            <div class="form-group">
                                <label class="form-label">CVV</label>
                                <input class="form-control" type="text" placeholder="123" maxlength="3">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Nom sur la carte</label>
                            <input class="form-control" type="text" placeholder="JEAN DUPONT">
                        </div>
                        <div style="background:var(--info-light);border-radius:var(--radius);padding:var(--gap-sm) var(--gap);font-size:.8rem;color:var(--info)">
                            🔒 Paiement simulé – Aucune vraie transaction effectuée.
                        </div>
                    </div>

                    <div id="cash_message" style="display:none;background:var(--warning-light);border-radius:var(--radius);padding:var(--gap);font-size:.875rem;color:var(--warning)">
                        💵 Paiement en espèces à régler en agence au moment du retrait de la trottinette.
                    </div>
                </div>
            </div>

            <!-- Submit -->
            <button type="submit" class="btn btn-primary btn-full btn-lg">
                ✅ Confirmer la réservation – <span id="submit_price">–</span>
            </button>
        </form>

        <!-- ── Récapitulatif ──────────────────────────────── -->
        <div style="position:sticky;top:calc(var(--navbar-h) + 16px)">
            <div class="card">
                <div class="card-header">
                    <span class="card-title">📋 Récapitulatif</span>
                </div>
                <div class="card-body">
                    <!-- Trottinette -->
                    <div style="display:flex;gap:var(--gap);align-items:center;padding-bottom:var(--gap);border-bottom:1px solid var(--border);margin-bottom:var(--gap)">
                        <div style="width:60px;height:60px;background:var(--gray-100);border-radius:var(--radius);display:flex;align-items:center;justify-content:center;font-size:2.2rem;flex-shrink:0">🛴</div>
                        <div>
                            <div style="font-weight:700"><?= e($scooter['model']) ?></div>
                            <div style="font-size:.8rem;color:var(--text-muted)"><?= e($scooter['code']) ?></div>
                            <div style="font-size:.8rem;color:var(--text-muted)">📍 <?= e($scooter['location']) ?></div>
                            <span class="badge badge-success" style="margin-top:4px">Disponible</span>
                        </div>
                    </div>

                    <!-- Prix cachés pour JS -->
                    <span id="price_hour" data-price="<?= $scooter['price_hour'] ?>" style="display:none"></span>
                    <span id="price_day"  data-price="<?= $scooter['price_day'] ?>"  style="display:none"></span>

                    <!-- Infos -->
                    <div style="display:grid;gap:var(--gap-sm);font-size:.875rem">
                        <div style="display:flex;justify-content:space-between">
                            <span class="text-muted">⚡ Batterie</span>
                            <strong><?= batteryIcon($scooter['battery_level']) ?></strong>
                        </div>
                        <div style="display:flex;justify-content:space-between">
                            <span class="text-muted">🚀 Vitesse max</span>
                            <strong><?= $scooter['max_speed'] ?> km/h</strong>
                        </div>
                        <div style="display:flex;justify-content:space-between">
                            <span class="text-muted">📏 Autonomie</span>
                            <strong><?= $scooter['range_km'] ?> km</strong>
                        </div>
                        <div style="display:flex;justify-content:space-between">
                            <span class="text-muted">💰 Tarif horaire</span>
                            <strong class="text-primary"><?= formatPrice($scooter['price_hour']) ?>/h</strong>
                        </div>
                        <div style="display:flex;justify-content:space-between">
                            <span class="text-muted">📅 Tarif journée</span>
                            <strong class="text-primary"><?= formatPrice($scooter['price_day']) ?>/j</strong>
                        </div>
                    </div>

                    <div style="border-top:2px solid var(--border);margin:var(--gap) 0;padding-top:var(--gap)">
                        <div style="display:flex;justify-content:space-between;align-items:center">
                            <span style="font-weight:700;font-size:1rem">Total estimé</span>
                            <span id="booking_total" style="font-size:1.6rem;font-weight:800;color:var(--primary)">–</span>
                        </div>
                    </div>

                    <div style="background:var(--success-light);border-radius:var(--radius);padding:var(--gap-sm) var(--gap);font-size:.8rem;color:var(--success)">
                        ✅ Annulation gratuite jusqu'à 1h avant le début
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Sync visual des options de durée
document.querySelectorAll('input[name="duration_type"]').forEach((r) => {
    r.addEventListener('change', () => {
        const isHour = r.value === 'hour';
        document.getElementById('opt_hour').style.borderColor = isHour ? 'var(--primary)' : 'var(--border)';
        document.getElementById('opt_hour').style.background  = isHour ? 'var(--primary-light)' : '';
        document.getElementById('opt_day').style.borderColor  = !isHour ? 'var(--primary)' : 'var(--border)';
        document.getElementById('opt_day').style.background   = !isHour ? 'var(--primary-light)' : '';
    });
});
// Sync visual paiement
document.querySelectorAll('input[name="payment_method"]').forEach((r) => {
    r.addEventListener('change', () => {
        const isCard = r.value === 'card';
        document.getElementById('pay_card').style.borderColor = isCard ? 'var(--primary)' : 'var(--border)';
        document.getElementById('pay_card').style.background  = isCard ? 'var(--primary-light)' : '';
        document.getElementById('pay_cash').style.borderColor = !isCard ? 'var(--primary)' : 'var(--border)';
        document.getElementById('pay_cash').style.background  = !isCard ? 'var(--primary-light)' : '';
        document.getElementById('cash_message').style.display = isCard ? 'none' : '';
    });
});
// Sync bouton submit avec prix
const obs = new MutationObserver(() => {
    const t = document.getElementById('booking_total').textContent;
    document.getElementById('submit_price').textContent = t;
});
obs.observe(document.getElementById('booking_total'), { childList: true, characterData: true, subtree: true });
</script>

<?php
$extraJs = ['booking.js'];
require_once __DIR__ . '/../includes/footer.php';
?>
