<?php
/**
 * API: Interview Data & Chart Telemetry
 * AI INTERVIEW — Intelligent Interview Preparation & Performance Analysis System
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Authentication required']);
    exit;
}

$userId = (int)$_SESSION['user_id'];
$db = getDB();

try {
    // 1. Score History
    $histStmt = $db->prepare("
        SELECT final_score, DATE_FORMAT(completed_at, '%b %d') as date_str
        FROM interviews 
        WHERE user_id = :uid AND status = 'completed' AND final_score IS NOT NULL
        ORDER BY completed_at ASC
    ");
    $histStmt->execute([':uid' => $userId]);
    $history = $histStmt->fetchAll();

    // 2. Radar Evaluation Dimensions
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
    $radar = $radStmt->fetch() ?: [];

    echo json_encode([
        'success' => true,
        'history' => $history,
        'radar'   => [
            'Technical'     => round((float)($radar['tech'] ?? 0), 1),
            'Communication' => round((float)($radar['comm'] ?? 0), 1),
            'Confidence'    => round((float)($radar['conf'] ?? 0), 1),
            'Correctness'   => round((float)($radar['corr'] ?? 0), 1),
            'Completeness'  => round((float)($radar['comp'] ?? 0), 1),
            'Relevance'     => round((float)($radar['rel'] ?? 0), 1)
        ]
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error fetching telemetry']);
}
