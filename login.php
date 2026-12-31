<?php
/**
 * User Login
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: ' . (is_admin() ? BASE_URL . '/admin/index.php' : BASE_URL . '/dashboard/index.php'));
    exit;
}

$pageTitle = 'Login — AI Interview';
$errors = [];
$redirect = $_GET['redirect'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($token)) {
        $errors[] = 'Security token invalid. Please refresh and try again.';
    }

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

    if (empty($email) || empty($password)) {
        $errors[] = 'Please enter both email address and password.';
    } elseif (check_login_throttle($email, $ip)) {
        $errors[] = 'Too many failed login attempts. Please wait ' . LOGIN_LOCKOUT_MINUTES . ' minutes before retrying.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("
            SELECT u.*, r.role_name 
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE u.email = :email
            LIMIT 1
        ");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            if ($user['account_status'] !== 'active') {
                $errors[] = 'Your account has been deactivated or suspended. Please contact the administrator.';
            } else {
                // Successful login
                clear_login_attempts($email, $ip);
                regenerate_session();

                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['user_role_id'] = (int)$user['role_id'];
                $_SESSION['user_role_name'] = $user['role_name'];
                $_SESSION['user_name'] = $user['full_name'];

                // Update last login timestamp
                $upStmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = :id");
                $upStmt->execute([':id' => $user['id']]);

                // Audit logging
                log_activity($user['id'], 'login', "Successful login by {$user['email']}");

                set_flash_message('success', 'Welcome back, ' . $user['full_name'] . '!');

                // Route destination
                if (!empty($redirect) && strpos($redirect, 'http') === false) {
                    header('Location: ' . urldecode($redirect));
                } elseif ($user['role_name'] === 'admin') {
                    header('Location: ' . BASE_URL . '/admin/index.php');
                } else {
                    header('Location: ' . BASE_URL . '/dashboard/index.php');
                }
                exit;
            }
        } else {
            // Failed attempt: record throttle & generic message
            record_login_attempt($email, $ip);
            $errors[] = 'Invalid email or password. Please try again.';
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
                        <div class="stat-icon bg-primary-subtle text-primary mx-auto mb-2" style="width: 56px; height: 56px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center;">
                            <i class="bi bi-box-arrow-in-right fs-3"></i>
                        </div>
                        <h3 class="fw-bold">Candidate & Admin Sign In</h3>
                        <p class="text-muted small">Access your personalized interview analytics</p>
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

                    <!-- Demo Credentials Helper Callout -->
                    <div class="alert alert-info py-2 small mb-4">
                        <i class="bi bi-key-fill me-1"></i><strong>Demo Admin Account:</strong><br>
                        Email: <code>admin@aiinterview.com</code> | Password: <code>Admin@12345</code>
                    </div>

                    <form method="POST" action="<?= BASE_URL ?>/login.php<?= !empty($redirect) ? '?redirect=' . urlencode($redirect) : '' ?>">
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="name@example.com" required autofocus>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <label for="password" class="form-label fw-semibold">Password</label>
                                <a href="<?= BASE_URL ?>/forgot-password.php" class="small text-decoration-none">Forgot password?</a>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" placeholder="Enter password" required>
                            </div>
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="remember" name="remember">
                            <label class="form-check-label small text-muted" for="remember">Remember this device</label>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
                        </button>
                    </form>

                    <div class="text-center mt-4 border-top pt-3">
                        <span class="text-muted small">Don't have an account?</span>
                        <a href="<?= BASE_URL ?>/register.php" class="fw-semibold text-decoration-none ms-1">Register Now</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
