<?php
/**
 * Live Interactive Interview Room
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/AIService.php';

require_login();

$user = current_user();
$userId = (int)$user['id'];
$interviewId = (int)($_GET['id'] ?? 0);

if ($interviewId <= 0) {
    header('Location: ' . BASE_URL . '/dashboard/interviews.php');
    exit;
}

$db = getDB();

// 1. Verify Interview Ownership & Status
$stmt = $db->prepare("SELECT * FROM interviews WHERE id = :id AND user_id = :uid LIMIT 1");
$stmt->execute([':id' => $interviewId, ':uid' => $userId]);
$interview = $stmt->fetch();

if (!$interview) {
    set_flash_message('danger', 'Interview session not found or unauthorized.');
    header('Location: ' . BASE_URL . '/dashboard/interviews.php');
    exit;
}

if ($interview['status'] === 'completed') {
    header('Location: ' . BASE_URL . '/dashboard/results.php?id=' . $interviewId);
    exit;
}

$currentIdx = (int)$interview['current_question_index'];
$totalQuestions = (int)$interview['total_questions'];

// 2. Fetch current question instance from interview_questions
$qStmt = $db->prepare("
    SELECT * FROM interview_questions 
    WHERE interview_id = :iid AND question_order = :ord 
    LIMIT 1
");
$qStmt->execute([':iid' => $interviewId, ':ord' => $currentIdx]);
$currentQ = $qStmt->fetch();

// If current question not yet created, generate it now
if (!$currentQ) {
    // Collect previous questions to avoid duplicates
    $prevStmt = $db->prepare("SELECT question_text FROM interview_questions WHERE interview_id = :iid");
    $prevStmt->execute([':iid' => $interviewId]);
    $prevList = $prevStmt->fetchAll(PDO::FETCH_COLUMN);

    $generated = AIService::generateQuestion(
        $interview['interview_type'],
        $interview['career_goal'],
        $interview['technology'],
        $interview['experience_level'],
        (int)$interview['current_difficulty_level'],
        $interview['technology'],
        $prevList
    );

    $insQ = $db->prepare("
        INSERT INTO interview_questions (
            interview_id, question_id, question_order, 
            question_text, topic, difficulty_level, 
            is_ai_generated, created_at
        ) VALUES (
            :iid, :qid, :ord, 
            :qtext, :topic, :diff, 
            :ai, NOW()
        )
    ");
    $insQ->execute([
        ':iid'   => $interviewId,
        ':qid'   => $generated['question_id'] ?? null,
        ':ord'   => $currentIdx,
        ':qtext' => $generated['question_text'],
        ':topic' => $generated['topic'],
        ':diff'  => $generated['difficulty_level'],
        ':ai'    => $generated['is_ai_generated']
    ]);

    $currentQ = [
        'id'               => $db->lastInsertId(),
        'question_text'    => $generated['question_text'],
        'topic'            => $generated['topic'],
        'difficulty_level' => $generated['difficulty_level']
    ];
}

$progressPercent = round(($currentIdx / $totalQuestions) * 100);

$pageTitle = "Question {$currentIdx} of {$totalQuestions} — AI Interview";
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <!-- Top Progress Bar & Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle me-2">
                <?= e($interview['interview_type']) ?> Interview
            </span>
            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle font-monospace">
                Session #<?= $interviewId ?>
            </span>
        </div>
        <div class="d-flex align-items-center gap-3 mt-2 mt-sm-0">
            <div class="interview-timer" id="interview-timer-container">
                <i class="bi bi-stopwatch text-primary me-2"></i>
                <span id="interview-timer-display">00:00</span>
            </div>
        </div>
    </div>

    <!-- Progress Indicator -->
    <div class="progress mb-4" role="progressbar" aria-valuenow="<?= $progressPercent ?>" aria-valuemin="0" aria-valuemax="100">
        <div class="progress-bar bg-primary" style="width: <?= $progressPercent ?>%;"></div>
    </div>

    <!-- Main Question Box -->
    <div class="interview-box shadow-sm mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <div>
                <h5 class="fw-bold mb-0 text-primary">
                    Question <?= $currentIdx ?> of <?= $totalQuestions ?>
                </h5>
            </div>
            <div class="d-flex gap-2">
                <span class="badge bg-info-subtle text-info border border-info-subtle">
                    <i class="bi bi-tag-fill me-1"></i><?= e($currentQ['topic']) ?>
                </span>
                <?= difficulty_badge($currentQ['difficulty_level']) ?>
            </div>
        </div>

        <!-- Question Prompt Card -->
        <div class="p-4 bg-light rounded-3 border mb-4">
            <h4 class="fw-bold text-dark lh-base mb-0">
                <?= nl2br(e($currentQ['question_text'])) ?>
            </h4>
        </div>

        <!-- Answer Submission Form -->
        <form id="interview-form" method="POST" action="<?= BASE_URL ?>/dashboard/submit-answer.php">
            <?= csrf_field() ?>
            <input type="hidden" name="interview_id" value="<?= $interviewId ?>">
            <input type="hidden" name="interview_question_id" value="<?= (int)$currentQ['id'] ?>">
            <input type="hidden" id="time_taken_seconds" name="time_taken_seconds" value="0">

            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label for="answer_text" class="form-label fw-bold mb-0">Your Answer</label>
                    <div class="small text-muted font-monospace">
                        Words: <span id="word-count" class="fw-bold text-dark">0</span> &bull; 
                        Characters: <span id="char-count" class="fw-bold text-dark">0</span>
                    </div>
                </div>
                <textarea 
                    class="form-control answer-textarea" 
                    id="answer_text" 
                    name="answer_text" 
                    rows="8" 
                    placeholder="Type your technical or behavioral answer here. Be thorough, use clear terminology, and explain edge cases or trade-offs if applicable. (Shortcut: Ctrl + Enter to submit)" 
                    required 
                    autofocus></textarea>
            </div>

            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mt-4">
                <div class="small text-muted">
                    <i class="bi bi-shield-lock me-1"></i>Correct benchmark answers are never revealed before submission.
                </div>
                <button type="submit" id="submit-answer-btn" class="btn btn-primary btn-lg px-4 fw-semibold shadow">
                    <i class="bi bi-send-fill me-2"></i>Submit Answer
                </button>
            </div>
        </form>
    </div>

    <!-- Candidate Helpful Tips Accordion -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-3">
            <h6 class="fw-bold text-secondary mb-2"><i class="bi bi-lightbulb-fill text-warning me-2"></i>Answer Tips for High Evaluation:</h6>
            <ul class="small text-muted mb-0 ps-3">
                <li><strong>Structure:</strong> Begin with a direct definition, follow with the underlying mechanism, and conclude with practical trade-offs.</li>
                <li><strong>STAR Framework:</strong> For behavioral questions, clearly outline the <em>Situation</em>, <em>Task</em>, <em>Action</em>, and <em>Result</em>.</li>
                <li><strong>Technical Terminology:</strong> Mention specific keywords, data structures, and algorithmic complexities where appropriate.</li>
            </ul>
        </div>
    </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/interview.js"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
