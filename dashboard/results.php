<?php
/**
 * Interview Results & Performance Breakdown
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
$interviewId = (int)($_GET['id'] ?? 0);

if ($interviewId <= 0) {
    header('Location: ' . BASE_URL . '/dashboard/interviews.php');
    exit;
}

$db = getDB();

// 1. Fetch Interview Session (verify ownership or admin)
$stmt = $db->prepare("
    SELECT i.*, u.full_name, u.career_goal as target_career
    FROM interviews i
    JOIN users u ON i.user_id = u.id
    WHERE i.id = :id " . (is_admin() ? "" : "AND i.user_id = :uid") . "
    LIMIT 1
");
$params = [':id' => $interviewId];
if (!is_admin()) {
    $params[':uid'] = $userId;
}
$stmt->execute($params);
$interview = $stmt->fetch();

if (!$interview) {
    set_flash_message('danger', 'Interview report not found.');
    header('Location: ' . BASE_URL . '/dashboard/interviews.php');
    exit;
}

// 2. Fetch All Questions, Answers, and Evaluations for this Interview
$qStmt = $db->prepare("
    SELECT 
        iq.question_order, iq.question_text, iq.topic, iq.difficulty_level,
        a.answer_text, a.character_count, a.time_taken_seconds, a.submitted_at,
        e.overall_score, e.relevance_score, e.correctness_score, e.completeness_score,
        e.technical_score, e.clarity_score, e.confidence_score, e.communication_score,
        e.strengths_json, e.weaknesses_json, e.feedback, e.suggested_improvement,
        e.evaluation_source
    FROM interview_questions iq
    JOIN answers a ON iq.id = a.interview_question_id
    JOIN evaluations e ON a.id = e.answer_id
    WHERE iq.interview_id = :iid
    ORDER BY iq.question_order ASC
");
$qStmt->execute([':iid' => $interviewId]);
$details = $qStmt->fetchAll();

// 3. Aggregate Dimension Averages
$avgTech = 0; $avgComm = 0; $avgCorr = 0; $avgComp = 0; $avgRel = 0; $avgConf = 0;
$allStrengths = [];
$allWeaknesses = [];

$count = count($details);
if ($count > 0) {
    foreach ($details as $d) {
        $avgTech += (float)$d['technical_score'];
        $avgComm += (float)$d['communication_score'];
        $avgCorr += (float)$d['correctness_score'];
        $avgComp += (float)$d['completeness_score'];
        $avgRel  += (float)$d['relevance_score'];
        $avgConf += (float)$d['confidence_score'];

        $sList = json_decode($d['strengths_json'] ?? '[]', true);
        if (is_array($sList)) {
            $allStrengths = array_merge($allStrengths, $sList);
        }
        $wList = json_decode($d['weaknesses_json'] ?? '[]', true);
        if (is_array($wList)) {
            $allWeaknesses = array_merge($allWeaknesses, $wList);
        }
    }
    $avgTech = round($avgTech / $count, 1);
    $avgComm = round($avgComm / $count, 1);
    $avgCorr = round($avgCorr / $count, 1);
    $avgComp = round($avgComp / $count, 1);
    $avgRel  = round($avgRel  / $count, 1);
    $avgConf = round($avgConf / $count, 1);

    $allStrengths = array_unique(array_filter($allStrengths));
    $allWeaknesses = array_unique(array_filter($allWeaknesses));
}

$pageTitle = 'Performance Report #' . $interviewId . ' — AI Interview';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <!-- Breadcrumb & Top Bar -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/dashboard/index.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/dashboard/interviews.php">Interviews</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Session #<?= $interviewId ?></li>
                </ol>
            </nav>
            <h3 class="fw-bold mb-0">Interview Evaluation Report</h3>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-outline-secondary">
                <i class="bi bi-printer me-1"></i> Print / PDF
            </button>
            <a href="<?= BASE_URL ?>/dashboard/start-interview.php" class="btn btn-primary">
                <i class="bi bi-arrow-repeat me-1"></i> Practice Again
            </a>
        </div>
    </div>

    <!-- Overview Score Banner -->
    <div class="card shadow-sm border-0 mb-4 bg-white">
        <div class="card-body p-4">
            <div class="row align-items-center g-4">
                <div class="col-md-3 text-center border-end">
                    <small class="text-muted text-uppercase fw-semibold">Overall Rating</small>
                    <div class="display-3 fw-extrabold text-primary my-1">
                        <?= number_format((float)($interview['final_score'] ?? 0), 1) ?>%
                    </div>
                    <div><?= score_badge((float)($interview['final_score'] ?? 0)) ?></div>
                    <small class="text-muted d-block mt-2">
                        <?= ($interview['final_score'] >= 80) ? '🏆 Hiring Ready' : (($interview['final_score'] >= 60) ? '👍 Satisfactory Foundation' : '⚠️ Improvement Required') ?>
                    </small>
                </div>

                <div class="col-md-5 border-end">
                    <h6 class="fw-bold mb-3"><i class="bi bi-sliders me-2 text-primary"></i>Dimension Scores</h6>
                    <div class="mb-2">
                        <div class="d-flex justify-content-between small fw-semibold">
                            <span>Technical Knowledge</span>
                            <span><?= $avgTech ?>%</span>
                        </div>
                        <div class="progress"><div class="progress-bar bg-primary" style="width: <?= $avgTech ?>%;"></div></div>
                    </div>
                    <div class="mb-2">
                        <div class="d-flex justify-content-between small fw-semibold">
                            <span>Correctness</span>
                            <span><?= $avgCorr ?>%</span>
                        </div>
                        <div class="progress"><div class="progress-bar bg-success" style="width: <?= $avgCorr ?>%;"></div></div>
                    </div>
                    <div class="mb-2">
                        <div class="d-flex justify-content-between small fw-semibold">
                            <span>Completeness</span>
                            <span><?= $avgComp ?>%</span>
                        </div>
                        <div class="progress"><div class="progress-bar bg-info" style="width: <?= $avgComp ?>%;"></div></div>
                    </div>
                    <div class="mb-2">
                        <div class="d-flex justify-content-between small fw-semibold">
                            <span>Communication & Clarity</span>
                            <span><?= $avgComm ?>%</span>
                        </div>
                        <div class="progress"><div class="progress-bar bg-warning" style="width: <?= $avgComm ?>%;"></div></div>
                    </div>
                </div>

                <div class="col-md-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-info-circle me-2 text-primary"></i>Session Metadata</h6>
                    <ul class="list-unstyled small mb-0 text-muted">
                        <li class="mb-2"><strong>Target Role:</strong> <span class="text-dark float-end"><?= e($interview['career_goal']) ?></span></li>
                        <li class="mb-2"><strong>Technology:</strong> <span class="text-dark float-end"><?= e($interview['technology']) ?></span></li>
                        <li class="mb-2"><strong>Type:</strong> <span class="text-dark float-end"><?= e($interview['interview_type']) ?></span></li>
                        <li class="mb-2"><strong>Questions Attempted:</strong> <span class="text-dark float-end"><?= (int)$interview['total_questions'] ?></span></li>
                        <li class="mb-2"><strong>Completed:</strong> <span class="text-dark float-end"><?= format_date($interview['completed_at']) ?></span></li>
                        <li><strong>Career Readiness:</strong> <span class="text-success fw-bold float-end"><?= number_format((float)($interview['career_readiness_score'] ?? 0), 1) ?>%</span></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Strengths & Weaknesses Row -->
    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-success-subtle py-3 border-0">
                    <h5 class="fw-bold text-success mb-0">
                        <i class="bi bi-check-circle-fill me-2"></i>Observed Strengths
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($allStrengths)): ?>
                        <p class="text-muted small mb-0">Keep practicing to build proven technical strengths.</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush small">
                            <?php foreach (array_slice($allStrengths, 0, 5) as $s): ?>
                                <li class="list-group-item px-0 d-flex align-items-start">
                                    <i class="bi bi-check2 text-success fs-5 me-2 mt-n1"></i>
                                    <span><?= e($s) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-danger-subtle py-3 border-0">
                    <h5 class="fw-bold text-danger mb-0">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>Areas for Improvement
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($allWeaknesses)): ?>
                        <p class="text-muted small mb-0">No major critical weaknesses detected in this session!</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush small">
                            <?php foreach (array_slice($allWeaknesses, 0, 5) as $w): ?>
                                <li class="list-group-item px-0 d-flex align-items-start">
                                    <i class="bi bi-x text-danger fs-5 me-2 mt-n1"></i>
                                    <span><?= e($w) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Question by Question Evaluation Accordion -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">
                <i class="bi bi-list-check me-2 text-primary"></i>Question-by-Question Detailed Breakdown
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="accordion accordion-flush" id="questionsAccordion">
                <?php foreach ($details as $idx => $item): ?>
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="heading_<?= $idx ?>">
                            <button class="accordion-button <?= ($idx === 0) ? '' : 'collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_<?= $idx ?>" aria-expanded="<?= ($idx === 0) ? 'true' : 'false' ?>">
                                <span class="badge bg-primary me-2">Q<?= $item['question_order'] ?></span>
                                <span class="fw-semibold me-auto text-truncate" style="max-width: 70%;">
                                    <?= e(substr($item['question_text'], 0, 80)) ?>...
                                </span>
                                <span class="badge bg-light text-dark border me-2"><?= e($item['topic']) ?></span>
                                <?= score_badge((float)$item['overall_score']) ?>
                            </button>
                        </h2>
                        <div id="collapse_<?= $idx ?>" class="accordion-collapse collapse <?= ($idx === 0) ? 'show' : '' ?>" data-bs-parent="#questionsAccordion">
                            <div class="accordion-body bg-light">
                                <div class="mb-3">
                                    <h6 class="fw-bold text-dark">Question:</h6>
                                    <p class="text-secondary p-3 bg-white rounded border mb-0"><?= nl2br(e($item['question_text'])) ?></p>
                                </div>

                                <div class="mb-3">
                                    <h6 class="fw-bold text-dark">Your Answer:</h6>
                                    <p class="text-secondary p-3 bg-white rounded border mb-0 font-monospace small"><?= nl2br(e($item['answer_text'])) ?></p>
                                    <small class="text-muted d-block mt-1">
                                        Time taken: <?= (int)$item['time_taken_seconds'] ?>s &bull; Length: <?= (int)$item['character_count'] ?> characters
                                    </small>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <div class="p-3 bg-white rounded border">
                                            <h6 class="fw-bold text-primary mb-1"><i class="bi bi-chat-quote me-1"></i>AI Feedback</h6>
                                            <p class="small text-muted mb-0"><?= e($item['feedback']) ?></p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="p-3 bg-white rounded border">
                                            <h6 class="fw-bold text-warning mb-1"><i class="bi bi-lightbulb me-1"></i>Actionable Improvement</h6>
                                            <p class="small text-muted mb-0"><?= e($item['suggested_improvement']) ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Quick Navigation Actions -->
    <div class="d-flex flex-wrap justify-content-between gap-2">
        <a href="<?= BASE_URL ?>/dashboard/index.php" class="btn btn-outline-secondary">
            <i class="bi bi-speedometer2 me-1"></i> Dashboard
        </a>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/dashboard/recommendations.php" class="btn btn-info text-white">
                <i class="bi bi-calendar2-check me-1"></i> View 7-Day Improvement Plan
            </a>
            <a href="<?= BASE_URL ?>/dashboard/performance.php" class="btn btn-outline-primary">
                <i class="bi bi-graph-up me-1"></i> Analytics Overview
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
