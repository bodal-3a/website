<?php
/**
 * UTILITY FUNCTIONS
 * Common functions used across the application
 */

/**
 * Format currency
 */
function formatCurrency($amount) {
    return number_format($amount, 2, ',', ' ') . ' DH';
}

/**
 * Format date
 */
function formatDate($date) {
    if (empty($date)) return '-';
    $datetime = new DateTime($date);
    return $datetime->format('d/m/Y H:i');
}

/**
 * Get rental status badge
 */
function getRentalStatusBadge($status) {
    $colors = [
        'En cours' => 'status-ongoing',
        'Terminé' => 'status-completed',
        'Annulé' => 'status-cancelled'
    ];
    $class = $colors[$status] ?? 'status-default';
    return "<span class='badge {$class}'>{$status}</span>";
}

/**
 * Get scooter status badge
 */
function getScooterStatusBadge($status) {
    $colors = [
        'Disponible' => 'status-available',
        'Louée' => 'status-rented',
        'En maintenance' => 'status-maintenance',
        'Endommagée' => 'status-damaged'
    ];
    $class = $colors[$status] ?? 'status-default';
    return "<span class='badge {$class}'>{$status}</span>";
}

/**
 * Get payment status badge
 */
function getPaymentStatusBadge($status) {
    $colors = [
        'Payé' => 'status-paid',
        'Non payé' => 'status-unpaid',
        'Remboursé' => 'status-refunded'
    ];
    $class = $colors[$status] ?? 'status-default';
    return "<span class='badge {$class}'>{$status}</span>";
}

/**
 * Escape HTML
 */
function escape($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect
 */
function redirect($url) {
    header('Location: ' . $url);
    exit();
}

/**
 * Get rental duration in hours
 */
function getRentalDuration($start, $end) {
    if (empty($end)) return '-';
    $start_dt = new DateTime($start);
    $end_dt = new DateTime($end);
    $interval = $start_dt->diff($end_dt);
    return $interval->h . 'h ' . $interval->i . 'min';
}

/**
 * Calculate rental price
 */
function calculateRentalPrice($startDate, $endDate, $pricePerHour) {
    $start = new DateTime($startDate);
    $end = new DateTime($endDate);
    $diff = $start->diff($end);
    
    // Calculate total hours
    $hours = $diff->days * 24 + $diff->h;
    $minutes = $diff->i;
    
    // Round up to nearest hour if there are minutes
    if ($minutes > 0) $hours += 1;
    
    return $hours * $pricePerHour;
}

/**
 * Get user stats
 */
function getUserStats($conn, $userId) {
    $stats = [
        'total_rentals' => 0,
        'active_rentals' => 0,
        'total_spent' => 0
    ];

    // Total rentals
    $query = "SELECT COUNT(*) as count FROM rentals WHERE user_id = $userId";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    $stats['total_rentals'] = $row['count'];

    // Active rentals
    $query = "SELECT COUNT(*) as count FROM rentals WHERE user_id = $userId AND status = 'En cours'";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    $stats['active_rentals'] = $row['count'];

    // Total spent
    $query = "SELECT SUM(amount) as total FROM payments WHERE user_id = $userId AND status = 'Payé'";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    $stats['total_spent'] = $row['total'] ?? 0;

    return $stats;
}

/**
 * Get admin stats
 */
function getAdminStats($conn) {
    $stats = [
        'total_scooters' => 0,
        'available_scooters' => 0,
        'maintenance_scooters' => 0,
        'total_rentals' => 0,
        'total_revenue' => 0,
        'total_users' => 0
    ];

    // Total scooters
    $query = "SELECT COUNT(*) as count FROM scooters";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    $stats['total_scooters'] = $row['count'];

    // Available scooters
    $query = "SELECT COUNT(*) as count FROM scooters WHERE status = 'Disponible'";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    $stats['available_scooters'] = $row['count'];

    // Maintenance scooters
    $query = "SELECT COUNT(*) as count FROM scooters WHERE status = 'En maintenance' OR status = 'Endommagée'";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    $stats['maintenance_scooters'] = $row['count'];

    // Total rentals
    $query = "SELECT COUNT(*) as count FROM rentals";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    $stats['total_rentals'] = $row['count'];

    // Total revenue
    $query = "SELECT SUM(amount) as total FROM payments WHERE status = 'Payé'";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    $stats['total_revenue'] = $row['total'] ?? 0;

    // Total users
    $query = "SELECT COUNT(*) as count FROM users WHERE role = 'user'";
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    $stats['total_users'] = $row['count'];

    return $stats;
}
?>
