<?php
/**
 * User Profile View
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

// Fetch Profile data
$pStmt = $db->prepare("SELECT * FROM user_profiles WHERE user_id = :uid LIMIT 1");
$pStmt->execute([':uid' => $userId]);
$profile = $pStmt->fetch() ?: [];

// Fetch Earned Achievements / Badges
$bStmt = $db->prepare("
    SELECT a.badge_name, a.badge_icon, a.description, ua.earned_at
    FROM user_achievements ua
    JOIN achievements a ON ua.achievement_id = a.id
    WHERE ua.user_id = :uid
    ORDER BY ua.earned_at DESC
");
$bStmt->execute([':uid' => $userId]);
$earnedBadges = $bStmt->fetchAll();

$pageTitle = 'My Profile — AI Interview';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row g-4">
        <!-- Profile Overview Card -->
        <div class="col-lg-4">
            <div class="card shadow-sm text-center p-4">
                <div class="position-relative d-inline-block mx-auto mb-3">
                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto fs-1 fw-bold" style="width: 100px; height: 100px;">
                        <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
                    </div>
                </div>
                <h4 class="fw-bold mb-1"><?= e($user['full_name']) ?></h4>
                <p class="text-muted small mb-2"><?= e($user['email']) ?></p>
                <div>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle me-1">
                        <?= e($user['career_goal']) ?>
                    </span>
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                        <?= e($user['experience_level']) ?>
                    </span>
                </div>

                <hr class="my-4">

                <div class="text-start">
                    <div class="mb-2 small">
                        <strong>Member Since:</strong> <span class="text-muted float-end"><?= format_date($user['created_at'], 'M d, Y') ?></span>
                    </div>
                    <div class="mb-2 small">
                        <strong>Last Login:</strong> <span class="text-muted float-end"><?= format_date($user['last_login']) ?></span>
                    </div>
                    <div class="mb-2 small">
                        <strong>Primary Skill:</strong> <span class="text-muted float-end"><?= e($user['primary_technology']) ?></span>
                    </div>
                </div>

                <div class="mt-4">
                    <a href="<?= BASE_URL ?>/dashboard/edit-profile.php" class="btn btn-outline-primary w-100">
                        <i class="bi bi-pencil-square me-1"></i> Edit Profile
                    </a>
                </div>
            </div>
        </div>

        <!-- Detailed Profile & Badges -->
        <div class="col-lg-8">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-person-lines-fill me-2 text-primary"></i>Profile Details</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="text-muted small fw-semibold">Phone Number</label>
                            <p class="fw-medium mb-0"><?= e($profile['phone'] ?? 'Not provided') ?></p>
                        </div>
                        <div class="col-sm-6">
                            <label class="text-muted small fw-semibold">GitHub Profile</label>
                            <p class="mb-0">
                                <?php if (!empty($profile['github_url'])): ?>
                                    <a href="<?= e($profile['github_url']) ?>" target="_blank" class="text-decoration-none">
                                        <i class="bi bi-github me-1"></i><?= e($profile['github_url']) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">Not provided</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="col-sm-6">
                            <label class="text-muted small fw-semibold">LinkedIn Profile</label>
                            <p class="mb-0">
                                <?php if (!empty($profile['linkedin_url'])): ?>
                                    <a href="<?= e($profile['linkedin_url']) ?>" target="_blank" class="text-decoration-none">
                                        <i class="bi bi-linkedin me-1 text-primary"></i><?= e($profile['linkedin_url']) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">Not provided</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="col-sm-6">
                            <label class="text-muted small fw-semibold">Skills Summary</label>
                            <p class="fw-medium mb-0"><?= e($profile['skills_summary'] ?? 'None added yet.') ?></p>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="text-muted small fw-semibold">Bio / Candidate Summary</label>
                        <p class="p-3 bg-light rounded text-secondary mb-0">
                            <?= nl2br(e($profile['bio'] ?? 'No bio has been added yet.')) ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Gamification Badges Card -->
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-trophy-fill me-2 text-warning"></i>Earned Achievements</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($earnedBadges)): ?>
                        <p class="text-muted mb-0">
                            <i class="bi bi-award me-1"></i>No achievements unlocked yet. Complete mock interviews and maintain streaks to earn badges!
                        </p>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($earnedBadges as $badge): ?>
                                <div class="col-sm-6 col-md-4">
                                    <div class="p-3 border rounded text-center h-100 bg-light">
                                        <i class="bi <?= e($badge['badge_icon']) ?> fs-1 text-warning mb-2 d-block"></i>
                                        <h6 class="fw-bold mb-1"><?= e($badge['badge_name']) ?></h6>
                                        <p class="small text-muted mb-1"><?= e($badge['description']) ?></p>
                                        <small class="text-secondary font-monospace" style="font-size: 0.75rem;">Unlocked <?= format_date($badge['earned_at'], 'M d, Y') ?></small>
                                    </div>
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
