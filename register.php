<?php
/**
 * Candidate Registration
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/notification.php';

if (is_logged_in()) {
    header('Location: ' . BASE_URL . '/dashboard/index.php');
    exit;
}

$pageTitle = 'Create Account — AI Interview';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($token)) {
        $errors[] = 'Security verification failed (invalid CSRF token). Please refresh and try again.';
    }

    $fullName   = sanitize($_POST['full_name'] ?? '');
    $email      = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $password   = $_POST['password'] ?? '';
    $confirm    = $_POST['confirm_password'] ?? '';
    $expLevel   = sanitize($_POST['experience_level'] ?? 'Beginner');
    $careerGoal = sanitize($_POST['career_goal'] ?? 'Software Developer');
    $primaryTech= sanitize($_POST['primary_technology'] ?? 'Python');
    $terms      = isset($_POST['terms']);

    // Validations
    if (empty($fullName) || strlen($fullName) < 3) {
        $errors[] = 'Full name must be at least 3 characters long.';
    }
    if (!$email) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    if (!$terms) {
        $errors[] = 'You must accept the terms and conditions.';
    }

    if (empty($errors)) {
        $db = getDB();

        // Check for duplicate email
        $checkStmt = $db->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
        $checkStmt->execute([':email' => $email]);
        if ($checkStmt->fetch()) {
            $errors[] = 'An account with this email address is already registered.';
        } else {
            try {
                $db->beginTransaction();

                // 1. Create User
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $db->prepare("
                    INSERT INTO users (
                        role_id, full_name, email, password_hash, 
                        experience_level, career_goal, primary_technology, 
                        account_status, email_verified, created_at
                    ) VALUES (
                        2, :name, :email, :hash, 
                        :exp, :goal, :tech, 
                        'active', 1, NOW()
                    )
                ");
                $stmt->execute([
                    ':name'  => $fullName,
                    ':email' => $email,
                    ':hash'  => $hash,
                    ':exp'   => in_array($expLevel, ['Beginner', 'Intermediate', 'Advanced']) ? $expLevel : 'Beginner',
                    ':goal'  => $careerGoal,
                    ':tech'  => $primaryTech
                ]);
                $newUserId = (int)$db->lastInsertId();

                // 2. Create User Profile
                $profStmt = $db->prepare("
                    INSERT INTO user_profiles (user_id, bio, skills_summary, created_at)
                    VALUES (:uid, :bio, :skills, NOW())
                ");
                $profStmt->execute([
                    ':uid'    => $newUserId,
                    ':bio'    => "Aspiring {$careerGoal} focusing on {$primaryTech}.",
                    ':skills' => $primaryTech
                ]);

                // 3. Create User Statistics Record
                $statStmt = $db->prepare("
                    INSERT INTO user_stats (
                        user_id, total_interviews, completed_interviews, 
                        average_score, best_score, lowest_score, 
                        current_streak, longest_streak, career_readiness_score
                    ) VALUES (
                        :uid, 0, 0, 0.00, 0.00, 0.00, 0, 0, 0.00
                    )
                ");
                $statStmt->execute([':uid' => $newUserId]);

                // 4. Create Welcome Notification
                $notifStmt = $db->prepare("
                    INSERT INTO notifications (user_id, notification_type, title, message, action_url, is_read, created_at)
                    VALUES (:uid, 'welcome', 'Welcome to AI Interview!', 'Welcome to AI Interview! Your account has been successfully created. Start your first interview and improve your skills.', :url, 0, NOW())
                ");
                $notifStmt->execute([
                    ':uid' => $newUserId,
                    ':url' => BASE_URL . '/dashboard/start-interview.php'
                ]);

                // 5. Log Registration Activity
                log_activity($newUserId, 'registration', "New candidate account registered: {$email}");

                $db->commit();

                // Auto-login newly registered user
                regenerate_session();
                $_SESSION['user_id'] = $newUserId;
                $_SESSION['user_role_id'] = 2;
                $_SESSION['user_role_name'] = 'candidate';
                $_SESSION['user_name'] = $fullName;

                set_flash_message('success', 'Welcome to AI Interview! Your account has been created successfully.');
                header('Location: ' . BASE_URL . '/dashboard/index.php');
                exit;

            } catch (Exception $e) {
                $db->rollBack();
                error_log("Registration transaction failed: " . $e->getMessage());
                $errors[] = 'A system error occurred during registration. Please try again.';
            }
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="stat-icon bg-primary-subtle text-primary mx-auto mb-2" style="width: 56px; height: 56px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center;">
                            <i class="bi bi-person-plus-fill fs-3"></i>
                        </div>
                        <h3 class="fw-bold">Create Free Account</h3>
                        <p class="text-muted small">Join AI Interview and elevate your technical skills</p>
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

                    <form method="POST" action="<?= BASE_URL ?>/register.php" novalidate>
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="full_name" class="form-label fw-semibold">Full Name</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-person"></i></span>
                                <input type="text" class="form-control" id="full_name" name="full_name" value="<?= e($_POST['full_name'] ?? '') ?>" placeholder="e.g. Jane Doe" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="name@example.com" required>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-sm-6">
                                <label for="experience_level" class="form-label fw-semibold">Experience Level</label>
                                <select class="form-select" id="experience_level" name="experience_level">
                                    <option value="Beginner" <?= (($_POST['experience_level'] ?? '') === 'Beginner') ? 'selected' : '' ?>>Beginner (0-1 yrs)</option>
                                    <option value="Intermediate" <?= (($_POST['experience_level'] ?? '') === 'Intermediate') ? 'selected' : '' ?>>Intermediate (2-4 yrs)</option>
                                    <option value="Advanced" <?= (($_POST['experience_level'] ?? '') === 'Advanced') ? 'selected' : '' ?>>Advanced (5+ yrs)</option>
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label for="primary_technology" class="form-label fw-semibold">Primary Skill</label>
                                <select class="form-select" id="primary_technology" name="primary_technology">
                                    <option value="Python">Python</option>
                                    <option value="Java">Java</option>
                                    <option value="SQL">SQL / Databases</option>
                                    <option value="Web Development">HTML/CSS/JavaScript</option>
                                    <option value="Data Science">Data Science</option>
                                    <option value="Machine Learning">Machine Learning</option>
                                    <option value="Cloud Computing">Cloud Computing</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="career_goal" class="form-label fw-semibold">Career Goal</label>
                            <select class="form-select" id="career_goal" name="career_goal">
                                <option value="Software Developer">Software Developer</option>
                                <option value="Full Stack Developer">Full Stack Developer</option>
                                <option value="Python Developer">Python Developer</option>
                                <option value="Java Developer">Java Developer</option>
                                <option value="Data Analyst">Data Analyst</option>
                                <option value="Data Scientist">Data Scientist</option>
                                <option value="Machine Learning Engineer">Machine Learning Engineer</option>
                                <option value="AI Engineer">AI Engineer</option>
                                <option value="Database Developer">Database Developer</option>
                                <option value="Cloud Engineer">Cloud Engineer</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="reg_password" class="form-label fw-semibold">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control" id="reg_password" name="password" placeholder="At least 8 characters" required>
                            </div>
                            <!-- Password Strength Indicator -->
                            <div class="progress mt-2" style="height: 5px;">
                                <div id="password-strength-bar" class="progress-bar bg-danger" role="progressbar" style="width: 0%;"></div>
                            </div>
                            <small class="text-muted">Strength: <span id="password-strength-text" class="fw-bold">Too short</span></small>
                        </div>

                        <div class="mb-3">
                            <label for="reg_confirm_password" class="form-label fw-semibold">Confirm Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                <input type="password" class="form-control" id="reg_confirm_password" name="confirm_password" placeholder="Re-type password" required>
                            </div>
                        </div>

                        <div class="mb-4 form-check">
                            <input type="checkbox" class="form-check-input" id="terms" name="terms" required>
                            <label class="form-check-label small text-muted" for="terms">
                                I agree to the <a href="#" class="text-decoration-none">Terms of Service</a> and <a href="#" class="text-decoration-none">Privacy Policy</a>
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                            <i class="bi bi-check-circle me-1"></i> Register Account
                        </button>
                    </form>

                    <div class="text-center mt-4 border-top pt-3">
                        <span class="text-muted small">Already have an account?</span>
                        <a href="<?= BASE_URL ?>/login.php" class="fw-semibold text-decoration-none ms-1">Sign In</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
