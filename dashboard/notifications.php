<?php
/**
 * In-App Notification Center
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

// Handle Actions (Mark single read, mark all read)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (validate_csrf_token($token)) {
        $action = $_POST['action'] ?? '';
        if ($action === 'mark_all_read') {
            mark_all_notifications_read($userId);
            set_flash_message('success', 'All notifications marked as read.');
        } elseif ($action === 'mark_read') {
            $nid = (int)($_POST['notification_id'] ?? 0);
            if ($nid > 0) {
                mark_notification_read($nid, $userId);
            }
        }
    }
    header('Location: ' . BASE_URL . '/dashboard/notifications.php');
    exit;
}

$filter = sanitize($_GET['filter'] ?? 'all');
$sql = "SELECT * FROM notifications WHERE user_id = :uid";
$params = [':uid' => $userId];

if ($filter === 'unread') {
    $sql .= " AND is_read = 0";
}
$sql .= " ORDER BY created_at DESC LIMIT 50";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$notifications = $stmt->fetchAll();

$unreadCount = get_unread_notification_count($userId);

$pageTitle = 'Notifications — AI Interview';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-bell-fill me-2 text-primary"></i>Notification Center</h3>
            <p class="text-muted small mb-0">System notifications, interview completion reports, and coaching alerts.</p>
        </div>
        <div class="d-flex gap-2">
            <?php if ($unreadCount > 0): ?>
                <form method="POST" action="<?= BASE_URL ?>/dashboard/notifications.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="mark_all_read">
                    <button type="submit" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-check2-all me-1"></i> Mark All as Read
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Filter Tabs -->
    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link <?= ($filter === 'all') ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>/dashboard/notifications.php?filter=all">
                All Notifications
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($filter === 'unread') ? 'active fw-bold' : '' ?>" href="<?= BASE_URL ?>/dashboard/notifications.php?filter=unread">
                Unread <span class="badge bg-danger rounded-pill ms-1"><?= $unreadCount ?></span>
            </a>
        </li>
    </ul>

    <!-- Notifications List -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <?php if (empty($notifications)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-bell-slash fs-1 d-block mb-2 text-secondary"></i>
                    No notifications to display.
                </div>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($notifications as $n): ?>
                        <div class="list-group-item p-3 <?= ($n['is_read'] == 0) ? 'bg-primary-subtle bg-opacity-25' : '' ?>">
                            <div class="d-flex justify-content-between align-items-start gap-3">
                                <div class="d-flex gap-3 align-items-start">
                                    <div class="pt-1">
                                        <?php if ($n['notification_type'] === 'welcome'): ?>
                                            <i class="bi bi-person-check-fill text-success fs-4"></i>
                                        <?php elseif ($n['notification_type'] === 'interview_completed'): ?>
                                            <i class="bi bi-check2-circle text-primary fs-4"></i>
                                        <?php elseif ($n['notification_type'] === 'weakness_detected'): ?>
                                            <i class="bi bi-exclamation-triangle-fill text-warning fs-4"></i>
                                        <?php elseif ($n['notification_type'] === 'announcement'): ?>
                                            <i class="bi bi-megaphone-fill text-info fs-4"></i>
                                        <?php else: ?>
                                            <i class="bi bi-info-circle-fill text-secondary fs-4"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-1 text-dark">
                                            <?= e($n['title']) ?>
                                            <?php if ($n['is_read'] == 0): ?>
                                                <span class="badge bg-danger ms-1" style="font-size: 0.65rem;">NEW</span>
                                            <?php endif; ?>
                                        </h6>
                                        <p class="small text-secondary mb-2"><?= e($n['message']) ?></p>
                                        <div class="d-flex align-items-center gap-3">
                                            <small class="text-muted font-monospace" style="font-size: 0.75rem;">
                                                <i class="bi bi-clock me-1"></i><?= format_date($n['created_at']) ?>
                                            </small>
                                            <?php if (!empty($n['action_url'])): ?>
                                                <a href="<?= e($n['action_url']) ?>" class="small text-decoration-none fw-semibold">
                                                    View Details <i class="bi bi-chevron-right"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <?php if ($n['is_read'] == 0): ?>
                                    <form method="POST" action="<?= BASE_URL ?>/dashboard/notifications.php">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="mark_read">
                                        <input type="hidden" name="notification_id" value="<?= (int)$n['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary" title="Mark as read">
                                            <i class="bi bi-check2"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
