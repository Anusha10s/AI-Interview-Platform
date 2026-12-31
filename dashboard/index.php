<?php
/**
 * Candidate Dashboard
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notification.php';

require_login();

$user = current_user();
$userId = (int)$user['id'];
$db = getDB();

// 1. Fetch Candidate Stats (or calculate on the fly if missing)
$statStmt = $db->prepare("SELECT * FROM user_stats WHERE user_id = :uid LIMIT 1");
$statStmt->execute([':uid' => $userId]);
$stats = $statStmt->fetch() ?: [
    'total_interviews'       => 0,
    'completed_interviews'   => 0,
    'average_score'          => 0.00,
    'best_score'             => 0.00,
    'current_streak'         => 0,
    'career_readiness_score' => 0.00
];

// 2. Fetch Recent 5 Interviews
$intStmt = $db->prepare("
    SELECT * FROM interviews 
    WHERE user_id = :uid 
    ORDER BY started_at DESC 
    LIMIT 5
");
$intStmt->execute([':uid' => $userId]);
$recentInterviews = $intStmt->fetchAll();

// 3. Fetch Detected Weak Areas (status = 'weak' OR avg < 60)
$weakStmt = $db->prepare("
    SELECT topic, average_score 
    FROM user_skill_scores 
    WHERE user_id = :uid AND (status = 'weak' OR average_score < 60)
    ORDER BY average_score ASC 
    LIMIT 5
");
$weakStmt->execute([':uid' => $userId]);
$weakAreas = $weakStmt->fetchAll();

// 4. Fetch Detected Strong Areas (status = 'strong' OR avg >= 80)
$strongStmt = $db->prepare("
    SELECT topic, average_score 
    FROM user_skill_scores 
    WHERE user_id = :uid AND (status = 'strong' OR average_score >= 80)
    ORDER BY average_score DESC 
    LIMIT 5
");
$strongStmt->execute([':uid' => $userId]);
$strongAreas = $strongStmt->fetchAll();

// 5. Fetch Top Unresolved Recommendation
$recStmt = $db->prepare("
    SELECT * FROM recommendations 
    WHERE user_id = :uid AND is_resolved = 0 
    ORDER BY priority DESC, created_at DESC 
    LIMIT 1
");
$recStmt->execute([':uid' => $userId]);
$topRecommendation = $recStmt->fetch();

// 6. Fetch Recent Notifications
$notifs = get_recent_notifications($userId, 4);

$pageTitle = 'Candidate Dashboard — AI Interview';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <!-- Top Welcome Banner -->
    <div class="card bg-dark text-white border-0 shadow-sm p-4 mb-4" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);">
        <div class="row align-items-center">
            <div class="col-md-8">
                <span class="badge bg-primary px-3 py-1 mb-2 font-monospace">Candidate Portal</span>
                <h2 class="fw-bold mb-1">Welcome back, <?= e($user['full_name']) ?>! 👋</h2>
                <p class="text-light opacity-75 mb-0">
                    Targeting: <strong><?= e($user['career_goal']) ?></strong> &bull; Experience: <strong><?= e($user['experience_level']) ?></strong> &bull; Skill: <strong><?= e($user['primary_technology']) ?></strong>
                </p>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <a href="<?= BASE_URL ?>/dashboard/start-interview.php" class="btn btn-primary btn-lg shadow-sm">
                    <i class="bi bi-play-circle-fill me-2"></i>Start New Interview
                </a>
            </div>
        </div>
    </div>

    <!-- Stat Metric Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-2">
            <div class="card stat-card p-3 h-100">
                <small class="text-muted text-uppercase fw-semibold">Total Sessions</small>
                <h3 class="fw-bold my-1 text-primary"><?= (int)$stats['total_interviews'] ?></h3>
                <small class="text-secondary"><?= (int)$stats['completed_interviews'] ?> Completed</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-2">
            <div class="card stat-card p-3 h-100" style="border-left-color: #10b981;">
                <small class="text-muted text-uppercase fw-semibold">Average Score</small>
                <h3 class="fw-bold my-1 text-success"><?= number_format((float)$stats['average_score'], 1) ?>%</h3>
                <small class="text-secondary">Across all mocks</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-2">
            <div class="card stat-card p-3 h-100" style="border-left-color: #f59e0b;">
                <small class="text-muted text-uppercase fw-semibold">Best Score</small>
                <h3 class="fw-bold my-1 text-warning"><?= number_format((float)$stats['best_score'], 1) ?>%</h3>
                <small class="text-secondary">Personal record</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card p-3 h-100" style="border-left-color: #ef4444;">
                <small class="text-muted text-uppercase fw-semibold">Practice Streak</small>
                <h3 class="fw-bold my-1 text-danger">
                    <i class="bi bi-fire me-1"></i><?= (int)$stats['current_streak'] ?> <span class="fs-6 text-muted">Days</span>
                </h3>
                <small class="text-secondary"><?= $stats['current_streak'] > 0 ? 'Keep it burning!' : 'Complete an interview today' ?></small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card p-3 h-100" style="border-left-color: #06b6d4;">
                <small class="text-muted text-uppercase fw-semibold">Career Readiness</small>
                <h3 class="fw-bold my-1 text-info"><?= number_format((float)$stats['career_readiness_score'], 1) ?>%</h3>
                <div class="progress mt-1">
                    <div class="progress-bar bg-info" style="width: <?= min(100, (float)$stats['career_readiness_score']) ?>%;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Middle Row: Recent Interviews & Weak/Strong Areas -->
    <div class="row g-4 mb-4">
        <!-- Recent Interviews Table -->
        <div class="col-lg-8">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0"><i class="bi bi-journal-text me-2 text-primary"></i>Recent Interviews</h5>
                    <a href="<?= BASE_URL ?>/dashboard/interviews.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Difficulty</th>
                                <th>Score</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentInterviews)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary"></i>
                                        You haven't started any interviews yet.
                                        <div class="mt-2">
                                            <a href="<?= BASE_URL ?>/dashboard/start-interview.php" class="btn btn-sm btn-primary">Start Your First Interview</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentInterviews as $int): ?>
                                    <tr>
                                        <td class="small"><?= format_date($int['started_at'], 'M d, Y') ?></td>
                                        <td>
                                            <span class="fw-semibold"><?= e($int['interview_type']) ?></span>
                                            <div class="text-muted small"><?= e($int['technology']) ?></div>
                                        </td>
                                        <td><?= difficulty_badge($int['target_difficulty']) ?></td>
                                        <td>
                                            <?php if ($int['status'] === 'completed' && $int['final_score'] !== null): ?>
                                                <?= score_badge((float)$int['final_score']) ?>
                                            <?php else: ?>
                                                <span class="text-muted">&mdash;</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= status_badge($int['status']) ?></td>
                                        <td class="text-end">
                                            <?php if ($int['status'] === 'completed'): ?>
                                                <a href="<?= BASE_URL ?>/dashboard/results.php?id=<?= $int['id'] ?>" class="btn btn-sm btn-outline-primary">Results</a>
                                            <?php else: ?>
                                                <a href="<?= BASE_URL ?>/dashboard/interview.php?id=<?= $int['id'] ?>" class="btn btn-sm btn-warning">Resume</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Weak & Strong Areas Panel -->
        <div class="col-lg-4">
            <!-- Weak Areas Card -->
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold text-danger mb-0">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>Identified Weak Areas
                    </h6>
                </div>
                <div class="card-body">
                    <?php if (empty($weakAreas)): ?>
                        <p class="small text-muted mb-0">No weak topics detected yet! Complete more interviews to reveal focus areas.</p>
                    <?php else: ?>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($weakAreas as $wa): ?>
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle p-2">
                                    <?= e($wa['topic']) ?> <small>(<?= number_format((float)$wa['average_score'], 0) ?>%)</small>
                                </span>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-3">
                            <a href="<?= BASE_URL ?>/dashboard/recommendations.php" class="small text-decoration-none fw-semibold">
                                View Action Plan <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Strong Areas Card -->
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold text-success mb-0">
                        <i class="bi bi-patch-check-fill me-2"></i>Strongest Competencies
                    </h6>
                </div>
                <div class="card-body">
                    <?php if (empty($strongAreas)): ?>
                        <p class="small text-muted mb-0">Complete interviews to benchmark your strongest topics.</p>
                    <?php else: ?>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($strongAreas as $sa): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle p-2">
                                    <?= e($sa['topic']) ?> <small>(<?= number_format((float)$sa['average_score'], 0) ?>%)</small>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Top AI Coach Recommendation -->
            <?php if ($topRecommendation): ?>
                <div class="card border-primary shadow-sm bg-primary-subtle">
                    <div class="card-body">
                        <h6 class="fw-bold text-primary mb-1"><i class="bi bi-lightbulb me-1"></i>AI Coach Recommendation</h6>
                        <p class="small text-dark mb-2"><?= e($topRecommendation['recommendation_text']) ?></p>
                        <a href="<?= BASE_URL ?>/dashboard/recommendations.php" class="btn btn-sm btn-primary">Practice Now</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
