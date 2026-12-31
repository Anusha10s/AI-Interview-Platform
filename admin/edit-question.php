<?php
/**
 * Admin: Edit Interview Question
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

$qid = (int)($_GET['id'] ?? 0);
if ($qid <= 0) {
    header('Location: ' . BASE_URL . '/admin/questions.php');
    exit;
}

$db = getDB();
$stmt = $db->prepare("SELECT * FROM questions WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $qid]);
$question = $stmt->fetch();

if (!$question) {
    set_flash_message('danger', 'Question not found.');
    header('Location: ' . BASE_URL . '/admin/questions.php');
    exit;
}

$skills = $db->query("SELECT id, skill_name, category FROM skills ORDER BY skill_name ASC")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($token)) {
        $errors[] = 'Security token invalid. Please retry.';
    }

    $skillId   = (int)($_POST['skill_id'] ?? $question['skill_id']);
    $itype     = sanitize($_POST['interview_type'] ?? $question['interview_type']);
    $domain    = sanitize($_POST['career_domain'] ?? $question['career_domain']);
    $tech      = sanitize($_POST['technology'] ?? $question['technology']);
    $topic     = sanitize($_POST['topic'] ?? $question['topic']);
    $diff      = sanitize($_POST['difficulty'] ?? $question['difficulty']);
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
            $upStmt = $db->prepare("
                UPDATE questions SET 
                    skill_id = :sid,
                    interview_type = :itype,
                    career_domain = :domain,
                    technology = :tech,
                    topic = :topic,
                    difficulty = :diff,
                    difficulty_level = :dlevel,
                    question_text = :qtext,
                    expected_answer = :exp,
                    evaluation_rubric = :rubric,
                    is_active = :active,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $upStmt->execute([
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
                ':id'     => $qid
            ]);

            log_activity((int)$_SESSION['user_id'], 'admin_edit_question', "Updated question #{$qid}: {$topic}");
            set_flash_message('success', 'Question updated successfully.');
            header('Location: ' . BASE_URL . '/admin/questions.php');
            exit;

        } catch (Exception $e) {
            error_log("Failed to update question: " . $e->getMessage());
            $errors[] = 'An error occurred while updating the question.';
        }
    }
}

$pageTitle = "Edit Question #{$qid} — AI Interview Admin";
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-pencil-square me-2 text-primary"></i>Edit Question #<?= $qid ?></h5>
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

                    <form method="POST" action="<?= BASE_URL ?>/admin/edit-question.php?id=<?= $qid ?>">
                        <?= csrf_field() ?>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="interview_type" class="form-label fw-semibold">Interview Type</label>
                                <select class="form-select" id="interview_type" name="interview_type">
                                    <option value="Technical" <?= ($question['interview_type'] === 'Technical') ? 'selected' : '' ?>>Technical</option>
                                    <option value="HR" <?= ($question['interview_type'] === 'HR') ? 'selected' : '' ?>>HR</option>
                                    <option value="Behavioral" <?= ($question['interview_type'] === 'Behavioral') ? 'selected' : '' ?>>Behavioral</option>
                                    <option value="Coding" <?= ($question['interview_type'] === 'Coding') ? 'selected' : '' ?>>Coding</option>
                                    <option value="Mixed" <?= ($question['interview_type'] === 'Mixed') ? 'selected' : '' ?>>Mixed</option>
                                    <option value="Resume-Based" <?= ($question['interview_type'] === 'Resume-Based') ? 'selected' : '' ?>>Resume-Based</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="skill_id" class="form-label fw-semibold">Master Skill Category</label>
                                <select class="form-select" id="skill_id" name="skill_id">
                                    <?php foreach ($skills as $s): ?>
                                        <option value="<?= $s['id'] ?>" <?= ($question['skill_id'] == $s['id']) ? 'selected' : '' ?>><?= e($s['skill_name']) ?> (<?= e($s['category']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label for="career_domain" class="form-label fw-semibold">Target Career Domain</label>
                                <input type="text" class="form-control" id="career_domain" name="career_domain" value="<?= e($question['career_domain']) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label for="technology" class="form-label fw-semibold">Technology / Stack</label>
                                <input type="text" class="form-control" id="technology" name="technology" value="<?= e($question['technology']) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label for="difficulty" class="form-label fw-semibold">Difficulty</label>
                                <select class="form-select" id="difficulty" name="difficulty">
                                    <option value="Beginner" <?= ($question['difficulty'] === 'Beginner') ? 'selected' : '' ?>>Beginner (Level 1)</option>
                                    <option value="Intermediate" <?= ($question['difficulty'] === 'Intermediate') ? 'selected' : '' ?>>Intermediate (Level 2)</option>
                                    <option value="Advanced" <?= ($question['difficulty'] === 'Advanced') ? 'selected' : '' ?>>Advanced (Level 3)</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="topic" class="form-label fw-semibold">Specific Topic</label>
                            <input type="text" class="form-control" id="topic" name="topic" value="<?= e($question['topic']) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="question_text" class="form-label fw-semibold">Question Prompt</label>
                            <textarea class="form-control" id="question_text" name="question_text" rows="3" required><?= e($question['question_text']) ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="expected_answer" class="form-label fw-semibold">Expected Answer / Key Concepts (Benchmark)</label>
                            <textarea class="form-control" id="expected_answer" name="expected_answer" rows="4" required><?= e($question['expected_answer']) ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="evaluation_rubric" class="form-label fw-semibold">Scoring Rubric (Optional)</label>
                            <textarea class="form-control" id="evaluation_rubric" name="evaluation_rubric" rows="2"><?= e($question['evaluation_rubric'] ?? '') ?></textarea>
                        </div>

                        <div class="mb-4 form-check">
                            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" <?= ($question['is_active'] == 1) ? 'checked' : '' ?>>
                            <label class="form-check-label fw-semibold" for="is_active">Question is active for mock interviews</label>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="<?= BASE_URL ?>/admin/questions.php" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary px-4 fw-semibold">
                                <i class="bi bi-check2 me-1"></i> Update Question
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
