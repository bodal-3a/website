<?php
/**
 * ============================================================
 * Page : Retour de trottinette
 * ============================================================
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$bookingId = (int)($_GET['id'] ?? 0);
$booking   = $bookingId
    ? dbFetchOne("SELECT * FROM bookings WHERE id = :id AND user_id = :uid AND status = 'active'",
                 [':id' => $bookingId, ':uid' => currentUserId()])
    : null;

if (!$booking) {
    setFlash('error', 'Réservation introuvable ou déjà terminée.');
    redirect('pages/my-rentals.php');
}

db()->beginTransaction();
try {
    dbUpdate('bookings', ['status' => 'completed', 'end_time' => date('Y-m-d H:i:s')], 'id = :id', [':id' => $bookingId]);
    dbUpdate('scooters', ['status' => 'available'], 'id = :id', [':id' => $booking['scooter_id']]);
    db()->commit();
    setFlash('success', '✅ Trottinette retournée avec succès. Merci !');
} catch (Exception $e) {
    db()->rollBack();
    setFlash('error', 'Erreur lors du retour. Veuillez contacter le support.');
}

redirect('pages/my-rentals.php');
