<?php
/**
 * Landing Page
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'AI Interview — Practice Smarter. Interview Better.';

// Fetch live statistics from MySQL for display
$db = getDB();
$totalQuestions = (int)$db->query("SELECT COUNT(*) FROM questions WHERE is_active = 1")->fetchColumn();
$totalSkills    = (int)$db->query("SELECT COUNT(*) FROM skills")->fetchColumn();
$totalInterviews = (int)$db->query("SELECT COUNT(*) FROM interviews WHERE status = 'completed'")->fetchColumn();

include __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-gradient py-5 text-center text-lg-start">
    <div class="container py-lg-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 mb-3 fs-6">
                    <i class="bi bi-stars me-1"></i> Intelligent Mock Interview Engine
                </span>
                <h1 class="display-4 fw-extrabold text-white mb-3 lh-sm">
                    Ace Your Next Technical & HR Interview with <span class="text-primary">AI</span>
                </h1>
                <p class="lead text-light opacity-75 mb-4">
                    Practice realistic interviews, receive instant multi-dimensional evaluation, dynamically detect weak competencies, and accelerate your career readiness with personalized AI study roadmaps.
                </p>
                <div class="d-flex flex-wrap gap-3 justify-content-center justify-content-lg-start">
                    <?php if (is_logged_in()): ?>
                        <a href="<?= BASE_URL ?>/dashboard/start-interview.php" class="btn btn-primary btn-lg px-4 py-3 shadow">
                            <i class="bi bi-play-circle-fill me-2"></i>Start Mock Interview
                        </a>
                        <a href="<?= BASE_URL ?>/dashboard/index.php" class="btn btn-outline-light btn-lg px-4 py-3">
                            <i class="bi bi-speedometer2 me-2"></i>Go to Dashboard
                        </a>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary btn-lg px-4 py-3 shadow">
                            <i class="bi bi-rocket-takeoff-fill me-2"></i>Start Practicing Free
                        </a>
                        <a href="<?= BASE_URL ?>/login.php" class="btn btn-outline-light btn-lg px-4 py-3">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Candidate Login
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Live Metrics -->
                <div class="row pt-5 mt-2 text-start g-4 border-top border-secondary-subtle">
                    <div class="col-4">
                        <h3 class="fw-bold text-white mb-0"><?= max(35, $totalQuestions) ?>+</h3>
                        <small class="text-secondary">Curated Questions</small>
                    </div>
                    <div class="col-4">
                        <h3 class="fw-bold text-white mb-0"><?= max(12, $totalSkills) ?></h3>
                        <small class="text-secondary">Skill Domains</small>
                    </div>
                    <div class="col-4">
                        <h3 class="fw-bold text-white mb-0">100%</h3>
                        <small class="text-secondary">Adaptive AI Flow</small>
                    </div>
                </div>
            </div>

            <div class="col-lg-5 text-center">
                <div class="card bg-dark text-white border-secondary shadow-lg p-4 text-start">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-danger"><i class="bi bi-record-fill me-1"></i>Live Adaptive Demo</span>
                        <span class="text-secondary small font-monospace">Python &bull; Q3 of 10</span>
                    </div>
                    <h6 class="text-info fw-bold mb-2">Topic: Data Structures & Mutability</h6>
                    <p class="small text-light mb-3">
                        “Explain the core differences between a list and tuple in Python. When would you choose one over the other in terms of performance?”
                    </p>
                    <div class="p-2 bg-black bg-opacity-50 rounded border border-secondary mb-3 small text-secondary font-monospace">
                        Candidate Answer: Lists are mutable dynamic arrays, whereas tuples are immutable read-only sequences...
                    </div>
                    <div class="p-3 bg-primary bg-opacity-10 border border-primary rounded">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-bold text-primary"><i class="bi bi-cpu me-1"></i>AI Score: 88/100</span>
                            <span class="badge bg-success">Next Difficulty: Advanced ↑</span>
                        </div>
                        <p class="small text-secondary mb-0">
                            Strong technical depth on memory efficiency. System adapting question to Advanced Decorators.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section id="features" class="py-5">
    <div class="container py-4">
        <div class="text-center max-w-700 mx-auto mb-5">
            <span class="text-primary fw-bold text-uppercase small">Core Capabilities</span>
            <h2 class="fw-bold mt-1">Why Prepare with AI Interview?</h2>
            <p class="text-muted">A comprehensive end-to-end framework matching tier-1 tech hiring standards.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 p-3 card-hover">
                    <div class="card-body">
                        <div class="stat-icon bg-primary-subtle text-primary mb-3">
                            <i class="bi bi-cpu fs-3"></i>
                        </div>
                        <h5 class="card-title fw-bold">Adaptive AI Difficulty</h5>
                        <p class="card-text text-muted">
                            Questions adapt deterministically based on your previous answers. Scoring ≥80% scales difficulty up; scoring &lt;60% triggers targeted reinforcement.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="card h-100 p-3 card-hover">
                    <div class="card-body">
                        <div class="stat-icon bg-success-subtle text-success mb-3">
                            <i class="bi bi-clipboard2-check fs-3"></i>
                        </div>
                        <h5 class="card-title fw-bold">7-Dimension Evaluation</h5>
                        <p class="card-text text-muted">
                            Each answer is rated across Relevance, Correctness, Completeness, Technical Depth, Clarity, Confidence, and Communication.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="card h-100 p-3 card-hover">
                    <div class="card-body">
                        <div class="stat-icon bg-warning-subtle text-warning mb-3">
                            <i class="bi bi-radar fs-3"></i>
                        </div>
                        <h5 class="card-title fw-bold">Weakness Detection</h5>
                        <p class="card-text text-muted">
                            The system continuously logs topic-level proficiencies to isolate exact weak areas (e.g., SQL JOINs, Python GC, STAR method).
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="card h-100 p-3 card-hover">
                    <div class="card-body">
                        <div class="stat-icon bg-info-subtle text-info mb-3">
                            <i class="bi bi-calendar2-range fs-3"></i>
                        </div>
                        <h5 class="card-title fw-bold">Personalized 7-Day Roadmap</h5>
                        <p class="card-text text-muted">
                            Automatically generates a tailored multi-day study schedule with actionable milestones derived from your detected weaknesses.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="card h-100 p-3 card-hover">
                    <div class="card-body">
                        <div class="stat-icon bg-danger-subtle text-danger mb-3">
                            <i class="bi bi-speedometer fs-3"></i>
                        </div>
                        <h5 class="card-title fw-bold">Career Readiness Score</h5>
                        <p class="card-text text-muted">
                            A rigorous mathematical metric combining technical score, communication clarity, interview consistency, and skill coverage.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="card h-100 p-3 card-hover">
                    <div class="card-body">
                        <div class="stat-icon bg-secondary-subtle text-secondary mb-3">
                            <i class="bi bi-shield-check fs-3"></i>
                        </div>
                        <h5 class="card-title fw-bold">High Reliability Fallback</h5>
                        <p class="card-text text-muted">
                            Runs seamlessly with Google Gemini API or completely offline via our deterministic built-in local rubric evaluation engine.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- How It Works Section -->
<section id="how-it-works" class="py-5 bg-white border-top border-bottom">
    <div class="container py-4">
        <div class="text-center max-w-700 mx-auto mb-5">
            <span class="text-primary fw-bold text-uppercase small">Candidate Journey</span>
            <h2 class="fw-bold mt-1">How AI Interview Works</h2>
            <p class="text-muted">Mastering technical and behavioral rounds in 4 simple steps.</p>
        </div>

        <div class="row g-4 text-center">
            <div class="col-md-3">
                <div class="p-4">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3 fs-4 fw-bold" style="width: 64px; height: 64px;">1</div>
                    <h5 class="fw-bold">Configure Interview</h5>
                    <p class="text-muted small">Select your target career, technology (Python, Java, SQL), question count, and adaptive difficulty.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-4">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3 fs-4 fw-bold" style="width: 64px; height: 64px;">2</div>
                    <h5 class="fw-bold">Answer Questions</h5>
                    <p class="text-muted small">Respond under realistic conditions with live character counters, stopwatches, and technical guidance.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-4">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3 fs-4 fw-bold" style="width: 64px; height: 64px;">3</div>
                    <h5 class="fw-bold">Instant Evaluation</h5>
                    <p class="text-muted small">Receive immediate 7-dimension scoring, highlighting exact strengths and critical conceptual gaps.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-4">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3 fs-4 fw-bold" style="width: 64px; height: 64px;">4</div>
                    <h5 class="fw-bold">Targeted Practice</h5>
                    <p class="text-muted small">Follow your personalized improvement plan and track your readiness progression over time.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action -->
<section class="py-5 text-center bg-light">
    <div class="container py-4">
        <h2 class="fw-bold mb-3">Ready to Elevate Your Interview Performance?</h2>
        <p class="lead text-muted mb-4">Join candidates practicing with intelligent, adaptive AI evaluation today.</p>
        <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary btn-lg px-5 py-3 shadow">
            Create Free Account & Start
        </a>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
