<?php
/**
 * Administrator Control Panel
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

$db = getDB();

// 1. Platform Metric Totals
$totalUsers = (int)$db->query("SELECT COUNT(*) FROM users WHERE role_id = 2")->fetchColumn();
$activeUsers = (int)$db->query("SELECT COUNT(*) FROM users WHERE role_id = 2 AND account_status = 'active'")->fetchColumn();
$totalInterviews = (int)$db->query("SELECT COUNT(*) FROM interviews")->fetchColumn();
$completedInterviews = (int)$db->query("SELECT COUNT(*) FROM interviews WHERE status = 'completed'")->fetchColumn();
$platformAvgScore = round((float)$db->query("SELECT AVG(final_score) FROM interviews WHERE status = 'completed' AND final_score IS NOT NULL")->fetchColumn(), 1);
$totalQuestions = (int)$db->query("SELECT COUNT(*) FROM questions")->fetchColumn();

// 2. Most Practiced Skill
$topSkillStmt = $db->query("
    SELECT technology, COUNT(id) as count 
    FROM interviews 
    GROUP BY technology 
    ORDER BY count DESC 
    LIMIT 1
");
$topSkillRow = $topSkillStmt->fetch();
$topSkill = $topSkillRow['technology'] ?? 'Python';

// 3. Most Common Weak Skill
$weakSkillStmt = $db->query("
    SELECT topic, COUNT(id) as count 
    FROM user_skill_scores 
    WHERE status = 'weak' OR average_score < 60 
    GROUP BY topic 
    ORDER BY count DESC 
    LIMIT 1
");
$weakSkillRow = $weakSkillStmt->fetch();
$commonWeakSkill = $weakSkillRow['topic'] ?? 'SQL JOIN';

// 4. Recent Audit Logs
$logStmt = $db->query("
    SELECT a.*, u.full_name, u.email 
    FROM activity_logs a 
    LEFT JOIN users u ON a.user_id = u.id 
    ORDER BY a.created_at DESC 
    LIMIT 8
");
$recentLogs = $logStmt->fetchAll();

$pageTitle = 'Admin Control Panel — AI Interview';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <!-- Admin Top Banner -->
    <div class="card bg-dark text-white border-0 shadow-sm p-4 mb-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);">
        <div class="row align-items-center">
            <div class="col-md-8">
                <span class="badge bg-warning text-dark px-3 py-1 mb-2 font-monospace fw-bold">Admin Tier</span>
                <h2 class="fw-bold mb-1">System Management Overview</h2>
                <p class="text-light opacity-75 mb-0">Platform health, candidate telemetry, question repositories, and AI evaluation metrics.</p>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <div class="btn-group">
                    <a href="<?= BASE_URL ?>/admin/add-question.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-1"></i> Add Question
                    </a>
                    <a href="<?= BASE_URL ?>/admin/notifications.php" class="btn btn-outline-light">
                        <i class="bi bi-megaphone me-1"></i> Announcement
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Admin Metric Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card p-3 h-100" style="border-left-color: #3b82f6;">
                <small class="text-muted text-uppercase fw-semibold">Registered Candidates</small>
                <h3 class="fw-bold my-1 text-primary"><?= $totalUsers ?></h3>
                <small class="text-success fw-semibold"><i class="bi bi-check-circle me-1"></i><?= $activeUsers ?> Active</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card p-3 h-100" style="border-left-color: #10b981;">
                <small class="text-muted text-uppercase fw-semibold">Total Interviews</small>
                <h3 class="fw-bold my-1 text-success"><?= $totalInterviews ?></h3>
                <small class="text-muted"><?= $completedInterviews ?> Completed (<?= ($totalInterviews > 0 ? round(($completedInterviews/$totalInterviews)*100) : 0) ?>%)</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card p-3 h-100" style="border-left-color: #f59e0b;">
                <small class="text-muted text-uppercase fw-semibold">Platform Average Score</small>
                <h3 class="fw-bold my-1 text-warning"><?= $platformAvgScore ?>%</h3>
                <small class="text-muted">Global candidate average</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card p-3 h-100" style="border-left-color: #8b5cf6;">
                <small class="text-muted text-uppercase fw-semibold">Question Repository</small>
                <h3 class="fw-bold my-1 text-info"><?= $totalQuestions ?></h3>
                <small class="text-muted"><a href="<?= BASE_URL ?>/admin/questions.php" class="text-decoration-none">Manage Bank &rarr;</a></small>
            </div>
        </div>
    </div>

    <!-- Secondary Insights Row -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card p-3 border-0 shadow-sm bg-light">
                <div class="d-flex align-items-center">
                    <i class="bi bi-fire fs-2 text-primary me-3"></i>
                    <div>
                        <small class="text-muted fw-bold text-uppercase">Most Practiced Technology</small>
                        <h5 class="fw-bold mb-0 text-dark"><?= e($topSkill) ?></h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card p-3 border-0 shadow-sm bg-light">
                <div class="d-flex align-items-center">
                    <i class="bi bi-exclamation-triangle fs-2 text-danger me-3"></i>
                    <div>
                        <small class="text-muted fw-bold text-uppercase">Most Common Platform Weak Area</small>
                        <h5 class="fw-bold mb-0 text-danger"><?= e($commonWeakSkill) ?></h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Platform Activity Audit Logs -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0"><i class="bi bi-activity me-2 text-primary"></i>System Audit Trail</h5>
            <span class="badge bg-light text-dark border">Live Activity Feed</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>Timestamp</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Details</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentLogs)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">No audit logs recorded yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentLogs as $log): ?>
                            <tr>
                                <td class="small text-muted font-monospace"><?= format_date($log['created_at'], 'M d, H:i:s') ?></td>
                                <td>
                                    <?php if (!empty($log['full_name'])): ?>
                                        <span class="fw-semibold"><?= e($log['full_name']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">System / Guest</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-light text-dark border font-monospace"><?= e($log['action']) ?></span></td>
                                <td class="small text-secondary"><?= e($log['description']) ?></td>
                                <td class="small font-monospace text-muted"><?= e($log['ip_address']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
