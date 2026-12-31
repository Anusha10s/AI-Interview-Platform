<?php
/**
 * Global Page Footer
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */
?>
</main>

<footer class="py-5 mt-5 border-top border-secondary-subtle">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="d-flex align-items-center mb-3">
                    <i class="bi bi-cpu-fill text-primary fs-3 me-2"></i>
                    <h5 class="mb-0 text-white fw-bold">AI INTERVIEW</h5>
                </div>
                <p class="text-secondary mb-3">
                    “Practice Smarter. Interview Better.” — An intelligent web-based mock interview preparation and performance analysis system powered by adaptive algorithms and Google Gemini AI.
                </p>
                <div class="badge bg-dark-subtle text-light border border-secondary">MCA Major Project Demonstration</div>
            </div>
            <div class="col-lg-3 col-md-6">
                <h6 class="text-white fw-semibold mb-3">Platform Modules</h6>
                <ul class="list-unstyled text-secondary small">
                    <li class="mb-2"><a href="<?= BASE_URL ?>/index.php#features" class="text-secondary text-decoration-none">Adaptive Mock Interviews</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL ?>/index.php#features" class="text-secondary text-decoration-none">AI Answer Evaluation</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL ?>/index.php#features" class="text-secondary text-decoration-none">Skill Weakness Detection</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL ?>/index.php#features" class="text-secondary text-decoration-none">Career Readiness Scoring</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL ?>/index.php#features" class="text-secondary text-decoration-none">AI Study Roadmaps</a></li>
                </ul>
            </div>
            <div class="col-lg-4 col-md-6">
                <h6 class="text-white fw-semibold mb-3">System Architecture</h6>
                <p class="text-secondary small mb-2">
                    Engineered using PHP 8+, MySQL 8+ (PDO), Bootstrap 5, Chart.js, and Gemini REST API with deterministic fallback evaluation.
                </p>
                <div class="text-secondary small">
                    Default Administrator: <code>admin@aiinterview.com</code>
                </div>
            </div>
        </div>
        <hr class="border-secondary my-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between text-secondary small">
            <div>&copy; <?= date('Y') ?> AI Interview Platform. Developed for MCA Major Project Viva Demonstration.</div>
            <div class="mt-2 mt-sm-0">All rights reserved. Free & Open Academic Implementation.</div>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

<!-- Custom Global App JS -->
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
