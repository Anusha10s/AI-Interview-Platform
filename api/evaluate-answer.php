<?php
/**
 * API: Evaluate Candidate Answer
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
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true) ?: $_POST;

$qText   = trim($data['question_text'] ?? '');
$ansText = trim($data['answer_text'] ?? '');
$topic   = trim($data['topic'] ?? 'General');
$diff    = (int)($data['difficulty_level'] ?? 1);
$exp     = trim($data['expected_answer'] ?? 'Thorough explanation of core principles.');

if (empty($qText) || empty($ansText)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Question text and answer text are required.']);
    exit;
}

try {
    $eval = AIService::evaluateAnswer($qText, $exp, $ansText, $topic, $diff);

    echo json_encode([
        'success'    => true,
        'evaluation' => [
            'overall_score'         => $eval['overall_score'],
            'relevance_score'       => $eval['relevance_score'],
            'correctness_score'     => $eval['correctness_score'],
            'completeness_score'    => $eval['completeness_score'],
            'technical_score'       => $eval['technical_score'],
            'clarity_score'         => $eval['clarity_score'],
            'confidence_score'      => $eval['confidence_score'],
            'communication_score'   => $eval['communication_score'],
            'strengths'             => $eval['strengths'],
            'weaknesses'            => $eval['weaknesses'],
            'feedback'              => $eval['feedback'],
            'suggested_improvement' => $eval['suggested_improvement'],
            'source'                => $eval['source']
        ]
    ]);
} catch (Exception $e) {
    error_log("API evaluate-answer error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Answer evaluation error']);
}
