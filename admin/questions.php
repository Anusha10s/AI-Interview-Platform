<?php
/**
 * Admin Question Bank Management
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

$db = getDB();

// Handle Question Deletion or Status Toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (validate_csrf_token($token)) {
        $action = $_POST['action'] ?? '';
        $qid = (int)($_POST['question_id'] ?? 0);

        if ($qid > 0) {
            if ($action === 'toggle_status') {
                $newStatus = (int)($_POST['new_status'] ?? 1);
                $stmt = $db->prepare("UPDATE questions SET is_active = :stat WHERE id = :id");
                $stmt->execute([':stat' => $newStatus, ':id' => $qid]);
                log_activity((int)$_SESSION['user_id'], 'admin_question_status', "Updated question #{$qid} active status to {$newStatus}");
                set_flash_message('success', 'Question active status updated.');
            } elseif ($action === 'delete') {
                try {
                    $stmt = $db->prepare("DELETE FROM questions WHERE id = :id");
                    $stmt->execute([':id' => $qid]);
                    log_activity((int)$_SESSION['user_id'], 'admin_delete_question', "Deleted question #{$qid} from bank");
                    set_flash_message('success', 'Question deleted successfully.');
                } catch (Exception $e) {
                    // If referenced in interview_questions, deactivate instead of breaking foreign keys
                    $stmt = $db->prepare("UPDATE questions SET is_active = 0 WHERE id = :id");
                    $stmt->execute([':id' => $qid]);
                    log_activity((int)$_SESSION['user_id'], 'admin_deactivate_question', "Deactivated question #{$qid} (referenced in existing interviews)");
                    set_flash_message('info', 'Question is referenced in completed interviews; it has been deactivated from future sessions.');
                }
            }
        }
    }
    header('Location: ' . BASE_URL . '/admin/questions.php');
    exit;
}

// Search & Filter
$search = sanitize($_GET['search'] ?? '');
$filterType = sanitize($_GET['type'] ?? 'all');
$filterTech = sanitize($_GET['tech'] ?? 'all');
$filterDiff = sanitize($_GET['diff'] ?? 'all');

$sql = "
    SELECT q.*, s.skill_name 
    FROM questions q 
    JOIN skills s ON q.skill_id = s.id 
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $sql .= " AND (q.question_text LIKE :s1 OR q.topic LIKE :s2 OR q.technology LIKE :s3)";
    $params[':s1'] = "%{$search}%";
    $params[':s2'] = "%{$search}%";
    $params[':s3'] = "%{$search}%";
}
if ($filterType !== 'all' && !empty($filterType)) {
    $sql .= " AND q.interview_type = :itype";
    $params[':itype'] = $filterType;
}
if ($filterTech !== 'all' && !empty($filterTech)) {
    $sql .= " AND q.technology = :tech";
    $params[':tech'] = $filterTech;
}
if ($filterDiff !== 'all' && !empty($filterDiff)) {
    $sql .= " AND q.difficulty = :diff";
    $params[':diff'] = $filterDiff;
}

$sql .= " ORDER BY q.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$questions = $stmt->fetchAll();

$pageTitle = 'Question Bank — AI Interview Admin';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-patch-question-fill me-2 text-primary"></i>Question Bank Repository</h3>
            <p class="text-muted small mb-0">Manage curated interview questions across technologies and difficulty levels.</p>
        </div>
        <a href="<?= BASE_URL ?>/admin/add-question.php" class="btn btn-primary shadow-sm">
            <i class="bi bi-plus-circle me-1"></i> Add New Question
        </a>
    </div>

    <!-- Filters Bar -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="<?= BASE_URL ?>/admin/questions.php" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <input type="text" class="form-control form-control-sm" name="search" value="<?= e($search) ?>" placeholder="Search question or topic...">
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
                    <select name="diff" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="all" <?= ($filterDiff === 'all') ? 'selected' : '' ?>>All Difficulties</option>
                        <option value="Beginner" <?= ($filterDiff === 'Beginner') ? 'selected' : '' ?>>Beginner</option>
                        <option value="Intermediate" <?= ($filterDiff === 'Intermediate') ? 'selected' : '' ?>>Intermediate</option>
                        <option value="Advanced" <?= ($filterDiff === 'Advanced') ? 'selected' : '' ?>>Advanced</option>
                    </select>
                </div>
                <div class="col-sm-4 col-md-2 text-md-end">
                    <button type="submit" class="btn btn-sm btn-primary me-1">Filter</button>
                    <a href="<?= BASE_URL ?>/admin/questions.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Questions Table -->
    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th style="width: 50px;">ID</th>
                        <th>Question</th>
                        <th>Type</th>
                        <th>Stack / Topic</th>
                        <th>Difficulty</th>
                        <th>Status</th>
                        <th class="text-end" style="width: 140px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($questions)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">No questions found matching criteria.</td></tr>
                    <?php else: ?>
                        <?php foreach ($questions as $q): ?>
                            <tr>
                                <td class="font-monospace small">#<?= (int)$q['id'] ?></td>
                                <td>
                                    <div class="fw-semibold text-dark mb-1 text-truncate" style="max-width: 450px;">
                                        <?= e($q['question_text']) ?>
                                    </div>
                                    <small class="text-muted text-truncate d-block" style="max-width: 450px;">
                                        <?= e(substr($q['expected_answer'], 0, 90)) ?>...
                                    </small>
                                </td>
                                <td><span class="badge bg-light text-dark border"><?= e($q['interview_type']) ?></span></td>
                                <td>
                                    <div class="fw-semibold small text-primary"><?= e($q['technology']) ?></div>
                                    <div class="small text-muted"><?= e($q['topic']) ?></div>
                                </td>
                                <td><?= difficulty_badge($q['difficulty']) ?></td>
                                <td>
                                    <?php if ($q['is_active'] == 1): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= BASE_URL ?>/admin/edit-question.php?id=<?= $q['id'] ?>" class="btn btn-sm btn-outline-primary me-1" title="Edit Question">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    <form method="POST" action="<?= BASE_URL ?>/admin/questions.php" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
                                        <input type="hidden" name="new_status" value="<?= ($q['is_active'] == 1) ? 0 : 1 ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-<?= ($q['is_active'] == 1) ? 'warning' : 'success' ?>" title="<?= ($q['is_active'] == 1) ? 'Deactivate' : 'Activate' ?>">
                                            <i class="bi bi-<?= ($q['is_active'] == 1) ? 'pause-fill' : 'play-fill' ?>"></i>
                                        </button>
                                    </form>

                                    <form method="POST" action="<?= BASE_URL ?>/admin/questions.php" class="d-inline" onsubmit="return confirm('Are you sure you want to remove this question?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger ms-1" title="Delete Question">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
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
