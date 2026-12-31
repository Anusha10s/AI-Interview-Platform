<?php
/**
 * Application Configuration
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

// Error reporting: E_ALL for development, error logging for production
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../error.log');

// Application metadata
define('APP_NAME', 'AI Interview');
define('APP_TAGLINE', 'Practice Smarter. Interview Better.');
define('APP_VERSION', '1.0.0');

// Environment & Base URL Auto-detection
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));

// Detect base URL accurately for XAMPP htdocs subdirectory
$basePath = '/AI-Interview-Platform';
if (strpos($scriptDir, '/AI-Interview-Platform') !== false) {
    $parts = explode('/AI-Interview-Platform', $scriptDir);
    $basePath = $parts[0] . '/AI-Interview-Platform';
}
define('BASE_URL', rtrim($protocol . $host . $basePath, '/'));

// Session constants
define('SESSION_LIFETIME', 86400); // 24 hours
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 15);

// AI Configuration
// Provide your Google Gemini API key here or via .env file
define('GEMINI_API_KEY', getenv('GEMINI_API_KEY') ?: '');
define('GEMINI_MODEL', 'gemini-1.5-flash');

// Adaptive Interview Thresholds
define('ADAPTIVE_SCORE_INCREASE', 80.0);
define('ADAPTIVE_SCORE_MAINTAIN', 60.0);
define('WEAK_SKILL_THRESHOLD', 60.0);
define('STRONG_SKILL_THRESHOLD', 80.0);
