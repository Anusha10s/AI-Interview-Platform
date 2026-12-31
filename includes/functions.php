<?php
/**
 * Global Utility Functions
 * AI INTERVIEW — Single Source of Truth Functions
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

/**
 * Escape HTML output to prevent XSS attacks
 */
function e(?string $string): string {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitize text input string
 */
function sanitize(?string $string): string {
    return trim(strip_tags($string ?? ''));
}

/**
 * Record an entry into activity_logs
 */
function log_activity(?int $userId, string $action, string $description): void {
    try {
        $db = getDB();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 255);

        $stmt = $db->prepare("
            INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent)
            VALUES (:uid, :action, :desc, :ip, :ua)
        ");
        $stmt->execute([
            ':uid'    => $userId,
            ':action' => $action,
            ':desc'   => $description,
            ':ip'     => $ip,
            ':ua'     => $ua
        ]);
    } catch (Exception $e) {
        error_log("Activity log failure: " . $e->getMessage());
    }
}

/**
 * Format datetime into user-friendly string
 */
function format_date(?string $datetime, string $format = 'M d, Y h:i A'): string {
    if (empty($datetime)) return 'Never';
    return date($format, strtotime($datetime));
}

/**
 * Render visual badge for interview difficulty
 */
function difficulty_badge(string|int $difficulty): string {
    $diffStr = is_numeric($difficulty) ? ($difficulty == 1 ? 'Beginner' : ($difficulty == 2 ? 'Intermediate' : 'Advanced')) : $difficulty;
    return match (strtolower($diffStr)) {
        'beginner'     => '<span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-shield-check me-1"></i>Beginner</span>',
        'intermediate' => '<span class="badge bg-warning-subtle text-warning border border-warning-subtle"><i class="bi bi-shield me-1"></i>Intermediate</span>',
        'advanced'     => '<span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="bi bi-shield-slash me-1"></i>Advanced</span>',
        'adaptive'     => '<span class="badge bg-primary-subtle text-primary border border-primary-subtle"><i class="bi bi-cpu me-1"></i>Adaptive</span>',
        default        => '<span class="badge bg-secondary">' . e($diffStr) . '</span>'
    };
}

/**
 * Render visual badge for score rating
 */
function score_badge(float $score): string {
    if ($score >= 80) {
        return '<span class="badge bg-success"><i class="bi bi-trophy-fill me-1"></i>' . number_format($score, 1) . '%</span>';
    } elseif ($score >= 60) {
        return '<span class="badge bg-primary">' . number_format($score, 1) . '%</span>';
    } elseif ($score >= 40) {
        return '<span class="badge bg-warning text-dark">' . number_format($score, 1) . '%</span>';
    } else {
        return '<span class="badge bg-danger">' . number_format($score, 1) . '%</span>';
    }
}

/**
 * Render interview status badge
 */
function status_badge(string $status): string {
    return match ($status) {
        'completed'   => '<span class="badge bg-success-subtle text-success border border-success-subtle">Completed</span>',
        'in_progress' => '<span class="badge bg-info-subtle text-info border border-info-subtle">In Progress</span>',
        'abandoned'   => '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Abandoned</span>',
        default       => '<span class="badge bg-light text-dark">' . e($status) . '</span>'
    };
}

/**
 * Calculate streak based on daily completed interview dates
 */
function calculate_user_streak(int $userId): int {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT DISTINCT DATE(completed_at) as cdate
        FROM interviews
        WHERE user_id = :uid AND status = 'completed' AND completed_at IS NOT NULL
        ORDER BY cdate DESC
    ");
    $stmt->execute([':uid' => $userId]);
    $dates = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($dates)) return 0;

    $streak = 0;
    $today = new DateTime('today');
    $yesterday = (clone $today)->modify('-1 day');

    $firstDate = new DateTime($dates[0]);
    if ($firstDate != $today && $firstDate != $yesterday) {
        return 0; // Streak broken
    }

    $expectedDate = $firstDate;
    foreach ($dates as $dateStr) {
        $curDate = new DateTime($dateStr);
        if ($curDate == $expectedDate) {
            $streak++;
            $expectedDate->modify('-1 day');
        } else {
            break;
        }
    }

    return $streak;
}

/**
 * Calculate Deterministic Career Readiness Score (0 to 100%)
 * Documented Formula:
 * - Technical Average: 40%
 * - Communication & Clarity Average: 25%
 * - Practice Consistency / Completion Factor: 20%
 * - Skill Coverage Breadth: 15%
 */
function calculate_career_readiness_score(int $userId): float {
    $db = getDB();

    // 1. Technical & Communication averages from evaluations
    $stmt = $db->prepare("
        SELECT 
            AVG(e.technical_score) as avg_tech,
            AVG((e.clarity_score + e.communication_score) / 2) as avg_comm,
            COUNT(e.id) as total_answers
        FROM evaluations e
        JOIN answers a ON e.answer_id = a.id
        WHERE a.user_id = :uid
    ");
    $stmt->execute([':uid' => $userId]);
    $evalRow = $stmt->fetch();

    $avgTech = (float)($evalRow['avg_tech'] ?? 0);
    $avgComm = (float)($evalRow['avg_comm'] ?? 0);
    $totalAnswers = (int)($evalRow['total_answers'] ?? 0);

    if ($totalAnswers === 0) return 0.00;

    // 2. Completion Factor (up to 20 pts based on completed interviews)
    $stmt = $db->prepare("SELECT completed_interviews FROM user_stats WHERE user_id = :uid");
    $stmt->execute([':uid' => $userId]);
    $completedCount = (int)($stmt->fetchColumn() ?: 0);
    $consistencyFactor = min(20.0, $completedCount * 4.0); // 5 completed interviews grants full 20 pts

    // 3. Skill Coverage (up to 15 pts based on distinct skills attempted)
    $stmt = $db->prepare("SELECT COUNT(DISTINCT skill_id) FROM user_skill_scores WHERE user_id = :uid");
    $stmt->execute([':uid' => $userId]);
    $skillsCount = (int)($stmt->fetchColumn() ?: 0);
    $coverageFactor = min(15.0, $skillsCount * 3.0); // 5 distinct skills grants full 15 pts

    $readiness = ($avgTech * 0.40) + ($avgComm * 0.25) + $consistencyFactor + $coverageFactor;
    return round(min(100.0, max(0.0, $readiness)), 2);
}

/**
 * Check and award gamification badges
 */
function check_and_award_achievements(int $userId): array {
    $db = getDB();
    $awarded = [];

    // Check completed interviews count
    $stmt = $db->prepare("SELECT completed_interviews, current_streak, best_score FROM user_stats WHERE user_id = :uid");
    $stmt->execute([':uid' => $userId]);
    $stats = $stmt->fetch() ?: ['completed_interviews' => 0, 'current_streak' => 0, 'best_score' => 0];

    $checkBadge = function($badgeKey) use ($db, $userId, &$awarded) {
        $stmt = $db->prepare("
            SELECT a.id, a.badge_name 
            FROM achievements a 
            LEFT JOIN user_achievements ua ON a.id = ua.achievement_id AND ua.user_id = :uid
            WHERE a.badge_key = :key AND ua.id IS NULL
        ");
        $stmt->execute([':uid' => $userId, ':key' => $badgeKey]);
        $row = $stmt->fetch();
        if ($row) {
            $insert = $db->prepare("INSERT INTO user_achievements (user_id, achievement_id) VALUES (:uid, :aid)");
            $insert->execute([':uid' => $userId, ':aid' => $row['id']]);
            $awarded[] = $row['badge_name'];
        }
    };

    if ($stats['completed_interviews'] >= 1) $checkBadge('first_interview');
    if ($stats['current_streak'] >= 3) $checkBadge('streak_3');
    if ($stats['current_streak'] >= 5) $checkBadge('streak_5');
    if ($stats['best_score'] >= 80.0) $checkBadge('score_80_plus');
    if ($stats['completed_interviews'] >= 10) $checkBadge('ten_interviews');

    return $awarded;
}
