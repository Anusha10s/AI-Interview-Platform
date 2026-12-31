<?php
/**
 * Reset Password Handler
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/notification.php';

$pageTitle = 'Set New Password — AI Interview';
$token = trim($_GET['token'] ?? ($_POST['token'] ?? ''));
$email = trim($_GET['email'] ?? ($_POST['email'] ?? ''));
$tokenValid = false;
$errors = [];

if (empty($token) || empty($email)) {
    $errors[] = 'Missing or invalid password reset link parameters.';
} else {
    $tokenHash = hash('sha256', $token);
    $db = getDB();

    $stmt = $db->prepare("
        SELECT id, email, expires_at, is_used 
        FROM password_resets 
        WHERE email = :email AND token_hash = :hash 
        LIMIT 1
    ");
    $stmt->execute([':email' => $email, ':hash' => $tokenHash]);
    $resetRow = $stmt->fetch();

    if ($resetRow) {
        if ($resetRow['is_used'] == 1) {
            $errors[] = 'This password reset link has already been used.';
        } elseif (strtotime($resetRow['expires_at']) < time()) {
            $errors[] = 'This password reset link has expired. Please request a new one.';
        } else {
            $tokenValid = true;
        }
    } else {
        $errors[] = 'Invalid or unrecognized password reset token.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tokenValid) {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($csrf)) {
        $errors[] = 'Security token expired or invalid.';
    }

    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            $newHash = password_hash($password, PASSWORD_BCRYPT);

            // 1. Update user password
            $upUser = $db->prepare("UPDATE users SET password_hash = :hash WHERE email = :email");
            $upUser->execute([':hash' => $newHash, ':email' => $email]);

            // 2. Invalidate reset token
            $upToken = $db->prepare("UPDATE password_resets SET is_used = 1 WHERE id = :id");
            $upToken->execute([':id' => $resetRow['id']]);

            // 3. Look up user ID for notification & log
            $uStmt = $db->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
            $uStmt->execute([':email' => $email]);
            $uid = (int)$uStmt->fetchColumn();

            if ($uid) {
                create_notification($uid, 'security', 'Password Changed', 'Your account password was successfully updated.', BASE_URL . '/login.php');
                log_activity($uid, 'password_reset_success', "Password successfully reset for {$email}");
            }

            $db->commit();

            set_flash_message('success', 'Your password has been changed successfully. You may now sign in.');
            header('Location: ' . BASE_URL . '/login.php');
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            error_log("Password reset failure: " . $e->getMessage());
            $errors[] = 'An error occurred while updating your password.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="stat-icon bg-success-subtle text-success mx-auto mb-2" style="width: 56px; height: 56px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center;">
                            <i class="bi bi-key-fill fs-3"></i>
                        </div>
                        <h3 class="fw-bold">Set New Password</h3>
                        <p class="text-muted small">Choose a strong password for <?= e($email) ?></p>
                    </div>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= e($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if ($tokenValid): ?>
                        <form method="POST" action="<?= BASE_URL ?>/reset-password.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="token" value="<?= e($token) ?>">
                            <input type="hidden" name="email" value="<?= e($email) ?>">

                            <div class="mb-3">
                                <label for="reg_password" class="form-label fw-semibold">New Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" id="reg_password" name="password" placeholder="At least 8 characters" required autofocus>
                                </div>
                                <div class="progress mt-2" style="height: 5px;">
                                    <div id="password-strength-bar" class="progress-bar bg-danger" role="progressbar" style="width: 0%;"></div>
                                </div>
                                <small class="text-muted">Strength: <span id="password-strength-text" class="fw-bold">Too short</span></small>
                            </div>

                            <div class="mb-4">
                                <label for="reg_confirm_password" class="form-label fw-semibold">Confirm New Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                    <input type="password" class="form-control" id="reg_confirm_password" name="confirm_password" placeholder="Re-type new password" required>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">
                                <i class="bi bi-check2-circle me-1"></i> Update Password
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="text-center mt-3">
                            <a href="<?= BASE_URL ?>/forgot-password.php" class="btn btn-outline-primary">
                                Request a New Reset Link
                            </a>
                        </div>
                    <?php endif; ?>

                    <div class="text-center mt-4 border-top pt-3">
                        <a href="<?= BASE_URL ?>/login.php" class="text-decoration-none small">
                            <i class="bi bi-arrow-left me-1"></i> Return to Sign In
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
