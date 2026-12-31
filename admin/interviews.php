<?php
/**
 * Admin Interview Sessions Monitor
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

$db = getDB();

$search = sanitize($_GET['search'] ?? '');
$filterType = sanitize($_GET['type'] ?? 'all');
$filterStatus = sanitize($_GET['status'] ?? 'all');

$sql = "
    SELECT i.*, u.full_name, u.email 
    FROM interviews i
    JOIN users u ON i.user_id = u.id
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $sql .= " AND (u.full_name LIKE :s1 OR u.email LIKE :s2 OR i.technology LIKE :s3)";
    $params[':s1'] = "%{$search}%";
    $params[':s2'] = "%{$search}%";
    $params[':s3'] = "%{$search}%";
}
if ($filterType !== 'all' && !empty($filterType)) {
    $sql .= " AND i.interview_type = :itype";
    $params[':itype'] = $filterType;
}
if ($filterStatus !== 'all' && !empty($filterStatus)) {
    $sql .= " AND i.status = :stat";
    $params[':stat'] = $filterStatus;
}

$sql .= " ORDER BY i.started_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$interviews = $stmt->fetchAll();

$pageTitle = 'Monitor Interviews — AI Interview Admin';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-journal-check me-2 text-primary"></i>Interview Sessions Monitor</h3>
            <p class="text-muted small mb-0">Platform-wide overview of all active, completed, and abandoned mock interviews.</p>
        </div>
    </div>

    <!-- Filters Bar -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="<?= BASE_URL ?>/admin/interviews.php" class="row g-2 align-items-center">
                <div class="col-sm-4 col-md-4">
                    <input type="text" class="form-control form-control-sm" name="search" value="<?= e($search) ?>" placeholder="Search by candidate or technology...">
                </div>
                <div class="col-sm-4 col-md-3">
                    <select name="type" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="all" <?= ($filterType === 'all') ? 'selected' : '' ?>>All Types</option>
                        <option value="Technical" <?= ($filterType === 'Technical') ? 'selected' : '' ?>>Technical</option>
                        <option value="HR" <?= ($filterType === 'HR') ? 'selected' : '' ?>>HR</option>
                        <option value="Behavioral" <?= ($filterType === 'Behavioral') ? 'selected' : '' ?>>Behavioral</option>
                        <option value="Coding" <?= ($filterType === 'Coding') ? 'selected' : '' ?>>Coding</option>
                        <option value="Mixed" <?= ($filterType === 'Mixed') ? 'selected' : '' ?>>Mixed</option>
                    </select>
                </div>
                <div class="col-sm-4 col-md-3">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="all" <?= ($filterStatus === 'all') ? 'selected' : '' ?>>All Statuses</option>
                        <option value="completed" <?= ($filterStatus === 'completed') ? 'selected' : '' ?>>Completed</option>
                        <option value="in_progress" <?= ($filterStatus === 'in_progress') ? 'selected' : '' ?>>In Progress</option>
                        <option value="abandoned" <?= ($filterStatus === 'abandoned') ? 'selected' : '' ?>>Abandoned</option>
                    </select>
                </div>
                <div class="col-sm-12 col-md-2 text-md-end">
                    <button type="submit" class="btn btn-sm btn-primary me-1">Filter</button>
                    <a href="<?= BASE_URL ?>/admin/interviews.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Interviews Table -->
    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>ID</th>
                        <th>Candidate</th>
                        <th>Type & Stack</th>
                        <th>Difficulty</th>
                        <th>Progress</th>
                        <th>Score</th>
                        <th>Status</th>
                        <th>Started</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($interviews)): ?>
                        <tr><td colspan="9" class="text-center py-4 text-muted">No interview sessions found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($interviews as $row): ?>
                            <tr>
                                <td class="font-monospace small">#<?= (int)$row['id'] ?></td>
                                <td>
                                    <div class="fw-bold"><?= e($row['full_name']) ?></div>
                                    <small class="text-muted"><?= e($row['email']) ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?= e($row['interview_type']) ?></span>
                                    <div class="small text-muted"><?= e($row['technology']) ?></div>
                                </td>
                                <td><?= difficulty_badge($row['target_difficulty']) ?></td>
                                <td class="small font-monospace"><?= (int)$row['current_question_index'] ?> / <?= (int)$row['total_questions'] ?></td>
                                <td><?= ($row['final_score'] !== null) ? score_badge((float)$row['final_score']) : '&mdash;' ?></td>
                                <td><?= status_badge($row['status']) ?></td>
                                <td class="small text-muted font-monospace"><?= format_date($row['started_at'], 'M d, Y H:i') ?></td>
                                <td class="text-end text-nowrap">
                                    <?php if ($row['status'] === 'completed'): ?>
                                        <a href="<?= BASE_URL ?>/dashboard/results.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary" target="_blank">
                                            <i class="bi bi-file-text me-1"></i> Report
                                        </a>
                                    <?php else: ?>
                                        <span class="badge bg-light text-secondary border">In Session</span>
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
