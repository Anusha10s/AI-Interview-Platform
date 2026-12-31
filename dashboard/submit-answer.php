<?php
/**
 * Answer Submission & Adaptive Evaluation Engine
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/AIService.php';
require_once __DIR__ . '/../includes/notification.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/dashboard/interviews.php');
    exit;
}

$user = current_user();
$userId = (int)$user['id'];
$token = $_POST['csrf_token'] ?? '';

if (!validate_csrf_token($token)) {
    set_flash_message('danger', 'Security token invalid. Please retry.');
    header('Location: ' . BASE_URL . '/dashboard/interviews.php');
    exit;
}

$interviewId = (int)($_POST['interview_id'] ?? 0);
$questionInstanceId = (int)($_POST['interview_question_id'] ?? 0);
$answerText = trim($_POST['answer_text'] ?? '');
$timeTaken = max(1, (int)($_POST['time_taken_seconds'] ?? 0));

if ($interviewId <= 0 || $questionInstanceId <= 0 || empty($answerText)) {
    set_flash_message('warning', 'Please provide a valid answer before submitting.');
    header('Location: ' . BASE_URL . '/dashboard/interview.php?id=' . $interviewId);
    exit;
}

$db = getDB();

try {
    $db->beginTransaction();

    // 1. Verify Interview Ownership & State
    $iStmt = $db->prepare("SELECT * FROM interviews WHERE id = :id AND user_id = :uid AND status = 'in_progress' FOR UPDATE");
    $iStmt->execute([':id' => $interviewId, ':uid' => $userId]);
    $interview = $iStmt->fetch();

    if (!$interview) {
        throw new Exception("Active interview session not found.");
    }

    // 2. Verify Question Instance
    $qStmt = $db->prepare("
        SELECT iq.*, q.expected_answer as bank_expected_answer, q.skill_id as bank_skill_id
        FROM interview_questions iq
        LEFT JOIN questions q ON iq.question_id = q.id
        WHERE iq.id = :qid AND iq.interview_id = :iid
        LIMIT 1
    ");
    $qStmt->execute([':qid' => $questionInstanceId, ':iid' => $interviewId]);
    $questionInstance = $qStmt->fetch();

    if (!$questionInstance) {
        throw new Exception("Question instance not found.");
    }

    // 3. Save Answer in MySQL
    $charCount = strlen($answerText);
    $ansStmt = $db->prepare("
        INSERT INTO answers (
            interview_question_id, user_id, answer_text, 
            character_count, time_taken_seconds, submitted_at
        ) VALUES (
            :iqid, :uid, :ans, 
            :chars, :time, NOW()
        )
    ");
    $ansStmt->execute([
        ':iqid'  => $questionInstanceId,
        ':uid'   => $userId,
        ':ans'   => $answerText,
        ':chars' => $charCount,
        ':time'  => $timeTaken
    ]);
    $answerId = (int)$db->lastInsertId();

    // 4. Perform AI or Fallback Evaluation
    $expectedBenchmark = !empty($questionInstance['bank_expected_answer']) 
        ? $questionInstance['bank_expected_answer'] 
        : "Clear explanation with proper terminology, concepts, and practical examples.";

    $eval = AIService::evaluateAnswer(
        $questionInstance['question_text'],
        $expectedBenchmark,
        $answerText,
        $questionInstance['topic'],
        (int)$questionInstance['difficulty_level']
    );

    // 5. Store Detailed Evaluation
    $evalStmt = $db->prepare("
        INSERT INTO evaluations (
            answer_id, overall_score, relevance_score, correctness_score, 
            completeness_score, technical_score, clarity_score, 
            confidence_score, communication_score, strengths_json, 
            weaknesses_json, feedback, suggested_improvement, 
            evaluation_source, raw_response, evaluated_at
        ) VALUES (
            :aid, :overall, :rel, :corr, 
            :comp, :tech, :clar, 
            :conf, :comm, :str, 
            :weak, :fb, :sugg, 
            :src, :raw, NOW()
        )
    ");
    $evalStmt->execute([
        ':aid'     => $answerId,
        ':overall' => $eval['overall_score'],
        ':rel'     => $eval['relevance_score'],
        ':corr'    => $eval['correctness_score'],
        ':comp'    => $eval['completeness_score'],
        ':tech'    => $eval['technical_score'],
        ':clar'    => $eval['clarity_score'],
        ':conf'    => $eval['confidence_score'],
        ':comm'    => $eval['communication_score'],
        ':str'     => json_encode($eval['strengths']),
        ':weak'    => json_encode($eval['weaknesses']),
        ':fb'      => $eval['feedback'],
        ':sugg'    => $eval['suggested_improvement'],
        ':src'     => $eval['source'],
        ':raw'     => $eval['raw']
    ]);

    // 6. Update Running Skill & Topic Proficiency Ledger (Weakness Detection)
    $skillId = (int)($questionInstance['bank_skill_id'] ?? 1);
    $topicName = $questionInstance['topic'];

    // Fetch existing topic stats
    $topicStmt = $db->prepare("SELECT * FROM user_skill_scores WHERE user_id = :uid AND topic = :top LIMIT 1");
    $topicStmt->execute([':uid' => $userId, ':top' => $topicName]);
    $existingTopic = $topicStmt->fetch();

    if ($existingTopic) {
        $newCount = (int)$existingTopic['total_questions_attempted'] + 1;
        $newAvg = round((((float)$existingTopic['average_score'] * $existingTopic['total_questions_attempted']) + $eval['overall_score']) / $newCount, 2);
    } else {
        $newCount = 1;
        $newAvg = round($eval['overall_score'], 2);
    }

    $topicStatus = ($newAvg < WEAK_SKILL_THRESHOLD) ? 'weak' : (($newAvg >= STRONG_SKILL_THRESHOLD) ? 'strong' : 'moderate');

    $upsertTopic = $db->prepare("
        INSERT INTO user_skill_scores (user_id, skill_id, topic, total_questions_attempted, average_score, status, last_evaluated_at)
        VALUES (:uid, :sid, :top, :cnt, :avg, :stat, NOW())
        ON DUPLICATE KEY UPDATE
            total_questions_attempted = VALUES(total_questions_attempted),
            average_score = VALUES(average_score),
            status = VALUES(status),
            last_evaluated_at = NOW()
    ");
    $upsertTopic->execute([
        ':uid'  => $userId,
        ':sid'  => $skillId,
        ':top'  => $topicName,
        ':cnt'  => $newCount,
        ':avg'  => $newAvg,
        ':stat' => $topicStatus
    ]);

    // 7. Deterministic Adaptive Difficulty Adjustment
    $currentDiffLevel = (int)$interview['current_difficulty_level'];
    if ($interview['target_difficulty'] === 'Adaptive') {
        if ($eval['overall_score'] >= ADAPTIVE_SCORE_INCREASE) {
            $nextDiffLevel = min(3, $currentDiffLevel + 1); // Increase difficulty
        } elseif ($eval['overall_score'] < ADAPTIVE_SCORE_MAINTAIN) {
            $nextDiffLevel = max(1, $currentDiffLevel - 1); // Reduce difficulty / reinforce
        } else {
            $nextDiffLevel = $currentDiffLevel; // Maintain
        }
    } else {
        $nextDiffLevel = $currentDiffLevel;
    }

    $currentQIndex = (int)$interview['current_question_index'];
    $totalQCount   = (int)$interview['total_questions'];

    // 8. Check if Interview is Complete
    if ($currentQIndex >= $totalQCount) {
        // --- INTERVIEW COMPLETION SEQUENCE ---
        
        // Calculate average score across all questions in this interview
        $avgScoreStmt = $db->prepare("
            SELECT AVG(e.overall_score) as final_avg
            FROM evaluations e
            JOIN answers a ON e.answer_id = a.id
            JOIN interview_questions iq ON a.interview_question_id = iq.id
            WHERE iq.interview_id = :iid
        ");
        $avgScoreStmt->execute([':iid' => $interviewId]);
        $finalScore = round((float)$avgScoreStmt->fetchColumn(), 2);

        // Calculate career readiness score
        $careerReadiness = calculate_career_readiness_score($userId);

        // Mark interview completed
        $finStmt = $db->prepare("
            UPDATE interviews SET 
                status = 'completed',
                final_score = :fscore,
                career_readiness_score = :creadiness,
                current_difficulty_level = :diff,
                completed_at = NOW()
            WHERE id = :iid
        ");
        $finStmt->execute([
            ':fscore'      => $finalScore,
            ':creadiness'  => $careerReadiness,
            ':diff'        => $nextDiffLevel,
            ':iid'         => $interviewId
        ]);

        // Update user stats (completed count, streak, career readiness)
        $streak = calculate_user_streak($userId);
        $userStatStmt = $db->prepare("
            UPDATE user_stats SET 
                completed_interviews = completed_interviews + 1,
                average_score = (SELECT AVG(final_score) FROM interviews WHERE user_id = :uid1 AND status = 'completed'),
                best_score = GREATEST(best_score, :score1),
                current_streak = :streak,
                longest_streak = GREATEST(longest_streak, :streak),
                last_interview_date = CURDATE(),
                career_readiness_score = :cr
            WHERE user_id = :uid2
        ");
        $userStatStmt->execute([
            ':uid1'   => $userId,
            ':score1' => $finalScore,
            ':streak' => $streak,
            ':cr'     => $careerReadiness,
            ':uid2'   => $userId
        ]);

        // Award badges
        check_and_award_achievements($userId);

        // Detect weak skills for study roadmap
        $weakSkillsStmt = $db->prepare("
            SELECT DISTINCT topic FROM user_skill_scores 
            WHERE user_id = :uid AND (status = 'weak' OR average_score < 60)
            LIMIT 3
        ");
        $weakSkillsStmt->execute([':uid' => $userId]);
        $weakSkills = $weakSkillsStmt->fetchAll(PDO::FETCH_COLUMN);

        // Generate 7-day personalized study roadmap
        $planData = AIService::generateImprovementPlan($weakSkills, $interview['career_goal']);
        $insPlan = $db->prepare("
            INSERT INTO improvement_plans (user_id, interview_id, plan_title, plan_duration_days, plan_data_json, status, created_at)
            VALUES (:uid, :iid, :title, 7, :pdata, 'active', NOW())
        ");
        $insPlan->execute([
            ':uid'   => $userId,
            ':iid'   => $interviewId,
            ':title' => "7-Day {$interview['career_goal']} Mastery Roadmap",
            ':pdata' => json_encode($planData)
        ]);

        // Generate targeted recommendations
        $recs = AIService::generateRecommendations($weakSkills, $interview['career_goal']);
        foreach ($recs as $r) {
            $insRec = $db->prepare("
                INSERT INTO recommendations (user_id, interview_id, topic, recommendation_type, title, recommendation_text, priority, created_at)
                VALUES (:uid, :iid, :topic, :rtype, :title, :rtext, :prio, NOW())
            ");
            $insRec->execute([
                ':uid'   => $userId,
                ':iid'   => $interviewId,
                ':topic' => $r['topic'] ?? $interview['technology'],
                ':rtype' => $r['recommendation_type'] ?? 'practice_topic',
                ':title' => $r['title'] ?? 'Skill Enhancement',
                ':rtext' => $r['recommendation_text'] ?? 'Targeted exercise recommended.',
                ':prio'  => $r['priority'] ?? 'medium'
            ]);
        }

        // Completion notifications
        create_notification(
            $userId, 
            'interview_completed', 
            'Interview Completed', 
            "Your {$interview['interview_type']} interview has been completed with an overall score of {$finalScore}%.", 
            BASE_URL . "/dashboard/results.php?id={$interviewId}"
        );

        if (!empty($weakSkills)) {
            $weakListStr = implode(', ', $weakSkills);
            create_notification(
                $userId, 
                'weakness_detected', 
                'Weak Area Detected', 
                "We identified {$weakListStr} as an area for improvement. Check your new 7-Day Plan!", 
                BASE_URL . "/dashboard/recommendations.php"
            );
        }

        log_activity($userId, 'finish_interview', "Completed interview #{$interviewId} with score {$finalScore}%");

        $db->commit();
        header('Location: ' . BASE_URL . '/dashboard/results.php?id=' . $interviewId);
        exit;

    } else {
        // --- NEXT QUESTION GENERATION SEQUENCE ---
        $nextQOrder = $currentQIndex + 1;

        // Fetch already asked questions in this interview
        $prevStmt = $db->prepare("SELECT question_text FROM interview_questions WHERE interview_id = :iid");
        $prevStmt->execute([':iid' => $interviewId]);
        $prevList = $prevStmt->fetchAll(PDO::FETCH_COLUMN);

        // Generate or fetch next question based on updated difficulty
        $nextQuestion = AIService::generateQuestion(
            $interview['interview_type'],
            $interview['career_goal'],
            $interview['technology'],
            $interview['experience_level'],
            $nextDiffLevel,
            $questionInstance['topic'], // Can maintain or pivot topic
            $prevList
        );

        // Insert next question instance
        $insNext = $db->prepare("
            INSERT INTO interview_questions (
                interview_id, question_id, question_order, 
                question_text, topic, difficulty_level, 
                is_ai_generated, created_at
            ) VALUES (
                :iid, :qid, :ord, 
                :qtext, :top, :diff, 
                :ai, NOW()
            )
        ");
        $insNext->execute([
            ':iid'   => $interviewId,
            ':qid'   => $nextQuestion['question_id'] ?? null,
            ':ord'   => $nextQOrder,
            ':qtext' => $nextQuestion['question_text'],
            ':top'   => $nextQuestion['topic'],
            ':diff'  => $nextQuestion['difficulty_level'],
            ':ai'    => $nextQuestion['is_ai_generated']
        ]);

        // Increment current question index & update difficulty in interviews table
        $upInt = $db->prepare("
            UPDATE interviews SET 
                current_question_index = :nextord,
                current_difficulty_level = :nextdiff
            WHERE id = :iid
        ");
        $upInt->execute([
            ':nextord'  => $nextQOrder,
            ':nextdiff' => $nextDiffLevel,
            ':iid'      => $interviewId
        ]);

        $db->commit();
        header('Location: ' . BASE_URL . '/dashboard/interview.php?id=' . $interviewId);
        exit;
    }

} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    error_log("Error in submit-answer: " . $e->getMessage());
    set_flash_message('danger', 'An error occurred while evaluating your answer: ' . $e->getMessage());
    header('Location: ' . BASE_URL . '/dashboard/interview.php?id=' . $interviewId);
    exit;
}
