<?php
/**
 * Admin Candidate Deep-Dive Details
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

$targetId = (int)($_GET['id'] ?? 0);
if ($targetId <= 0) {
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

$db = getDB();

// 1. Fetch Candidate Record
$uStmt = $db->prepare("
    SELECT u.*, r.role_name, p.bio, p.phone, p.github_url, p.linkedin_url, p.skills_summary
    FROM users u
    JOIN roles r ON u.role_id = r.id
    LEFT JOIN user_profiles p ON u.id = p.user_id
    WHERE u.id = :id
    LIMIT 1
");
$uStmt->execute([':id' => $targetId]);
$candidate = $uStmt->fetch();

if (!$candidate) {
    set_flash_message('danger', 'Candidate record not found.');
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

// 2. Fetch User Stats
$sStmt = $db->prepare("SELECT * FROM user_stats WHERE user_id = :id LIMIT 1");
$sStmt->execute([':id' => $targetId]);
$stats = $sStmt->fetch() ?: [];

// 3. Fetch Interviews
$iStmt = $db->prepare("SELECT * FROM interviews WHERE user_id = :id ORDER BY started_at DESC");
$iStmt->execute([':id' => $targetId]);
$interviews = $iStmt->fetchAll();

// 4. Fetch Skill Competencies
$cStmt = $db->prepare("
    SELECT uss.*, s.skill_name 
    FROM user_skill_scores uss
    JOIN skills s ON uss.skill_id = s.id
    WHERE uss.user_id = :id
    ORDER BY uss.average_score ASC
");
$cStmt->execute([':id' => $targetId]);
$skills = $cStmt->fetchAll();

// 5. Fetch Activity Logs
$lStmt = $db->prepare("SELECT * FROM activity_logs WHERE user_id = :id ORDER BY created_at DESC LIMIT 10");
$lStmt->execute([':id' => $targetId]);
$logs = $lStmt->fetchAll();

$pageTitle = "Candidate: " . e($candidate['full_name']) . " — AI Interview Admin";
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <!-- Breadcrumb & Top Bar -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/index.php">Admin</a></li>
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/users.php">Candidates</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= e($candidate['full_name']) ?></li>
                </ol>
            </nav>
            <h3 class="fw-bold mb-0">Candidate Profile & Performance</h3>
        </div>
        <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Candidates
        </a>
    </div>

    <!-- Overview Card -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-4">
            <div class="row align-items-center g-4">
                <div class="col-md-3 text-center border-end">
                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto fs-1 fw-bold mb-2" style="width: 80px; height: 80px;">
                        <?= strtoupper(substr($candidate['full_name'], 0, 1)) ?>
                    </div>
                    <h5 class="fw-bold mb-0"><?= e($candidate['full_name']) ?></h5>
                    <small class="text-muted"><?= e($candidate['email']) ?></small>
                    <div class="mt-2">
                        <span class="badge bg-<?= ($candidate['account_status'] === 'active') ? 'success' : 'danger' ?>">
                            <?= ucfirst($candidate['account_status']) ?>
                        </span>
                    </div>
                </div>

                <div class="col-md-9">
                    <div class="row g-3 text-center text-sm-start">
                        <div class="col-sm-3">
                            <small class="text-muted text-uppercase fw-semibold">Career Target</small>
                            <h6 class="fw-bold my-1 text-dark"><?= e($candidate['career_goal']) ?></h6>
                            <small class="text-secondary"><?= e($candidate['experience_level']) ?></small>
                        </div>
                        <div class="col-sm-3">
                            <small class="text-muted text-uppercase fw-semibold">Total Completed</small>
                            <h6 class="fw-bold my-1 text-primary"><?= (int)($stats['completed_interviews'] ?? 0) ?> Mocks</h6>
                            <small class="text-secondary"><?= (int)($stats['total_interviews'] ?? 0) ?> Total</small>
                        </div>
                        <div class="col-sm-3">
                            <small class="text-muted text-uppercase fw-semibold">Average Score</small>
                            <h6 class="fw-bold my-1 text-success"><?= number_format((float)($stats['average_score'] ?? 0), 1) ?>%</h6>
                            <small class="text-secondary">Best: <?= number_format((float)($stats['best_score'] ?? 0), 0) ?>%</small>
                        </div>
                        <div class="col-sm-3">
                            <small class="text-muted text-uppercase fw-semibold">Readiness Index</small>
                            <h6 class="fw-bold my-1 text-info"><?= number_format((float)($stats['career_readiness_score'] ?? 0), 1) ?>%</h6>
                            <small class="text-secondary"><?= (int)($stats['current_streak'] ?? 0) ?> Day Streak</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Candidate Interview History -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0"><i class="bi bi-journal-text me-2 text-primary"></i>Interview History (<?= count($interviews) ?>)</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Technology</th>
                        <th>Difficulty</th>
                        <th>Score</th>
                        <th>Status</th>
                        <th class="text-end">Result</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($interviews)): ?>
                        <tr><td colspan="7" class="text-center py-3 text-muted">No interviews taken yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($interviews as $row): ?>
                            <tr>
                                <td class="small"><?= format_date($row['started_at'], 'M d, Y') ?></td>
                                <td><?= e($row['interview_type']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= e($row['technology']) ?></span></td>
                                <td><?= difficulty_badge($row['target_difficulty']) ?></td>
                                <td><?= ($row['final_score'] !== null) ? score_badge((float)$row['final_score']) : '&mdash;' ?></td>
                                <td><?= status_badge($row['status']) ?></td>
                                <td class="text-end">
                                    <?php if ($row['status'] === 'completed'): ?>
                                        <a href="<?= BASE_URL ?>/dashboard/results.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary" target="_blank">
                                            View Report &rarr;
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small">&mdash;</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Skill Competencies & Activity Logs Row -->
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-diagram-3 me-2 text-primary"></i>Topic Proficiency Ledger</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Topic</th>
                                <th>Questions</th>
                                <th>Average Score</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($skills)): ?>
                                <tr><td colspan="4" class="text-center py-3 text-muted">No skill data available.</td></tr>
                            <?php else: ?>
                                <?php foreach ($skills as $sk): ?>
                                    <tr>
                                        <td class="fw-semibold small"><?= e($sk['topic']) ?></td>
                                        <td class="small font-monospace"><?= (int)$sk['total_questions_attempted'] ?></td>
                                        <td><?= score_badge((float)$sk['average_score']) ?></td>
                                        <td>
                                            <?php if ($sk['status'] === 'weak'): ?>
                                                <span class="badge bg-danger">Weak</span>
                                            <?php elseif ($sk['status'] === 'strong'): ?>
                                                <span class="badge bg-success">Strong</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">Moderate</span>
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

        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-secondary"></i>Recent Audit Events</h5>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush small">
                        <?php if (empty($logs)): ?>
                            <li class="list-group-item text-muted text-center py-3">No activity logs found.</li>
                        <?php else: ?>
                            <?php foreach ($logs as $l): ?>
                                <li class="list-group-item py-2">
                                    <div class="d-flex justify-content-between">
                                        <strong><?= e($l['action']) ?></strong>
                                        <span class="text-muted font-monospace" style="font-size: 0.75rem;"><?= format_date($l['created_at']) ?></span>
                                    </div>
                                    <div class="text-secondary"><?= e($l['description']) ?></div>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
