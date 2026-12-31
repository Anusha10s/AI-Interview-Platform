<?php
/**
 * In-App Notification Manager
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Dispatch a new notification to a candidate
 */
function create_notification(int $userId, string $type, string $title, string $message, ?string $actionUrl = null): bool {
    try {
        $db = getDB();
        $stmt = $db->prepare("
            INSERT INTO notifications (user_id, notification_type, title, message, action_url, is_read, created_at)
            VALUES (:uid, :type, :title, :msg, :url, 0, NOW())
        ");
        return $stmt->execute([
            ':uid'   => $userId,
            ':type'  => $type,
            ':title' => $title,
            ':msg'   => $message,
            ':url'   => $actionUrl
        ]);
    } catch (Exception $e) {
        error_log("Failed to create notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Get count of unread notifications for navbar indicator
 */
function get_unread_notification_count(int $userId): int {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0");
    $stmt->execute([':uid' => $userId]);
    return (int)$stmt->fetchColumn();
}

/**
 * Retrieve recent notifications for dropdown or feed
 */
function get_recent_notifications(int $userId, int $limit = 5): array {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT * FROM notifications 
        WHERE user_id = :uid 
        ORDER BY created_at DESC 
        LIMIT :lim
    ");
    $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Mark a single notification as read
 */
function mark_notification_read(int $notificationId, int $userId): bool {
    $db = getDB();
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = :nid AND user_id = :uid");
    return $stmt->execute([':nid' => $notificationId, ':uid' => $userId]);
}

/**
 * Mark all notifications as read for a candidate
 */
function mark_all_notifications_read(int $userId): bool {
    $db = getDB();
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = :uid AND is_read = 0");
    return $stmt->execute([':uid' => $userId]);
}
