<?php
/**
 * Interview History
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

$filterStatus = sanitize($_GET['status'] ?? 'all');
$filterType   = sanitize($_GET['type'] ?? 'all');

$sql = "SELECT * FROM interviews WHERE user_id = :uid";
$params = [':uid' => $userId];

if ($filterStatus !== 'all' && in_array($filterStatus, ['completed', 'in_progress', 'abandoned'])) {
    $sql .= " AND status = :status";
    $params[':status'] = $filterStatus;
}
if ($filterType !== 'all' && !empty($filterType)) {
    $sql .= " AND interview_type = :itype";
    $params[':itype'] = $filterType;
}

$sql .= " ORDER BY started_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$interviews = $stmt->fetchAll();

$pageTitle = 'Interview History — AI Interview';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-clock-history me-2 text-primary"></i>Interview History</h3>
            <p class="text-muted small mb-0">Track and review all your past mock sessions and evaluations.</p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/dashboard/start-interview.php" class="btn btn-primary shadow-sm">
                <i class="bi bi-play-circle-fill me-1"></i> Start New Interview
            </a>
        </div>
    </div>

    <!-- Filters Bar -->
    <div class="card shadow-sm mb-4 border-0">
        <div class="card-body p-3">
            <form method="GET" action="<?= BASE_URL ?>/dashboard/interviews.php" class="row g-2 align-items-center">
                <div class="col-sm-5 col-md-4">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="all" <?= ($filterStatus === 'all') ? 'selected' : '' ?>>All Statuses</option>
                        <option value="completed" <?= ($filterStatus === 'completed') ? 'selected' : '' ?>>Completed</option>
                        <option value="in_progress" <?= ($filterStatus === 'in_progress') ? 'selected' : '' ?>>In Progress</option>
                        <option value="abandoned" <?= ($filterStatus === 'abandoned') ? 'selected' : '' ?>>Abandoned</option>
                    </select>
                </div>
                <div class="col-sm-5 col-md-4">
                    <select name="type" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="all" <?= ($filterType === 'all') ? 'selected' : '' ?>>All Types</option>
                        <option value="Technical" <?= ($filterType === 'Technical') ? 'selected' : '' ?>>Technical</option>
                        <option value="HR" <?= ($filterType === 'HR') ? 'selected' : '' ?>>HR</option>
                        <option value="Behavioral" <?= ($filterType === 'Behavioral') ? 'selected' : '' ?>>Behavioral</option>
                        <option value="Coding" <?= ($filterType === 'Coding') ? 'selected' : '' ?>>Coding</option>
                        <option value="Mixed" <?= ($filterType === 'Mixed') ? 'selected' : '' ?>>Mixed</option>
                        <option value="Resume-Based" <?= ($filterType === 'Resume-Based') ? 'selected' : '' ?>>Resume-Based</option>
                    </select>
                </div>
                <div class="col-sm-2 col-md-4 text-sm-end">
                    <a href="<?= BASE_URL ?>/dashboard/interviews.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- History Table -->
    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>Date</th>
                        <th>Interview Type</th>
                        <th>Career Target</th>
                        <th>Technology</th>
                        <th>Difficulty</th>
                        <th>Questions</th>
                        <th>Score</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($interviews)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-folder2-open fs-1 text-secondary d-block mb-2"></i>
                                No interviews found matching your criteria.
                                <div class="mt-2">
                                    <a href="<?= BASE_URL ?>/dashboard/start-interview.php" class="btn btn-sm btn-primary">Start a New Interview</a>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($interviews as $row): ?>
                            <tr>
                                <td class="small text-nowrap"><?= format_date($row['started_at'], 'M d, Y h:i A') ?></td>
                                <td><span class="badge bg-light text-dark border"><?= e($row['interview_type']) ?></span></td>
                                <td class="fw-semibold small"><?= e($row['career_goal']) ?></td>
                                <td><span class="badge bg-primary-subtle text-primary"><?= e($row['technology']) ?></span></td>
                                <td><?= difficulty_badge($row['target_difficulty']) ?></td>
                                <td class="small font-monospace"><?= (int)$row['current_question_index'] ?> / <?= (int)$row['total_questions'] ?></td>
                                <td>
                                    <?php if ($row['status'] === 'completed' && $row['final_score'] !== null): ?>
                                        <?= score_badge((float)$row['final_score']) ?>
                                    <?php else: ?>
                                        <span class="text-muted small">&mdash;</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= status_badge($row['status']) ?></td>
                                <td class="text-end text-nowrap">
                                    <?php if ($row['status'] === 'completed'): ?>
                                        <a href="<?= BASE_URL ?>/dashboard/results.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-card-checklist me-1"></i> View Result
                                        </a>
                                    <?php else: ?>
                                        <a href="<?= BASE_URL ?>/dashboard/interview.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-warning">
                                            <i class="bi bi-play-fill me-1"></i> Resume
                                        </a>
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
