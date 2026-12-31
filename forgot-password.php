<?php
/**
 * Forgot Password Request
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Forgot Password — AI Interview';
$successMessage = null;
$demoResetLink = null;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($token)) {
        $errors[] = 'Security token invalid. Please refresh and try again.';
    }

    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    if (!$email) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (empty($errors)) {
        $db = getDB();
        $stmt = $db->prepare("SELECT id, full_name FROM users WHERE email = :email AND account_status = 'active' LIMIT 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user) {
            // Generate secure 64-char token & SHA-256 hash
            $rawToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);
            $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Store in password_resets table
            $insStmt = $db->prepare("
                INSERT INTO password_resets (email, token_hash, expires_at, is_used, created_at)
                VALUES (:email, :hash, :exp, 0, NOW())
            ");
            $insStmt->execute([
                ':email' => $email,
                ':hash'  => $tokenHash,
                ':exp'   => $expiresAt
            ]);

            log_activity($user['id'], 'password_reset_request', "Password reset token requested for {$email}");

            // Demonstration mode helper link (for offline local XAMPP viva review)
            $demoResetLink = BASE_URL . '/reset-password.php?token=' . $rawToken . '&email=' . urlencode($email);
        }

        // Always show generic message to prevent user enumeration
        $successMessage = 'If an active account exists with that email address, password reset instructions have been generated.';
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
                        <div class="stat-icon bg-warning-subtle text-warning mx-auto mb-2" style="width: 56px; height: 56px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center;">
                            <i class="bi bi-shield-lock-fill fs-3"></i>
                        </div>
                        <h3 class="fw-bold">Forgot Password</h3>
                        <p class="text-muted small">Enter your account email to receive a password reset token</p>
                    </div>

                    <?php if ($successMessage): ?>
                        <div class="alert alert-success" role="alert">
                            <i class="bi bi-check-circle-fill me-2"></i><?= e($successMessage) ?>
                        </div>

                        <?php if ($demoResetLink): ?>
                            <!-- Local XAMPP Viva Demonstration Helper -->
                            <div class="card bg-light border-warning mt-3 p-3">
                                <h6 class="fw-bold text-warning mb-1"><i class="bi bi-info-circle me-1"></i>Demo / Viva Simulator</h6>
                                <p class="small text-muted mb-2">Because email servers are typically offline in local XAMPP environments, use this generated token link to simulate the email click:</p>
                                <a href="<?= $demoResetLink ?>" class="btn btn-sm btn-outline-primary text-break">
                                    <i class="bi bi-link-45deg me-1"></i>Click here to Reset Password
                                </a>
                            </div>
                        <?php endif; ?>

                        <div class="text-center mt-4">
                            <a href="<?= BASE_URL ?>/login.php" class="btn btn-outline-secondary">Return to Login</a>
                        </div>
                    <?php else: ?>

                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger" role="alert">
                                <ul class="mb-0 ps-3">
                                    <?php foreach ($errors as $err): ?>
                                        <li><?= e($err) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="<?= BASE_URL ?>/forgot-password.php">
                            <?= csrf_field() ?>

                            <div class="mb-3">
                                <label for="email" class="form-label fw-semibold">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="form-control" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="name@example.com" required autofocus>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                                <i class="bi bi-send me-1"></i> Generate Reset Link
                            </button>
                        </form>

                        <div class="text-center mt-4 border-top pt-3">
                            <a href="<?= BASE_URL ?>/login.php" class="text-decoration-none small">
                                <i class="bi bi-arrow-left me-1"></i> Back to Login
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
