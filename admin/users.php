<?php
/**
 * Admin User Management
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

$db = getDB();

// Handle Account Activation / Deactivation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (validate_csrf_token($token)) {
        $targetId = (int)($_POST['user_id'] ?? 0);
        $newStatus = sanitize($_POST['new_status'] ?? 'active');

        if ($targetId > 0 && in_array($newStatus, ['active', 'inactive', 'suspended'])) {
            // Prevent admin deactivating themselves
            if ($targetId === (int)$_SESSION['user_id']) {
                set_flash_message('warning', 'You cannot change the status of your own administrator account.');
            } else {
                $stmt = $db->prepare("UPDATE users SET account_status = :status WHERE id = :id");
                $stmt->execute([':status' => $newStatus, ':id' => $targetId]);

                log_activity((int)$_SESSION['user_id'], 'admin_user_status', "Changed user #{$targetId} status to {$newStatus}");
                set_flash_message('success', "User account status updated to {$newStatus}.");
            }
        }
    }
    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

// Search & Filter
$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? 'all');

$sql = "
    SELECT u.*, r.role_name, s.total_interviews, s.completed_interviews, s.average_score, s.career_readiness_score
    FROM users u
    JOIN roles r ON u.role_id = r.id
    LEFT JOIN user_stats s ON u.id = s.user_id
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $sql .= " AND (u.full_name LIKE :s1 OR u.email LIKE :s2)";
    $params[':s1'] = "%{$search}%";
    $params[':s2'] = "%{$search}%";
}
if ($status !== 'all' && in_array($status, ['active', 'inactive', 'suspended'])) {
    $sql .= " AND u.account_status = :status";
    $params[':status'] = $status;
}

$sql .= " ORDER BY u.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Manage Candidates — AI Interview Admin';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-people-fill me-2 text-primary"></i>Candidate Management</h3>
            <p class="text-muted small mb-0">View, search, and manage candidate accounts and interview access.</p>
        </div>
    </div>

    <!-- Search & Filters -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="<?= BASE_URL ?>/admin/users.php" class="row g-2 align-items-center">
                <div class="col-sm-6 col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" class="form-control" name="search" value="<?= e($search) ?>" placeholder="Search candidate by name or email...">
                    </div>
                </div>
                <div class="col-sm-4 col-md-3">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="all" <?= ($status === 'all') ? 'selected' : '' ?>>All Statuses</option>
                        <option value="active" <?= ($status === 'active') ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($status === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                        <option value="suspended" <?= ($status === 'suspended') ? 'selected' : '' ?>>Suspended</option>
                    </select>
                </div>
                <div class="col-sm-2 col-md-4 text-sm-end">
                    <button type="submit" class="btn btn-sm btn-primary me-1">Search</button>
                    <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- User Table -->
    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>Candidate</th>
                        <th>Role</th>
                        <th>Career Goal</th>
                        <th>Interviews</th>
                        <th>Avg Score</th>
                        <th>Status</th>
                        <th>Registered</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No candidates found matching query.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold text-dark"><?= e($u['full_name']) ?></div>
                                    <div class="small text-muted"><?= e($u['email']) ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-<?= ($u['role_name'] === 'admin') ? 'warning text-dark' : 'secondary-subtle text-secondary border' ?>">
                                        <?= e($u['role_name']) ?>
                                    </span>
                                </td>
                                <td class="small"><?= e($u['career_goal']) ?></td>
                                <td class="font-monospace small"><?= (int)($u['completed_interviews'] ?? 0) ?></td>
                                <td><?= score_badge((float)($u['average_score'] ?? 0)) ?></td>
                                <td>
                                    <?php if ($u['account_status'] === 'active'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                                    <?php elseif ($u['account_status'] === 'suspended'): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Suspended</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted font-monospace"><?= format_date($u['created_at'], 'M d, Y') ?></td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= BASE_URL ?>/admin/user-details.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-primary me-1">
                                        <i class="bi bi-eye"></i> Details
                                    </a>

                                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                        <form method="POST" action="<?= BASE_URL ?>/admin/users.php" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                            <input type="hidden" name="new_status" value="<?= ($u['account_status'] === 'active') ? 'inactive' : 'active' ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-<?= ($u['account_status'] === 'active') ? 'danger' : 'success' ?>" title="<?= ($u['account_status'] === 'active') ? 'Deactivate User' : 'Activate User' ?>">
                                                <i class="bi bi-power"></i>
                                            </button>
                                        </form>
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
