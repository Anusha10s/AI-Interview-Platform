<?php
/**
 * Edit User Profile
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

$user = current_user();
$userId = (int)$user['id'];
$db = getDB();

$pStmt = $db->prepare("SELECT * FROM user_profiles WHERE user_id = :uid LIMIT 1");
$pStmt->execute([':uid' => $userId]);
$profile = $pStmt->fetch() ?: [];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($token)) {
        $errors[] = 'Security token invalid. Please refresh and try again.';
    }

    $fullName   = sanitize($_POST['full_name'] ?? '');
    $expLevel   = sanitize($_POST['experience_level'] ?? 'Beginner');
    $careerGoal = sanitize($_POST['career_goal'] ?? 'Software Developer');
    $primaryTech= sanitize($_POST['primary_technology'] ?? 'Python');

    $phone      = sanitize($_POST['phone'] ?? '');
    $github     = filter_var(trim($_POST['github_url'] ?? ''), FILTER_VALIDATE_URL) ? trim($_POST['github_url']) : '';
    $linkedin   = filter_var(trim($_POST['linkedin_url'] ?? ''), FILTER_VALIDATE_URL) ? trim($_POST['linkedin_url']) : '';
    $skillsSum  = sanitize($_POST['skills_summary'] ?? '');
    $bio        = sanitize($_POST['bio'] ?? '');

    if (empty($fullName) || strlen($fullName) < 3) {
        $errors[] = 'Full name must be at least 3 characters long.';
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            // 1. Update users table (Safe fields only)
            $uStmt = $db->prepare("
                UPDATE users SET 
                    full_name = :name,
                    experience_level = :exp,
                    career_goal = :goal,
                    primary_technology = :tech
                WHERE id = :uid
            ");
            $uStmt->execute([
                ':name' => $fullName,
                ':exp'  => in_array($expLevel, ['Beginner', 'Intermediate', 'Advanced']) ? $expLevel : 'Beginner',
                ':goal' => $careerGoal,
                ':tech' => $primaryTech,
                ':uid'  => $userId
            ]);

            // 2. Update or Insert user_profiles table
            $upStmt = $db->prepare("
                INSERT INTO user_profiles (user_id, phone, github_url, linkedin_url, skills_summary, bio, updated_at)
                VALUES (:uid, :phone, :github, :linkedin, :skills, :bio, NOW())
                ON DUPLICATE KEY UPDATE
                    phone = VALUES(phone),
                    github_url = VALUES(github_url),
                    linkedin_url = VALUES(linkedin_url),
                    skills_summary = VALUES(skills_summary),
                    bio = VALUES(bio),
                    updated_at = NOW()
            ");
            $upStmt->execute([
                ':uid'      => $userId,
                ':phone'    => $phone,
                ':github'   => $github,
                ':linkedin' => $linkedin,
                ':skills'   => $skillsSum,
                ':bio'      => $bio
            ]);

            // 3. Update session cache
            $_SESSION['user_name'] = $fullName;

            log_activity($userId, 'profile_updated', "Profile details updated.");
            $db->commit();

            set_flash_message('success', 'Your profile has been updated successfully.');
            header('Location: ' . BASE_URL . '/dashboard/profile.php');
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            error_log("Profile update failed: " . $e->getMessage());
            $errors[] = 'An error occurred while saving profile changes.';
        }
    }
}

$pageTitle = 'Edit Profile — AI Interview';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-pencil-square me-2 text-primary"></i>Edit Profile Information</h5>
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

                    <form method="POST" action="<?= BASE_URL ?>/dashboard/edit-profile.php">
                        <?= csrf_field() ?>

                        <h6 class="fw-bold text-secondary text-uppercase small mb-3">Basic Information</h6>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="full_name" class="form-label fw-semibold">Full Name</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" value="<?= e($user['full_name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Email Address</label>
                                <input type="email" class="form-control bg-light" value="<?= e($user['email']) ?>" readonly disabled>
                                <small class="text-muted">Email address cannot be changed directly.</small>
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label for="experience_level" class="form-label fw-semibold">Experience Level</label>
                                <select class="form-select" id="experience_level" name="experience_level">
                                    <option value="Beginner" <?= ($user['experience_level'] === 'Beginner') ? 'selected' : '' ?>>Beginner</option>
                                    <option value="Intermediate" <?= ($user['experience_level'] === 'Intermediate') ? 'selected' : '' ?>>Intermediate</option>
                                    <option value="Advanced" <?= ($user['experience_level'] === 'Advanced') ? 'selected' : '' ?>>Advanced</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="career_goal" class="form-label fw-semibold">Career Goal</label>
                                <select class="form-select" id="career_goal" name="career_goal">
                                    <option value="Software Developer" <?= ($user['career_goal'] === 'Software Developer') ? 'selected' : '' ?>>Software Developer</option>
                                    <option value="Full Stack Developer" <?= ($user['career_goal'] === 'Full Stack Developer') ? 'selected' : '' ?>>Full Stack Developer</option>
                                    <option value="Python Developer" <?= ($user['career_goal'] === 'Python Developer') ? 'selected' : '' ?>>Python Developer</option>
                                    <option value="Java Developer" <?= ($user['career_goal'] === 'Java Developer') ? 'selected' : '' ?>>Java Developer</option>
                                    <option value="Data Analyst" <?= ($user['career_goal'] === 'Data Analyst') ? 'selected' : '' ?>>Data Analyst</option>
                                    <option value="Data Scientist" <?= ($user['career_goal'] === 'Data Scientist') ? 'selected' : '' ?>>Data Scientist</option>
                                    <option value="Machine Learning Engineer" <?= ($user['career_goal'] === 'Machine Learning Engineer') ? 'selected' : '' ?>>Machine Learning Engineer</option>
                                    <option value="AI Engineer" <?= ($user['career_goal'] === 'AI Engineer') ? 'selected' : '' ?>>AI Engineer</option>
                                    <option value="Database Developer" <?= ($user['career_goal'] === 'Database Developer') ? 'selected' : '' ?>>Database Developer</option>
                                    <option value="Cloud Engineer" <?= ($user['career_goal'] === 'Cloud Engineer') ? 'selected' : '' ?>>Cloud Engineer</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="primary_technology" class="form-label fw-semibold">Primary Skill</label>
                                <select class="form-select" id="primary_technology" name="primary_technology">
                                    <option value="Python" <?= ($user['primary_technology'] === 'Python') ? 'selected' : '' ?>>Python</option>
                                    <option value="Java" <?= ($user['primary_technology'] === 'Java') ? 'selected' : '' ?>>Java</option>
                                    <option value="SQL" <?= ($user['primary_technology'] === 'SQL') ? 'selected' : '' ?>>SQL / DBMS</option>
                                    <option value="Web Development" <?= ($user['primary_technology'] === 'Web Development') ? 'selected' : '' ?>>Web Development</option>
                                    <option value="Data Science" <?= ($user['primary_technology'] === 'Data Science') ? 'selected' : '' ?>>Data Science</option>
                                    <option value="Machine Learning" <?= ($user['primary_technology'] === 'Machine Learning') ? 'selected' : '' ?>>Machine Learning</option>
                                </select>
                            </div>
                        </div>

                        <hr class="my-4">
                        <h6 class="fw-bold text-secondary text-uppercase small mb-3">Contact & Links</h6>
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label for="phone" class="form-label fw-semibold">Phone Number</label>
                                <input type="text" class="form-control" id="phone" name="phone" value="<?= e($profile['phone'] ?? '') ?>" placeholder="+1 234 567 8900">
                            </div>
                            <div class="col-md-4">
                                <label for="github_url" class="form-label fw-semibold">GitHub URL</label>
                                <input type="url" class="form-control" id="github_url" name="github_url" value="<?= e($profile['github_url'] ?? '') ?>" placeholder="https://github.com/username">
                            </div>
                            <div class="col-md-4">
                                <label for="linkedin_url" class="form-label fw-semibold">LinkedIn URL</label>
                                <input type="url" class="form-control" id="linkedin_url" name="linkedin_url" value="<?= e($profile['linkedin_url'] ?? '') ?>" placeholder="https://linkedin.com/in/username">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="skills_summary" class="form-label fw-semibold">Skills Summary (Comma-separated)</label>
                            <input type="text" class="form-control" id="skills_summary" name="skills_summary" value="<?= e($profile['skills_summary'] ?? '') ?>" placeholder="e.g. Python, Django, MySQL, Docker, REST APIs">
                        </div>

                        <div class="mb-4">
                            <label for="bio" class="form-label fw-semibold">Candidate Bio</label>
                            <textarea class="form-control" id="bio" name="bio" rows="4" placeholder="Brief summary of your academic background, technical focus, and career aspirations."><?= e($profile['bio'] ?? '') ?></textarea>
                        </div>

                        <div class="d-flex justify-content-between align-items-center">
                            <a href="<?= BASE_URL ?>/dashboard/profile.php" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
                                <i class="bi bi-check2 me-1"></i> Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
