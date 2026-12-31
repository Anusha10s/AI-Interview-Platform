<?php
/**
 * API: Generate or Fetch Dynamic Interview Question
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/AIService.php';

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Authentication required']);
    exit;
}

$userId = (int)$_SESSION['user_id'];
$interviewId = (int)($_GET['interview_id'] ?? ($_POST['interview_id'] ?? 0));

if ($interviewId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid interview ID']);
    exit;
}

try {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM interviews WHERE id = :id AND user_id = :uid AND status = 'in_progress' LIMIT 1");
    $stmt->execute([':id' => $interviewId, ':uid' => $userId]);
    $interview = $stmt->fetch();

    if (!$interview) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Active interview session not found']);
        exit;
    }

    // Previous questions
    $prevStmt = $db->prepare("SELECT question_text FROM interview_questions WHERE interview_id = :iid");
    $prevStmt->execute([':iid' => $interviewId]);
    $prevList = $prevStmt->fetchAll(PDO::FETCH_COLUMN);

    $question = AIService::generateQuestion(
        $interview['interview_type'],
        $interview['career_goal'],
        $interview['technology'],
        $interview['experience_level'],
        (int)$interview['current_difficulty_level'],
        $interview['technology'],
        $prevList
    );

    echo json_encode([
        'success'  => true,
        'question' => [
            'question_text'    => $question['question_text'],
            'topic'            => $question['topic'],
            'difficulty_level' => $question['difficulty_level'],
            'is_ai_generated'  => $question['is_ai_generated']
        ]
    ]);
} catch (Exception $e) {
    error_log("API generate-question error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to generate question']);
}
