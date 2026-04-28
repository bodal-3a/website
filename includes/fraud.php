<?php
/**
 * ScootBladi — Fraud Detection Helpers (Safe stub if no fraud_flags table)
 */

if (!function_exists('detectRapidBooking')) {
    function detectRapidBooking($conn, $userId, $maxBookings = 3, $withinMinutes = 10) {
        $t = $conn->query("SHOW TABLES LIKE 'fraud_flags'");
        if (!$t || $t->num_rows === 0) return false;
        $r = $conn->query("SELECT COUNT(*) as c FROM rentals WHERE user_id=$userId AND created_at >= DATE_SUB(NOW(), INTERVAL $withinMinutes MINUTE)");
        return $r && (int)$r->fetch_assoc()['c'] >= $maxBookings;
    }
}

if (!function_exists('detectDoubleBooking')) {
    function detectDoubleBooking($conn, $scooterId, $startDate, $endDate) {
        $s = $conn->real_escape_string($startDate);
        $e = $conn->real_escape_string($endDate);
        $r = $conn->query("SELECT COUNT(*) as c FROM rentals
                           WHERE scooter_id=$scooterId AND status='En cours'
                           AND NOT (end_date <= '$s' OR start_date >= '$e')");
        return $r && (int)$r->fetch_assoc()['c'] > 0;
    }
}

if (!function_exists('isUserFlagged')) {
    function isUserFlagged($conn, $userId) {
        $t = $conn->query("SHOW TABLES LIKE 'fraud_flags'");
        if (!$t || $t->num_rows === 0) return false;
        $r = $conn->query("SELECT COUNT(*) as c FROM fraud_flags WHERE user_id=$userId AND severity='high' AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
        return $r && (int)$r->fetch_assoc()['c'] >= 3;
    }
}

if (!function_exists('logFraudFlag')) {
    function logFraudFlag($conn, $userId, $reason, $severity = 'medium') {
        $t = $conn->query("SHOW TABLES LIKE 'fraud_flags'");
        if (!$t || $t->num_rows === 0) return false;
        $r = $conn->real_escape_string($reason);
        $s = $conn->real_escape_string($severity);
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        return $conn->query("INSERT INTO fraud_flags (user_id, reason, severity, ip_address) VALUES ($userId, '$r', '$s', '$ip')");
    }
}

if (!function_exists('notifyFraudAlert')) {
    function notifyFraudAlert($conn, $adminId, $userId, $reason) {
        if (function_exists('createNotification'))
            createNotification($conn, $adminId, '🚨 Alerte fraude', "Utilisateur #$userId — $reason", 'fraud', '/scooter-rental/admin/analytics.php');
    }
}

if (!function_exists('getRecentFraudFlags')) {
    function getRecentFraudFlags($conn, $hours = 24, $limit = 10) {
        $t = $conn->query("SHOW TABLES LIKE 'fraud_flags'");
        if (!$t || $t->num_rows === 0) return [];
        $r = $conn->query("SELECT ff.*, u.name as user_name FROM fraud_flags ff LEFT JOIN users u ON ff.user_id=u.id WHERE ff.created_at >= DATE_SUB(NOW(), INTERVAL $hours HOUR) ORDER BY ff.created_at DESC LIMIT $limit");
        $res = [];
        if ($r) while ($row = $r->fetch_assoc()) $res[] = $row;
        return $res;
    }
}

if (!function_exists('getRecentLogins')) {
    function getRecentLogins($conn, $limit = 10) {
        $t = $conn->query("SHOW TABLES LIKE 'login_logs'");
        if (!$t || $t->num_rows === 0) return [];
        $r = $conn->query("SELECT ll.*, u.name as user_name FROM login_logs ll LEFT JOIN users u ON ll.user_id=u.id ORDER BY ll.created_at DESC LIMIT $limit");
        $res = [];
        if ($r) while ($row = $r->fetch_assoc()) $res[] = $row;
        return $res;
    }
}
