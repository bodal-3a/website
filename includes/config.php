<?php
/**
 * ============================================================
 * Configuration principale de l'application
 * ScooterRent Pro – Système de Location de Trottinettes
 * Région : Berrechid, Maroc
 * ============================================================
 */

// ── Environnement ─────────────────────────────────────────────
define('APP_ENV',     'development');   // 'development' | 'production'
define('APP_NAME',    'ScooterRent Pro');
define('APP_VERSION', '1.0.0');
define('APP_URL',     'http://localhost/scooter-rental');

// ── Informations entreprise ────────────────────────────────────
define('COMPANY_ADDRESS',  'Avenue Mohammed V, Berrechid');
define('COMPANY_CITY',     'Berrechid 26100, Maroc');
define('COMPANY_PHONE',    '+212639220561');
define('COMPANY_EMAIL',    'info@scooterrent.ma');
define('COMPANY_RC',       'RC-BRRCHD-2024-001');
define('COMPANY_ICE',      '002345678000056');

// ── Base de données ────────────────────────────────────────────
define('DB_HOST',     'localhost');
define('DB_PORT',     3306);
define('DB_NAME',     'scooter_rental');
define('DB_USER',     'root');
define('DB_PASS',     '');
define('DB_CHARSET',  'utf8mb4');

// ── Session ────────────────────────────────────────────────────
define('SESSION_NAME',     'scooterrent_sess');
define('SESSION_LIFETIME', 3600 * 8);   // 8 heures

// ── Sécurité ───────────────────────────────────────────────────
define('BCRYPT_COST',    12);
define('TOKEN_LENGTH',   32);
define('MAX_LOGIN_ATTEMPTS', 5);

// ── Chemins ────────────────────────────────────────────────────
define('ROOT_PATH',     dirname(__DIR__));
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('PAGES_PATH',    ROOT_PATH . '/pages');
define('ASSETS_PATH',   ROOT_PATH . '/assets');
define('UPLOADS_PATH',  ROOT_PATH . '/assets/images/uploads');

// ── Devises et tarifs ──────────────────────────────────────────
define('CURRENCY_SYMBOL', 'DH');
define('CURRENCY_CODE',   'MAD');
define('MIN_RENTAL_HOURS', 1);
define('MAX_RENTAL_DAYS',  30);

// ── Affichage des erreurs (dev uniquement) ─────────────────────
if (APP_ENV === 'development') {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
    ini_set('log_errors', 1);
    ini_set('error_log', ROOT_PATH . '/logs/error.log');
}

// ── Fuseau horaire ─────────────────────────────────────────────
date_default_timezone_set('Africa/Casablanca');

// ── Démarrage sécurisé de la session ──────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => false,    // true en HTTPS
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}
