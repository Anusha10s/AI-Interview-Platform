<?php
/**
 * Setup & Initialize Mock Interview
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
$db = getDB();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($token)) {
        $errors[] = 'Security token invalid. Please refresh and try again.';
    }

    $interviewType   = sanitize($_POST['interview_type'] ?? 'Technical');
    $careerGoal      = sanitize($_POST['career_goal'] ?? $user['career_goal']);
    $technology      = sanitize($_POST['technology'] ?? $user['primary_technology']);
    $experienceLevel = sanitize($_POST['experience_level'] ?? $user['experience_level']);
    $targetDiff      = sanitize($_POST['target_difficulty'] ?? 'Adaptive');
    $totalQuestions  = (int)($_POST['total_questions'] ?? 10);

    if (!in_array($totalQuestions, [5, 10, 15])) {
        $totalQuestions = 10;
    }

    $initialDiffLevel = match ($targetDiff) {
        'Advanced'     => 3,
        'Intermediate' => 2,
        default        => 1 // Beginner or Adaptive starts at 1
    };

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            // 1. Create Interview Session Record in MySQL
            $uuid = bin2hex(random_bytes(16));
            $stmt = $db->prepare("
                INSERT INTO interviews (
                    user_id, interview_uuid, interview_type, career_goal, 
                    technology, experience_level, target_difficulty, 
                    current_difficulty_level, total_questions, current_question_index, 
                    status, started_at
                ) VALUES (
                    :uid, :uuid, :itype, :cgoal, 
                    :tech, :exp, :tdiff, 
                    :difflevel, :tq, 1, 
                    'in_progress', NOW()
                )
            ");
            $stmt->execute([
                ':uid'       => $userId,
                ':uuid'      => $uuid,
                ':itype'     => $interviewType,
                ':cgoal'     => $careerGoal,
                ':tech'      => $technology,
                ':exp'       => $experienceLevel,
                ':tdiff'     => $targetDiff,
                ':difflevel' => $initialDiffLevel,
                ':tq'        => $totalQuestions
            ]);
            $interviewId = (int)$db->lastInsertId();

            // 2. Generate / Fetch Question 1 via AIService
            $firstQ = AIService::generateQuestion(
                $interviewType,
                $careerGoal,
                $technology,
                $experienceLevel,
                $initialDiffLevel,
                $technology,
                []
            );

            // 3. Save Question 1 into interview_questions
            $qStmt = $db->prepare("
                INSERT INTO interview_questions (
                    interview_id, question_id, question_order, 
                    question_text, topic, difficulty_level, 
                    is_ai_generated, created_at
                ) VALUES (
                    :iid, :qid, 1, 
                    :qtext, :topic, :diff, 
                    :ai, NOW()
                )
            ");
            $qStmt->execute([
                ':iid'   => $interviewId,
                ':qid'   => $firstQ['question_id'] ?? null,
                ':qtext' => $firstQ['question_text'],
                ':topic' => $firstQ['topic'],
                ':diff'  => $firstQ['difficulty_level'],
                ':ai'    => $firstQ['is_ai_generated']
            ]);

            // 4. Update total_interviews in user_stats
            $statUp = $db->prepare("UPDATE user_stats SET total_interviews = total_interviews + 1 WHERE user_id = :uid");
            $statUp->execute([':uid' => $userId]);

            // 5. Audit log
            log_activity($userId, 'start_interview', "Started {$interviewType} mock interview in {$technology} (ID: {$interviewId})");

            $db->commit();

            set_flash_message('success', 'Your interview session has been initialized. Good luck!');
            header('Location: ' . BASE_URL . '/dashboard/interview.php?id=' . $interviewId);
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            error_log("Failed to initialize interview: " . $e->getMessage());
            $errors[] = 'A system error occurred while generating your interview session. Please try again.';
        }
    }
}

$pageTitle = 'Setup Mock Interview — AI Interview';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 border-bottom">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon bg-primary-subtle text-primary me-3" style="width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                            <i class="bi bi-sliders2-vertical fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-0">Configure Mock Interview</h4>
                            <small class="text-muted">Customize session parameters or use adaptive AI defaults</small>
                        </div>
                    </div>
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

                    <form method="POST" action="<?= BASE_URL ?>/dashboard/start-interview.php">
                        <?= csrf_field() ?>

                        <!-- Interview Type -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">1. Select Interview Type</label>
                            <div class="row g-2">
                                <?php
                                $types = [
                                    ['Technical', 'bi-code-slash', 'In-depth domain knowledge, architecture, and syntax'],
                                    ['HR', 'bi-people', 'Cultural alignment, background, and interpersonal responses'],
                                    ['Behavioral', 'bi-chat-heart', 'STAR method situational problem solving & leadership'],
                                    ['Coding', 'bi-terminal', 'Algorithmic logic, data structures, and edge-cases'],
                                    ['Mixed', 'bi-shuffle', 'Combined balance of technical & soft-skill scenarios'],
                                    ['Resume-Based', 'bi-file-earmark-person', 'Project architecture and stack deep dive']
                                ];
                                foreach ($types as $idx => [$tName, $tIcon, $tDesc]):
                                ?>
                                    <div class="col-md-4 col-sm-6">
                                        <input type="radio" class="btn-check" name="interview_type" id="type_<?= $tName ?>" value="<?= $tName ?>" <?= ($idx === 0) ? 'checked' : '' ?>>
                                        <label class="btn btn-outline-secondary text-start w-100 p-3 h-100" for="type_<?= $tName ?>">
                                            <i class="bi <?= $tIcon ?> fs-4 d-block text-primary mb-1"></i>
                                            <strong class="d-block"><?= $tName ?></strong>
                                            <small class="text-muted font-monospace" style="font-size: 0.75rem;"><?= $tDesc ?></small>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Target Career & Technology -->
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="career_goal" class="form-label fw-bold">2. Target Career Goal</label>
                                <select class="form-select" id="career_goal" name="career_goal">
                                    <option value="Software Developer" <?= ($user['career_goal'] === 'Software Developer') ? 'selected' : '' ?>>Software Developer</option>
                                    <option value="Full Stack Developer" <?= ($user['career_goal'] === 'Full Stack Developer') ? 'selected' : '' ?>>Full Stack Developer</option>
                                    <option value="Python Developer" <?= ($user['career_goal'] === 'Python Developer') ? 'selected' : '' ?>>Python Developer</option>
                                    <option value="Java Developer" <?= ($user['career_goal'] === 'Java Developer') ? 'selected' : '' ?>>Java Developer</option>
                                    <option value="Data Analyst" <?= ($user['career_goal'] === 'Data Analyst') ? 'selected' : '' ?>>Data Analyst</option>
                                    <option value="Data Scientist" <?= ($user['career_goal'] === 'Data Scientist') ? 'selected' : '' ?>>Data Scientist</option>
                                    <option value="Machine Learning Engineer" <?= ($user['career_goal'] === 'Machine Learning Engineer') ? 'selected' : '' ?>>Machine Learning Engineer</option>
                                    <option value="AI Engineer" <?= ($user['career_goal'] === 'AI Engineer') ? 'selected' : '' ?>>AI Engineer</option>
                                    <option value="Database Developer" <?= ($user['career_goal'] === 'Database Developer') ? 'selected' : '' ?>>Database Developer</option>
                                    <option value="Cloud Engineer" <?= ($user['career_goal'] === 'Cloud Engineer') ? 'selected' : '' ?>>Cloud Engineer</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="technology" class="form-label fw-bold">3. Primary Technology / Topic</label>
                                <select class="form-select" id="technology" name="technology">
                                    <option value="Python" <?= ($user['primary_technology'] === 'Python') ? 'selected' : '' ?>>Python</option>
                                    <option value="Java" <?= ($user['primary_technology'] === 'Java') ? 'selected' : '' ?>>Java</option>
                                    <option value="SQL" <?= ($user['primary_technology'] === 'SQL') ? 'selected' : '' ?>>SQL</option>
                                    <option value="DBMS" <?= ($user['primary_technology'] === 'DBMS') ? 'selected' : '' ?>>DBMS</option>
                                    <option value="Web Development" <?= ($user['primary_technology'] === 'Web Development') ? 'selected' : '' ?>>HTML / CSS / JavaScript</option>
                                    <option value="Data Science" <?= ($user['primary_technology'] === 'Data Science') ? 'selected' : '' ?>>Data Science</option>
                                    <option value="Machine Learning" <?= ($user['primary_technology'] === 'Machine Learning') ? 'selected' : '' ?>>Machine Learning</option>
                                    <option value="Cloud Computing">Cloud Computing</option>
                                    <option value="System Design">System Design</option>
                                </select>
                            </div>
                        </div>

                        <!-- Experience Level & Questions Count -->
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="experience_level" class="form-label fw-bold">4. Experience Level</label>
                                <select class="form-select" id="experience_level" name="experience_level">
                                    <option value="Beginner" <?= ($user['experience_level'] === 'Beginner') ? 'selected' : '' ?>>Beginner (0-1 yrs)</option>
                                    <option value="Intermediate" <?= ($user['experience_level'] === 'Intermediate') ? 'selected' : '' ?>>Intermediate (2-4 yrs)</option>
                                    <option value="Advanced" <?= ($user['experience_level'] === 'Advanced') ? 'selected' : '' ?>>Advanced (5+ yrs)</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="total_questions" class="form-label fw-bold">5. Number of Questions</label>
                                <select class="form-select" id="total_questions" name="total_questions">
                                    <option value="5">5 Questions (Quick Practice ~10 mins)</option>
                                    <option value="10" selected>10 Questions (Standard Mock ~20 mins)</option>
                                    <option value="15">15 Questions (Comprehensive ~30 mins)</option>
                                </select>
                            </div>
                        </div>

                        <!-- Target Difficulty with Adaptive Callout -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">6. Difficulty Mode</label>
                            <div class="row g-2">
                                <div class="col-sm-6 col-md-3">
                                    <input type="radio" class="btn-check" name="target_difficulty" id="diff_adaptive" value="Adaptive" checked>
                                    <label class="btn btn-outline-primary text-start w-100 p-3 h-100" for="diff_adaptive">
                                        <i class="bi bi-cpu fs-4 text-primary d-block mb-1"></i>
                                        <strong>Adaptive</strong>
                                        <span class="badge bg-success ms-1">Recommended</span>
                                        <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">AI adjusts level based on each answer score</small>
                                    </label>
                                </div>
                                <div class="col-sm-6 col-md-3">
                                    <input type="radio" class="btn-check" name="target_difficulty" id="diff_beginner" value="Beginner">
                                    <label class="btn btn-outline-secondary text-start w-100 p-3 h-100" for="diff_beginner">
                                        <i class="bi bi-shield-check fs-4 text-success d-block mb-1"></i>
                                        <strong>Beginner</strong>
                                        <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">Core concepts and foundational syntax</small>
                                    </label>
                                </div>
                                <div class="col-sm-6 col-md-3">
                                    <input type="radio" class="btn-check" name="target_difficulty" id="diff_intermediate" value="Intermediate">
                                    <label class="btn btn-outline-secondary text-start w-100 p-3 h-100" for="diff_intermediate">
                                        <i class="bi bi-shield fs-4 text-warning d-block mb-1"></i>
                                        <strong>Intermediate</strong>
                                        <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">Practical scenarios and architecture</small>
                                    </label>
                                </div>
                                <div class="col-sm-6 col-md-3">
                                    <input type="radio" class="btn-check" name="target_difficulty" id="diff_advanced" value="Advanced">
                                    <label class="btn btn-outline-secondary text-start w-100 p-3 h-100" for="diff_advanced">
                                        <i class="bi bi-shield-slash fs-4 text-danger d-block mb-1"></i>
                                        <strong>Advanced</strong>
                                        <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">Optimization, internals, and edge cases</small>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-light border shadow-sm p-3 mb-4">
                            <h6 class="fw-bold text-primary mb-1"><i class="bi bi-info-circle-fill me-1"></i>How Adaptive Difficulty Works:</h6>
                            <p class="small text-muted mb-0">
                                Your initial question starts at your baseline experience level. If you score <strong>≥ 80%</strong>, the AI elevates question complexity. If you score <strong>&lt; 60%</strong>, difficulty decreases or reinforces the weak concept until mastered.
                            </p>
                        </div>

                        <div class="d-flex justify-content-between align-items-center">
                            <a href="<?= BASE_URL ?>/dashboard/index.php" class="btn btn-outline-secondary">Back to Dashboard</a>
                            <button type="submit" class="btn btn-primary btn-lg px-4 shadow">
                                <i class="bi bi-play-circle-fill me-2"></i> START INTERVIEW
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
