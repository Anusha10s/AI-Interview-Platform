<?php
/**
 * Admin Announcements & Broadcast Notifications
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notification.php';

require_admin();

$db = getDB();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($token)) {
        $errors[] = 'Security token invalid. Please refresh and try again.';
    }

    $title   = sanitize($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $url     = filter_var(trim($_POST['action_url'] ?? ''), FILTER_VALIDATE_URL) ? trim($_POST['action_url']) : (BASE_URL . '/dashboard/start-interview.php');

    if (empty($title) || strlen($title) < 4) $errors[] = 'Announcement title must be at least 4 characters.';
    if (empty($message) || strlen($message) < 10) $errors[] = 'Announcement message must be at least 10 characters.';

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            // Fetch all candidate user IDs
            $usersStmt = $db->query("SELECT id FROM users WHERE role_id = 2 AND account_status = 'active'");
            $candidates = $usersStmt->fetchAll(PDO::FETCH_COLUMN);

            $insStmt = $db->prepare("
                INSERT INTO notifications (user_id, notification_type, title, message, action_url, is_read, created_at)
                VALUES (:uid, 'announcement', :title, :msg, :url, 0, NOW())
            ");

            $dispatchedCount = 0;
            foreach ($candidates as $cid) {
                $insStmt->execute([
                    ':uid'   => $cid,
                    ':title' => $title,
                    ':msg'   => $message,
                    ':url'   => $url
                ]);
                $dispatchedCount++;
            }

            log_activity((int)$_SESSION['user_id'], 'admin_broadcast_announcement', "Broadcasted announcement: '{$title}' to {$dispatchedCount} candidates.");
            $db->commit();

            set_flash_message('success', "Announcement successfully broadcasted to {$dispatchedCount} candidates.");
            header('Location: ' . BASE_URL . '/admin/notifications.php');
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            error_log("Failed to broadcast announcement: " . $e->getMessage());
            $errors[] = 'A database error occurred while broadcasting the announcement.';
        }
    }
}

// Fetch Recent Announcements Sent
$recentAnnounceStmt = $db->query("
    SELECT DISTINCT title, message, action_url, created_at 
    FROM notifications 
    WHERE notification_type = 'announcement'
    ORDER BY created_at DESC 
    LIMIT 10
");
$recentAnnouncements = $recentAnnounceStmt->fetchAll();

$pageTitle = 'Broadcast Announcements — AI Interview Admin';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row g-4">
        <!-- Form to Send Announcement -->
        <div class="col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-megaphone-fill me-2 text-primary"></i>Broadcast Announcement</h5>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= e($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?= BASE_URL ?>/admin/notifications.php">
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="title" class="form-label fw-semibold">Announcement Title</label>
                            <input type="text" class="form-control" id="title" name="title" placeholder="e.g. 20 New Python Questions Added" value="<?= e($_POST['title'] ?? '') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="action_url" class="form-label fw-semibold">Destination URL (Optional)</label>
                            <input type="url" class="form-control" id="action_url" name="action_url" placeholder="<?= BASE_URL ?>/dashboard/start-interview.php" value="<?= e($_POST['action_url'] ?? '') ?>">
                            <small class="text-muted">Where candidates land upon clicking the notification.</small>
                        </div>

                        <div class="mb-4">
                            <label for="message" class="form-label fw-semibold">Message Body</label>
                            <textarea class="form-control" id="message" name="message" rows="5" placeholder="Enter broadcast message details for all active candidates..." required><?= e($_POST['message'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                            <i class="bi bi-broadcast me-1"></i> Send Broadcast to All Candidates
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- History of Sent Announcements -->
        <div class="col-lg-7">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-secondary"></i>Recent Platform Broadcasts</h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recentAnnouncements)): ?>
                        <div class="text-center py-5 text-muted">No platform broadcasts sent yet.</div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recentAnnouncements as $a): ?>
                                <div class="list-group-item p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <h6 class="fw-bold mb-0 text-dark"><?= e($a['title']) ?></h6>
                                        <small class="text-muted font-monospace"><?= format_date($a['created_at']) ?></small>
                                    </div>
                                    <p class="small text-secondary mb-2"><?= e($a['message']) ?></p>
                                    <?php if (!empty($a['action_url'])): ?>
                                        <a href="<?= e($a['action_url']) ?>" class="small text-decoration-none" target="_blank">
                                            <i class="bi bi-link-45deg me-1"></i><?= e($a['action_url']) ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
