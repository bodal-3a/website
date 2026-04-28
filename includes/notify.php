<?php
/**
 * ScootBladi — Notification helpers
 * Wraps notification creation safely (no crash if table missing)
 */
if (!function_exists('createNotification')) {
    function createNotification($conn, $userId, $title, $message, $type = 'info', $link = '') {
        // Check if notifications table exists
        $t = $conn->query("SHOW TABLES LIKE 'notifications'");
        if (!$t || $t->num_rows === 0) return false;

        $title   = $conn->real_escape_string($title);
        $message = $conn->real_escape_string($message);
        $type    = $conn->real_escape_string($type);
        $link    = $conn->real_escape_string($link);
        $conn->query("INSERT INTO notifications (user_id, title, message, type, link, is_read, created_at)
                      VALUES ($userId, '$title', '$message', '$type', '$link', 0, NOW())");
        return $conn->affected_rows > 0;
    }
}

if (!function_exists('notifyPaymentRecorded')) {
    function notifyPaymentRecorded($conn, $userId, $rentalId, $amount) {
        return createNotification(
            $conn, $userId,
            '✅ Paiement confirmé',
            sprintf('Votre paiement de %.2f DH pour la location #%05d a été enregistré.', $amount, $rentalId),
            'payment',
            '/scooter-rental/payments.php'
        );
    }
}

if (!function_exists('notifyRentalComplete')) {
    function notifyRentalComplete($conn, $userId, $rentalId, $scooterName) {
        return createNotification(
            $conn, $userId,
            '🛴 Location terminée',
            sprintf('Votre location #%05d (%s) est maintenant terminée. Merci !', $rentalId, $scooterName),
            'rental',
            '/scooter-rental/documents.php'
        );
    }
}

if (!function_exists('notifyBookingConfirmed')) {
    function notifyBookingConfirmed($conn, $userId, $rentalId, $scooterName) {
        return createNotification(
            $conn, $userId,
            '✅ Réservation confirmée',
            sprintf('Votre réservation #%05d pour "%s" est confirmée. Bonne route !', $rentalId, $scooterName),
            'booking',
            '/scooter-rental/documents.php?rental_id=' . $rentalId
        );
    }
}

if (!function_exists('notifyContractGenerated')) {
    function notifyContractGenerated($conn, $userId, $rentalId) {
        return createNotification(
            $conn, $userId,
            '📄 Contrat disponible',
            sprintf('Votre contrat de location #%05d est prêt à être consulté et téléchargé.', $rentalId),
            'document',
            '/scooter-rental/contrat.php?rental_id=' . $rentalId
        );
    }
}

if (!function_exists('notifyScooterReady')) {
    function notifyScooterReady($conn, $userId, $scooterName) {
        return createNotification(
            $conn, $userId,
            '🛴 Scooter prêt !',
            sprintf('Votre scooter "%s" est prêt à être utilisé. Profitez bien de votre trajet !', $scooterName),
            'info',
            '/scooter-rental/dashboard.php'
        );
    }
}
