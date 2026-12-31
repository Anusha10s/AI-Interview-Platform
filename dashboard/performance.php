<?php
/**
 * Performance Analytics & Chart Visualizations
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

// 1. Overall Candidate Statistics
$statStmt = $db->prepare("SELECT * FROM user_stats WHERE user_id = :uid LIMIT 1");
$statStmt->execute([':uid' => $userId]);
$stats = $statStmt->fetch() ?: [
    'total_interviews' => 0,
    'completed_interviews' => 0,
    'average_score' => 0.00,
    'best_score' => 0.00,
    'lowest_score' => 0.00,
    'career_readiness_score' => 0.00
];

// Lowest score fallback calculation if 0
if ((float)$stats['lowest_score'] == 0 && (int)$stats['completed_interviews'] > 0) {
    $lowStmt = $db->prepare("SELECT MIN(final_score) FROM interviews WHERE user_id = :uid AND status = 'completed'");
    $lowStmt->execute([':uid' => $userId]);
    $stats['lowest_score'] = (float)($lowStmt->fetchColumn() ?: 0.00);
}

$completionRate = (int)$stats['total_interviews'] > 0 
    ? round(((int)$stats['completed_interviews'] / (int)$stats['total_interviews']) * 100, 1) 
    : 0;

// 2. Score History Over Time (Line Chart data)
$histStmt = $db->prepare("
    SELECT final_score, DATE_FORMAT(completed_at, '%b %d') as cdate
    FROM interviews 
    WHERE user_id = :uid AND status = 'completed' AND final_score IS NOT NULL
    ORDER BY completed_at ASC 
    LIMIT 15
");
$histStmt->execute([':uid' => $userId]);
$historyRows = $histStmt->fetchAll();

$scoreLabels = [];
$scoreValues = [];
foreach ($historyRows as $r) {
    $scoreLabels[] = $r['cdate'];
    $scoreValues[] = (float)$r['final_score'];
}

// 3. 6-Dimension Radar Evaluation Averages
$radStmt = $db->prepare("
    SELECT 
        AVG(e.technical_score) as tech,
        AVG(e.communication_score) as comm,
        AVG(e.confidence_score) as conf,
        AVG(e.correctness_score) as corr,
        AVG(e.completeness_score) as comp,
        AVG(e.relevance_score) as rel
    FROM evaluations e
    JOIN answers a ON e.answer_id = a.id
    WHERE a.user_id = :uid
");
$radStmt->execute([':uid' => $userId]);
$radRow = $radStmt->fetch() ?: [];

$radarCategories = ['Technical', 'Communication', 'Confidence', 'Correctness', 'Completeness', 'Relevance'];
$radarScores = [
    round((float)($radRow['tech'] ?? 65), 1),
    round((float)($radRow['comm'] ?? 70), 1),
    round((float)($radRow['conf'] ?? 60), 1),
    round((float)($radRow['corr'] ?? 65), 1),
    round((float)($radRow['comp'] ?? 60), 1),
    round((float)($radRow['rel'] ?? 75), 1)
];

// 4. Interview Type Performance (Bar Chart data)
$typeStmt = $db->prepare("
    SELECT interview_type, AVG(final_score) as avg_score, COUNT(id) as count
    FROM interviews 
    WHERE user_id = :uid AND status = 'completed' AND final_score IS NOT NULL
    GROUP BY interview_type
");
$typeStmt->execute([':uid' => $userId]);
$typeRows = $typeStmt->fetchAll();

$typeLabels = [];
$typeScores = [];
foreach ($typeRows as $tr) {
    $typeLabels[] = $tr['interview_type'];
    $typeScores[] = round((float)$tr['avg_score'], 1);
}

// 5. Difficulty Counts (Doughnut Chart data) - Using iq.difficulty_level
$diffStmt = $db->prepare("
    SELECT 
        COALESCE(SUM(CASE WHEN iq.difficulty_level = 1 THEN 1 ELSE 0 END), 0) as beginner_count,
        COALESCE(SUM(CASE WHEN iq.difficulty_level = 2 THEN 1 ELSE 0 END), 0) as intermediate_count,
        COALESCE(SUM(CASE WHEN iq.difficulty_level = 3 THEN 1 ELSE 0 END), 0) as advanced_count
    FROM interview_questions iq
    JOIN answers a ON iq.id = a.interview_question_id
    WHERE a.user_id = :uid
");
$diffStmt->execute([':uid' => $userId]);
$diffCounts = $diffStmt->fetch() ?: [];

$bCount = (int)($diffCounts['beginner_count'] ?? 0);
$iCount = (int)($diffCounts['intermediate_count'] ?? 0);
$aCount = (int)($diffCounts['advanced_count'] ?? 0);

if ($bCount === 0 && $iCount === 0 && $aCount === 0) {
    // Default placeholder distribution if no questions submitted yet
    $diffDistribution = [1, 1, 1];
} else {
    $diffDistribution = [$bCount, $iCount, $aCount];
}

// 6. Topic-level Competency Table
$topicsStmt = $db->prepare("
    SELECT uss.*, s.skill_name, s.category
    FROM user_skill_scores uss
    JOIN skills s ON uss.skill_id = s.id
    WHERE uss.user_id = :uid
    ORDER BY uss.average_score ASC
");
$topicsStmt->execute([':uid' => $userId]);
$topicCompetencies = $topicsStmt->fetchAll();

$pageTitle = 'Performance Analytics — AI Interview';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-bar-chart-line-fill me-2 text-primary"></i>Performance Analytics</h3>
            <p class="text-muted small mb-0">In-depth statistical breakdown of your technical proficiency and growth trajectory.</p>
        </div>
        <a href="<?= BASE_URL ?>/dashboard/start-interview.php" class="btn btn-primary shadow-sm">
            <i class="bi bi-play-circle-fill me-1"></i> Start New Interview
        </a>
    </div>

    <!-- Top Statistical Badges -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="card p-3 border-0 shadow-sm h-100">
                <small class="text-muted text-uppercase fw-semibold">Career Readiness</small>
                <h3 class="fw-bold my-1 text-info"><?= number_format((float)($stats['career_readiness_score'] ?? 0), 1) ?>%</h3>
                <small class="text-secondary">Comprehensive readiness index</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card p-3 border-0 shadow-sm h-100">
                <small class="text-muted text-uppercase fw-semibold">Average Score</small>
                <h3 class="fw-bold my-1 text-primary"><?= number_format((float)($stats['average_score'] ?? 0), 1) ?>%</h3>
                <small class="text-secondary">Across completed sessions</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card p-3 border-0 shadow-sm h-100">
                <small class="text-muted text-uppercase fw-semibold">Score Range</small>
                <h3 class="fw-bold my-1 text-success">
                    <?= number_format((float)($stats['lowest_score'] ?? 0), 0) ?>% - <?= number_format((float)($stats['best_score'] ?? 0), 0) ?>%
                </h3>
                <small class="text-secondary">Lowest to Best score</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card p-3 border-0 shadow-sm h-100">
                <small class="text-muted text-uppercase fw-semibold">Completion Rate</small>
                <h3 class="fw-bold my-1 text-warning"><?= $completionRate ?>%</h3>
                <small class="text-secondary"><?= (int)($stats['completed_interviews'] ?? 0) ?> of <?= (int)($stats['total_interviews'] ?? 0) ?> finished</small>
            </div>
        </div>
    </div>

    <!-- Charts Grid Row 1 -->
    <div class="row g-4 mb-4">
        <!-- Line Chart: Score Over Time -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-graph-up me-2 text-primary"></i>Score Progress Over Time</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($scoreValues)): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-graph-up fs-1 d-block mb-2 text-secondary"></i>
                            Complete at least one interview to visualize your score progression.
                        </div>
                    <?php else: ?>
                        <div class="chart-container">
                            <canvas id="scoreHistoryChart"></canvas>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Radar Chart: Multi-dimension Competency -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-radar me-2 text-info"></i>Competency Radar</h5>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="skillRadarChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Grid Row 2 -->
    <div class="row g-4 mb-4">
        <!-- Bar Chart: Interview Types -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-bar-chart me-2 text-success"></i>Performance by Interview Type</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($typeScores)): ?>
                        <div class="text-center py-5 text-muted">
                            <p class="mb-0">Complete interviews across different types to see comparative performance.</p>
                        </div>
                    <?php else: ?>
                        <div class="chart-container">
                            <canvas id="typeComparisonChart"></canvas>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Doughnut Chart: Difficulty Distribution -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-pie-chart me-2 text-warning"></i>Questions Attempted by Difficulty</h5>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="difficultyChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Topic Breakdown Ledger -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0"><i class="bi bi-tags me-2 text-primary"></i>Topic Proficiency Ledger</h5>
            <span class="badge bg-light text-dark border">Auto-Updated from Answers</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>Topic</th>
                        <th>Domain / Skill</th>
                        <th>Questions Answered</th>
                        <th>Average Score</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($topicCompetencies)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                No topics evaluated yet. Complete mock interviews to build your profile ledger.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($topicCompetencies as $tc): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($tc['topic']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= e($tc['skill_name']) ?></span></td>
                                <td class="font-monospace"><?= (int)$tc['total_questions_attempted'] ?></td>
                                <td><?= score_badge((float)$tc['average_score']) ?></td>
                                <td>
                                    <?php if ($tc['status'] === 'weak'): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="bi bi-exclamation-circle me-1"></i>Weak Area</span>
                                    <?php elseif ($tc['status'] === 'strong'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle me-1"></i>Strong Area</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Moderate</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="<?= BASE_URL ?>/dashboard/start-interview.php" class="btn btn-sm btn-outline-primary">Practice</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/charts.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Line Chart: Score Over Time
    <?php if (!empty($scoreValues)): ?>
    AIInterviewCharts.renderScoreHistory(
        'scoreHistoryChart', 
        <?= json_encode($scoreLabels) ?>, 
        <?= json_encode($scoreValues) ?>
    );
    <?php endif; ?>

    // 2. Radar Chart: 6 Dimensions
    AIInterviewCharts.renderSkillRadar(
        'skillRadarChart', 
        <?= json_encode($radarCategories) ?>, 
        <?= json_encode($radarScores) ?>
    );

    // 3. Bar Chart: Interview Types
    <?php if (!empty($typeScores)): ?>
    AIInterviewCharts.renderTypeComparison(
        'typeComparisonChart', 
        <?= json_encode($typeLabels) ?>, 
        <?= json_encode($typeScores) ?>
    );
    <?php endif; ?>

    // 4. Doughnut Chart: Difficulty Distribution
    AIInterviewCharts.renderDifficultyDistribution(
        'difficultyChart', 
        <?= json_encode($diffDistribution) ?>
    );
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>