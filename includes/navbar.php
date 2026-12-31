<?php
/**
 * Dynamic Role-Aware Navigation Bar
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow-sm py-2">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="<?= BASE_URL ?>/index.php">
            <i class="bi bi-cpu-fill text-primary fs-3 me-2"></i>
            <span>AI</span>&nbsp;INTERVIEW
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <?php if (is_logged_in()): ?>
                    <?php if (is_admin()): ?>
                        <!-- Admin Navigation Links -->
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>/admin/index.php"><i class="bi bi-speedometer2 me-1"></i>Admin Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>/admin/users.php"><i class="bi bi-people me-1"></i>Users</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>/admin/questions.php"><i class="bi bi-question-circle me-1"></i>Questions</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>/admin/interviews.php"><i class="bi bi-journal-text me-1"></i>Interviews</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>/admin/reports.php"><i class="bi bi-graph-up me-1"></i>Reports</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>/admin/notifications.php"><i class="bi bi-megaphone me-1"></i>Announcements</a>
                        </li>
                    <?php else: ?>
                        <!-- Candidate Navigation Links -->
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>/dashboard/index.php"><i class="bi bi-house me-1"></i>Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>/dashboard/start-interview.php"><i class="bi bi-play-circle me-1"></i>New Interview</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>/dashboard/interviews.php"><i class="bi bi-clock-history me-1"></i>History</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>/dashboard/performance.php"><i class="bi bi-bar-chart-line me-1"></i>Performance</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= BASE_URL ?>/dashboard/recommendations.php"><i class="bi bi-lightbulb me-1"></i>AI Coach</a>
                        </li>
                    <?php endif; ?>
                <?php else: ?>
                    <!-- Public Guest Links -->
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/index.php#features">Features</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/index.php#how-it-works">How It Works</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/index.php#about">About Project</a></li>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <?php if (is_logged_in()): ?>
                    <!-- Notification Bell with Counter -->
                    <a href="<?= BASE_URL ?>/dashboard/notifications.php" class="btn btn-outline-secondary position-relative text-white border-0 me-2" title="Notifications">
                        <i class="bi bi-bell fs-5"></i>
                        <span id="navbar-notif-badge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger <?= ($unreadNotifCount > 0) ? '' : 'd-none' ?>">
                            <?= $unreadNotifCount ?>
                        </span>
                    </a>

                    <!-- User Profile Dropdown -->
                    <div class="dropdown">
                        <button class="btn btn-outline-light dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle fs-5"></i>
                            <span><?= e($currentUser['full_name'] ?? 'Account') ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow">
                            <li><h6 class="dropdown-header text-muted"><?= e($currentUser['email'] ?? '') ?></h6></li>
                            <li><span class="dropdown-item-text"><span class="badge bg-primary-subtle text-primary"><?= e(ucfirst($currentUser['role_name'] ?? 'Candidate')) ?></span></span></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= BASE_URL ?>/dashboard/profile.php"><i class="bi bi-person me-2"></i>My Profile</a></li>
                            <li><a class="dropdown-item" href="<?= BASE_URL ?>/dashboard/edit-profile.php"><i class="bi bi-pencil-square me-2"></i>Edit Profile</a></li>
                            <?php if (is_admin()): ?>
                                <li><a class="dropdown-item text-warning" href="<?= BASE_URL ?>/admin/index.php"><i class="bi bi-shield-lock me-2"></i>Admin Panel</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <!-- Guest Login / Registration Buttons -->
                    <a href="<?= BASE_URL ?>/login.php" class="btn btn-outline-light me-1">Login</a>
                    <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary">Start Practicing</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
