<?php
/**
 * Admin: Add New Interview Question
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

$db = getDB();
$skills = $db->query("SELECT id, skill_name, category FROM skills ORDER BY skill_name ASC")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($token)) {
        $errors[] = 'Security token invalid. Please retry.';
    }

    $skillId   = (int)($_POST['skill_id'] ?? 1);
    $itype     = sanitize($_POST['interview_type'] ?? 'Technical');
    $domain    = sanitize($_POST['career_domain'] ?? 'Software Developer');
    $tech      = sanitize($_POST['technology'] ?? 'Python');
    $topic     = sanitize($_POST['topic'] ?? '');
    $diff      = sanitize($_POST['difficulty'] ?? 'Beginner');
    $qtext     = trim($_POST['question_text'] ?? '');
    $expAnswer = trim($_POST['expected_answer'] ?? '');
    $rubric    = trim($_POST['evaluation_rubric'] ?? '');
    $isActive  = isset($_POST['is_active']) ? 1 : 0;

    if (empty($topic)) $errors[] = 'Topic field is required.';
    if (empty($qtext) || strlen($qtext) < 10) $errors[] = 'Question text must be at least 10 characters.';
    if (empty($expAnswer) || strlen($expAnswer) < 10) $errors[] = 'Expected benchmark answer must be provided.';

    $diffLevel = match ($diff) {
        'Advanced'     => 3,
        'Intermediate' => 2,
        default        => 1
    };

    if (empty($errors)) {
        try {
            $stmt = $db->prepare("
                INSERT INTO questions (
                    skill_id, interview_type, career_domain, technology, 
                    topic, difficulty, difficulty_level, question_text, 
                    expected_answer, evaluation_rubric, is_active, created_by, created_at
                ) VALUES (
                    :sid, :itype, :domain, :tech, 
                    :topic, :diff, :dlevel, :qtext, 
                    :exp, :rubric, :active, :cby, NOW()
                )
            ");
            $stmt->execute([
                ':sid'    => $skillId,
                ':itype'  => $itype,
                ':domain' => $domain,
                ':tech'   => $tech,
                ':topic'  => $topic,
                ':diff'   => $diff,
                ':dlevel' => $diffLevel,
                ':qtext'  => $qtext,
                ':exp'    => $expAnswer,
                ':rubric' => $rubric,
                ':active' => $isActive,
                ':cby'    => (int)$_SESSION['user_id']
            ]);

            log_activity((int)$_SESSION['user_id'], 'admin_add_question', "Added new {$itype} question for {$tech}: {$topic}");
            set_flash_message('success', 'New interview question successfully added to the bank.');
            header('Location: ' . BASE_URL . '/admin/questions.php');
            exit;

        } catch (Exception $e) {
            error_log("Failed to insert question: " . $e->getMessage());
            $errors[] = 'A database error occurred while saving the question.';
        }
    }
}

$pageTitle = 'Add Interview Question — AI Interview Admin';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-plus-circle me-2 text-primary"></i>Add Question to Repository</h5>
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

                    <form method="POST" action="<?= BASE_URL ?>/admin/add-question.php">
                        <?= csrf_field() ?>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="interview_type" class="form-label fw-semibold">Interview Type</label>
                                <select class="form-select" id="interview_type" name="interview_type">
                                    <option value="Technical">Technical</option>
                                    <option value="HR">HR</option>
                                    <option value="Behavioral">Behavioral</option>
                                    <option value="Coding">Coding</option>
                                    <option value="Mixed">Mixed</option>
                                    <option value="Resume-Based">Resume-Based</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="skill_id" class="form-label fw-semibold">Master Skill Category</label>
                                <select class="form-select" id="skill_id" name="skill_id">
                                    <?php foreach ($skills as $s): ?>
                                        <option value="<?= $s['id'] ?>"><?= e($s['skill_name']) ?> (<?= e($s['category']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label for="career_domain" class="form-label fw-semibold">Target Career Domain</label>
                                <input type="text" class="form-control" id="career_domain" name="career_domain" value="Software Developer" required>
                            </div>
                            <div class="col-md-4">
                                <label for="technology" class="form-label fw-semibold">Technology / Stack</label>
                                <input type="text" class="form-control" id="technology" name="technology" placeholder="e.g. Python, SQL, Java" required>
                            </div>
                            <div class="col-md-4">
                                <label for="difficulty" class="form-label fw-semibold">Difficulty</label>
                                <select class="form-select" id="difficulty" name="difficulty">
                                    <option value="Beginner">Beginner (Level 1)</option>
                                    <option value="Intermediate">Intermediate (Level 2)</option>
                                    <option value="Advanced">Advanced (Level 3)</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="topic" class="form-label fw-semibold">Specific Topic</label>
                            <input type="text" class="form-control" id="topic" name="topic" placeholder="e.g. Memory Management, SQL JOINs, Deadlocks" required>
                        </div>

                        <div class="mb-3">
                            <label for="question_text" class="form-label fw-semibold">Question Prompt</label>
                            <textarea class="form-control" id="question_text" name="question_text" rows="3" placeholder="Enter clear, challenging question text..." required></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="expected_answer" class="form-label fw-semibold">Expected Answer / Key Concepts (Benchmark)</label>
                            <textarea class="form-control" id="expected_answer" name="expected_answer" rows="4" placeholder="List core keywords, theoretical definitions, and optimal implementation points..." required></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="evaluation_rubric" class="form-label fw-semibold">Scoring Rubric (Optional Guidelines)</label>
                            <textarea class="form-control" id="evaluation_rubric" name="evaluation_rubric" rows="2" placeholder="Guidelines for rating completeness and edge-case coverage..."></textarea>
                        </div>

                        <div class="mb-4 form-check">
                            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" checked>
                            <label class="form-check-label fw-semibold" for="is_active">Make question active immediately</label>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="<?= BASE_URL ?>/admin/questions.php" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary px-4 fw-semibold">
                                <i class="bi bi-check2-circle me-1"></i> Save Question
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
