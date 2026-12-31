<?php
/**
 * Administrator Reports & Platform Analytics
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

$db = getDB();

// 1. Tech Breakdown Averages
$techStmt = $db->query("
    SELECT technology, AVG(final_score) as avg_score, COUNT(id) as total_sessions
    FROM interviews 
    WHERE status = 'completed' AND final_score IS NOT NULL
    GROUP BY technology
    ORDER BY total_sessions DESC
");
$techStats = $techStmt->fetchAll();

$techLabels = [];
$techScores = [];
foreach ($techStats as $ts) {
    $techLabels[] = $ts['technology'];
    $techScores[] = round((float)$ts['avg_score'], 1);
}

// 2. Weak Skills Frequency (Top 8 across entire platform)
$weakStmt = $db->query("
    SELECT topic, COUNT(id) as candidate_count, AVG(average_score) as avg_topic_score
    FROM user_skill_scores 
    WHERE status = 'weak' OR average_score < 60
    GROUP BY topic
    ORDER BY candidate_count DESC
    LIMIT 8
");
$weakList = $weakStmt->fetchAll();

// 3. Strong Skills Frequency (Top 8 across platform)
$strongStmt = $db->query("
    SELECT topic, COUNT(id) as candidate_count, AVG(average_score) as avg_topic_score
    FROM user_skill_scores 
    WHERE status = 'strong' OR average_score >= 80
    GROUP BY topic
    ORDER BY candidate_count DESC
    LIMIT 8
");
$strongList = $strongStmt->fetchAll();

// 4. Candidate Experience Distribution
$expStmt = $db->query("
    SELECT experience_level, COUNT(id) as count 
    FROM users 
    WHERE role_id = 2 
    GROUP BY experience_level
");
$expRows = $expStmt->fetchAll();

$pageTitle = 'Platform Analytical Reports — AI Interview Admin';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-graph-up-arrow me-2 text-primary"></i>Platform Reports & Telemetry</h3>
            <p class="text-muted small mb-0">System performance trends, skill weakness distributions, and candidate competency metrics.</p>
        </div>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-printer me-1"></i> Print Report
        </button>
    </div>

    <!-- Tech Averages Chart -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0"><i class="bi bi-bar-chart-line me-2 text-primary"></i>Average Score by Technology</h5>
        </div>
        <div class="card-body">
            <?php if (empty($techScores)): ?>
                <div class="text-center py-4 text-muted">No completed interview data recorded yet to compute stack averages.</div>
            <?php else: ?>
                <div class="chart-container" style="height: 300px;">
                    <canvas id="techScoresChart"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Weak Areas vs Strong Areas Across Platform -->
    <div class="row g-4 mb-4">
        <!-- Most Common Weak Areas -->
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-danger-subtle py-3 border-0">
                    <h5 class="fw-bold text-danger mb-0">
                        <i class="bi bi-exclamation-octagon-fill me-2"></i>Most Common Platform Weak Areas
                    </h5>
                    <small class="text-muted">Topics where candidates frequently score &lt; 60%</small>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Topic</th>
                                <th>Candidates Affected</th>
                                <th class="text-end">Average Score</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($weakList)): ?>
                                <tr><td colspan="3" class="text-center py-4 text-muted">No weak topics logged yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($weakList as $w): ?>
                                    <tr>
                                        <td class="fw-semibold text-dark"><?= e($w['topic']) ?></td>
                                        <td><span class="badge bg-danger rounded-pill"><?= (int)$w['candidate_count'] ?> Candidates</span></td>
                                        <td class="text-end font-monospace text-danger fw-bold"><?= number_format((float)$w['avg_topic_score'], 1) ?>%</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Strong Areas -->
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-success-subtle py-3 border-0">
                    <h5 class="fw-bold text-success mb-0">
                        <i class="bi bi-patch-check-fill me-2"></i>Most Common Strong Competencies
                    </h5>
                    <small class="text-muted">Topics where candidates frequently score &ge; 80%</small>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Topic</th>
                                <th>Candidates Proficient</th>
                                <th class="text-end">Average Score</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($strongList)): ?>
                                <tr><td colspan="3" class="text-center py-4 text-muted">No strong topics logged yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($strongList as $s): ?>
                                    <tr>
                                        <td class="fw-semibold text-dark"><?= e($s['topic']) ?></td>
                                        <td><span class="badge bg-success rounded-pill"><?= (int)$s['candidate_count'] ?> Candidates</span></td>
                                        <td class="text-end font-monospace text-success fw-bold"><?= number_format((float)$s['avg_topic_score'], 1) ?>%</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Experience Distribution Cards -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0"><i class="bi bi-people me-2 text-primary"></i>Candidate Experience Demographics</h5>
        </div>
        <div class="card-body">
            <div class="row g-3 text-center">
                <?php foreach ($expRows as $er): ?>
                    <div class="col-md-4">
                        <div class="p-3 bg-light rounded border">
                            <small class="text-muted fw-bold text-uppercase"><?= e($er['experience_level']) ?></small>
                            <h3 class="fw-bold my-1 text-dark"><?= (int)$er['count'] ?></h3>
                            <small class="text-secondary">Registered Candidates</small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/charts.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    <?php if (!empty($techScores)): ?>
    AIInterviewCharts.renderTypeComparison(
        'techScoresChart',
        <?= json_encode($techLabels) ?>,
        <?= json_encode($techScores) ?>
    );
    <?php endif; ?>
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
