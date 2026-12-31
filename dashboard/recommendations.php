<?php
/**
 * AI Interview Coach & Personalized Improvement Plan
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

$user = current_user();
$userId = (int)$user['id'];
$db = getDB();

// 1. Fetch Latest Active 7-Day Improvement Plan
$planStmt = $db->prepare("
    SELECT * FROM improvement_plans 
    WHERE user_id = :uid AND status = 'active' 
    ORDER BY created_at DESC 
    LIMIT 1
");
$planStmt->execute([':uid' => $userId]);
$plan = $planStmt->fetch();
$planTasks = ($plan && !empty($plan['plan_data_json'])) ? json_decode($plan['plan_data_json'], true) : [];

// 2. Fetch Targeted Recommendations
$recStmt = $db->prepare("
    SELECT * FROM recommendations 
    WHERE user_id = :uid 
    ORDER BY is_resolved ASC, priority DESC, created_at DESC 
    LIMIT 10
");
$recStmt->execute([':uid' => $userId]);
$recommendations = $recStmt->fetchAll();

// 3. Fetch Weak Topics for AI Coach Dynamic Analysis
$weakStmt = $db->prepare("
    SELECT topic, average_score 
    FROM user_skill_scores 
    WHERE user_id = :uid AND (status = 'weak' OR average_score < 60)
    ORDER BY average_score ASC
");
$weakStmt->execute([':uid' => $userId]);
$weakTopics = $weakStmt->fetchAll();

// 4. Fetch Strong Topics
$strongStmt = $db->prepare("
    SELECT topic, average_score 
    FROM user_skill_scores 
    WHERE user_id = :uid AND (status = 'strong' OR average_score >= 80)
    ORDER BY average_score DESC
");
$strongStmt->execute([':uid' => $userId]);
$strongTopics = $strongStmt->fetchAll();

// Generate dynamic AI Coach statement based on real database metrics
$weakList = array_column($weakTopics, 'topic');
$strongList = array_column($strongTopics, 'topic');

$coachStatement = "";
if (!empty($weakList)) {
    $weakStr = implode(', ', array_slice($weakList, 0, 3));
    $coachStatement = "Based on your recent mock evaluations, your primary growth bottleneck is in <strong>{$weakStr}</strong>. While you exhibit solid aptitude in foundational areas, focusing practice on these specific concepts will dramatically accelerate your hiring readiness.";
} else {
    $coachStatement = "Your mock interview metrics demonstrate commendable consistency across key domains. Continue challenging yourself with Advanced Adaptive sessions to build rapid algorithmic and architectural recall.";
}

$pageTitle = 'AI Interview Coach & Study Plan — AI Interview';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <!-- Top Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-lightbulb-fill text-warning me-2"></i>AI Interview Coach</h3>
            <p class="text-muted small mb-0">Personalized mentorship, targeted weakness mitigation, and structured study plans.</p>
        </div>
        <a href="<?= BASE_URL ?>/dashboard/start-interview.php" class="btn btn-primary">
            <i class="bi bi-play-circle-fill me-1"></i> Start Practice Session
        </a>
    </div>

    <!-- AI Coach Briefing Card -->
    <div class="card border-0 shadow-sm p-4 mb-4 text-white" style="background: linear-gradient(135deg, #1e3a8a 0%, #0f172a 100%);">
        <div class="d-flex align-items-start gap-3">
            <div class="bg-primary p-3 rounded-circle d-none d-sm-block">
                <i class="bi bi-robot fs-2 text-white"></i>
            </div>
            <div>
                <span class="badge bg-info px-3 py-1 mb-2 font-monospace">Automated Coach Assessment</span>
                <h4 class="fw-bold mb-2">Strategy for <?= e($user['career_goal']) ?> Candidate</h4>
                <p class="lead fs-6 text-light opacity-90 mb-3">
                    <?= $coachStatement ?>
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <?php if (!empty($strongList)): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                            <i class="bi bi-check2 me-1"></i>Strong: <?= e(implode(', ', array_slice($strongList, 0, 2))) ?>
                        </span>
                    <?php endif; ?>
                    <?php if (!empty($weakList)): ?>
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                            <i class="bi bi-exclamation-triangle me-1"></i>Focus: <?= e(implode(', ', array_slice($weakList, 0, 2))) ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- 7-Day Improvement Plan Section -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="fw-bold mb-0">
                    <i class="bi bi-calendar2-week me-2 text-primary"></i>
                    <?= e($plan['plan_title'] ?? '7-Day Personalized Improvement Plan') ?>
                </h5>
                <small class="text-muted">Structured roadmap generated from your recent performance</small>
            </div>
            <span class="badge bg-primary-subtle text-primary">7-Day Sprint</span>
        </div>
        <div class="card-body p-4">
            <?php if (empty($planTasks)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-calendar-x fs-1 d-block mb-2 text-secondary"></i>
                    No active study plan generated yet. Complete a mock interview session to automatically formulate your personalized roadmap.
                    <div class="mt-3">
                        <a href="<?= BASE_URL ?>/dashboard/start-interview.php" class="btn btn-primary btn-sm">Start Interview Now</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($planTasks as $t): ?>
                        <div class="list-group-item px-0 py-3 d-flex align-items-start gap-3">
                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 42px; height: 42px;">
                                D<?= (int)($t['day'] ?? 1) ?>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <h6 class="fw-bold mb-0 text-dark"><?= e($t['title'] ?? 'Daily Milestone') ?></h6>
                                    <span class="badge bg-light text-secondary border"><?= e($t['topic'] ?? 'Technical Core') ?></span>
                                </div>
                                <p class="text-secondary small mb-0"><?= e($t['activity'] ?? '') ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Actionable Practice Recommendations -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0"><i class="bi bi-bullseye me-2 text-danger"></i>Targeted Action Items</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th>Focus Topic</th>
                            <th>Priority</th>
                            <th>Action Plan</th>
                            <th class="text-end">Practice</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recommendations)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">
                                    No active recommendations pending. Great job staying on top of your practice!
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recommendations as $rec): ?>
                                <tr>
                                    <td class="fw-semibold text-nowrap">
                                        <i class="bi bi-dot text-primary fs-4 align-middle"></i>
                                        <?= e($rec['topic']) ?>
                                    </td>
                                    <td>
                                        <?php if ($rec['priority'] === 'high'): ?>
                                            <span class="badge bg-danger">High</span>
                                        <?php elseif ($rec['priority'] === 'medium'): ?>
                                            <span class="badge bg-warning text-dark">Medium</span>
                                        <?php else: ?>
                                            <span class="badge bg-info">Low</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-secondary">
                                        <div class="fw-semibold text-dark"><?= e($rec['title']) ?></div>
                                        <?= e($rec['recommendation_text']) ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="<?= BASE_URL ?>/dashboard/start-interview.php" class="btn btn-sm btn-outline-primary">
                                            Practice Now
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
