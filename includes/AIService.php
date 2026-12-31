<?php
/**
 * AI Service Integration & Deterministic Fallback Engine
 * AI INTERVIEW — Single Source of Truth AI Module
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

class AIService {
    private static string $apiKey = GEMINI_API_KEY;
    private static string $model = GEMINI_MODEL;

    /**
     * Send structured prompt to Google Gemini REST API
     */
    private static function callGemini(string $prompt): ?string {
        if (empty(self::$apiKey)) {
            return null; // Key missing -> trigger fallback
        }

        $url = "https://generativelanguage.googleapis.com/v1beta/models/" . self::$model . ":generateContent?key=" . self::$apiKey;

        $payload = [
            "contents" => [
                [
                    "parts" => [
                        ["text" => $prompt]
                    ]
                ]
            ],
            "generationConfig" => [
                "temperature"     => 0.4,
                "topP"            => 0.95,
                "maxOutputTokens" => 1500
            ]
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_TIMEOUT, 12);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // For local XAMPP environments

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError || $httpCode !== 200 || empty($response)) {
            error_log("Gemini API Error (HTTP {$httpCode}): " . ($curlError ?: $response));
            return null;
        }

        $resData = json_decode($response, true);
        $text = $resData['candidates'][0]['content']['parts'][0]['text'] ?? null;
        return $text ? trim($text) : null;
    }

    /**
     * Clean raw AI text into valid JSON string
     */
    private static function extractJSON(string $rawText): ?array {
        // Strip markdown backticks if present
        $clean = preg_replace('/^```(?:json)?\s*/i', '', trim($rawText));
        $clean = preg_replace('/\s*```$/', '', $clean);
        $data = json_decode($clean, true);
        return is_array($data) ? $data : null;
    }

    /**
     * Generate an interview question dynamically via Gemini or MySQL fallback
     */
    public static function generateQuestion(
        string $interviewType,
        string $careerGoal,
        string $technology,
        string $experienceLevel,
        int $difficultyLevel,
        string $topic,
        array $previousQuestions = []
    ): array {
        $diffName = match ($difficultyLevel) {
            1 => 'Beginner',
            2 => 'Intermediate',
            default => 'Advanced'
        };

        $prevList = empty($previousQuestions) ? "None" : implode("; ", array_slice($previousQuestions, -5));

        $prompt = "You are an expert technical interviewer assessing a {$experienceLevel} candidate for a '{$careerGoal}' role.
Generate a {$diffName} difficulty question for the interview type '{$interviewType}' focusing on '{$technology}' and topic '{$topic}'.
Avoid asking questions similar to: {$prevList}.

Output ONLY a JSON object with this exact schema:
{
  \"question\": \"Question text here\",
  \"expected_answer\": \"Key technical points and concepts expected in an exemplary answer\",
  \"topic\": \"{$topic}\",
  \"difficulty_level\": {$difficultyLevel}
}";

        $raw = self::callGemini($prompt);
        if ($raw) {
            $parsed = self::extractJSON($raw);
            if (!empty($parsed['question']) && !empty($parsed['expected_answer'])) {
                return [
                    'question_text'    => $parsed['question'],
                    'expected_answer'  => $parsed['expected_answer'],
                    'topic'            => $parsed['topic'] ?? $topic,
                    'difficulty_level' => (int)($parsed['difficulty_level'] ?? $difficultyLevel),
                    'is_ai_generated'  => 1
                ];
            }
        }

        // --- FALLBACK TO MYSQL QUESTION BANK ---
        return self::fallbackFetchQuestion($interviewType, $technology, $difficultyLevel, $topic, $previousQuestions);
    }

    /**
     * Fallback: Retrieve suitable question from MySQL question bank
     */
    private static function fallbackFetchQuestion(
        string $interviewType,
        string $technology,
        int $difficultyLevel,
        string $topic,
        array $previousQuestions = []
    ): array {
        $db = getDB();

        // 1. Try matching technology and difficulty level
        $stmt = $db->prepare("
            SELECT id, question_text, expected_answer, topic, difficulty_level
            FROM questions
            WHERE (technology = :tech OR interview_type = :itype)
              AND difficulty_level = :diff
              AND is_active = 1
            ORDER BY RAND()
            LIMIT 1
        ");
        $stmt->execute([
            ':tech'  => $technology,
            ':itype' => $interviewType,
            ':diff'  => $difficultyLevel
        ]);
        $row = $stmt->fetch();

        // 2. Fallback to any active question
        if (!$row) {
            $stmt = $db->query("SELECT id, question_text, expected_answer, topic, difficulty_level FROM questions WHERE is_active = 1 ORDER BY RAND() LIMIT 1");
            $row = $stmt->fetch();
        }

        return [
            'question_id'      => $row['id'] ?? null,
            'question_text'    => $row['question_text'] ?? 'Explain your understanding of core software development lifecycle principles.',
            'expected_answer'  => $row['expected_answer'] ?? 'Explanation of requirements, design, implementation, testing, deployment, and maintenance.',
            'topic'            => $row['topic'] ?? $topic,
            'difficulty_level' => (int)($row['difficulty_level'] ?? $difficultyLevel),
            'is_ai_generated'  => 0
        ];
    }

    /**
     * Evaluate Candidate Answer with Gemini or Deterministic Local Rubric
     */
    public static function evaluateAnswer(
        string $questionText,
        string $expectedAnswer,
        string $answerText,
        string $topic,
        int $difficultyLevel
    ): array {
        $prompt = "You are an experienced hiring bar-raiser evaluating an interview answer.
Question: {$questionText}
Benchmark Answer / Expected Key Points: {$expectedAnswer}
Candidate Submitted Answer: {$answerText}

Evaluate the candidate's answer across 7 dimensions (0-100 scale).
Provide constructive feedback and actionable tips.

Output strictly valid JSON with this exact schema:
{
  \"overall_score\": 78,
  \"relevance\": 80,
  \"correctness\": 75,
  \"completeness\": 70,
  \"technical_knowledge\": 82,
  \"clarity\": 80,
  \"confidence\": 76,
  \"communication\": 84,
  \"strengths\": [\"Strength 1\", \"Strength 2\"],
  \"weaknesses\": [\"Weakness 1\"],
  \"feedback\": \"Detailed paragraph evaluating the response.\",
  \"suggested_improvement\": \"Actionable suggestion for next time.\"
}";

        $raw = self::callGemini($prompt);
        if ($raw) {
            $eval = self::extractJSON($raw);
            if (isset($eval['overall_score']) && is_numeric($eval['overall_score'])) {
                return [
                    'overall_score'         => (float)$eval['overall_score'],
                    'relevance_score'       => (float)($eval['relevance'] ?? $eval['overall_score']),
                    'correctness_score'     => (float)($eval['correctness'] ?? $eval['overall_score']),
                    'completeness_score'    => (float)($eval['completeness'] ?? $eval['overall_score']),
                    'technical_score'       => (float)($eval['technical_knowledge'] ?? $eval['overall_score']),
                    'clarity_score'         => (float)($eval['clarity'] ?? $eval['overall_score']),
                    'confidence_score'      => (float)($eval['confidence'] ?? $eval['overall_score']),
                    'communication_score'   => (float)($eval['communication'] ?? $eval['overall_score']),
                    'strengths'             => is_array($eval['strengths']) ? $eval['strengths'] : ['Good effort answering the question.'],
                    'weaknesses'            => is_array($eval['weaknesses']) ? $eval['weaknesses'] : ['Could provide more specific technical examples.'],
                    'feedback'              => (string)($eval['feedback'] ?? 'The response covers the main concept adequately.'),
                    'suggested_improvement' => (string)($eval['suggested_improvement'] ?? 'Deepen your explanation with concrete edge cases.'),
                    'source'                => 'gemini_ai',
                    'raw'                   => $raw
                ];
            }
        }

        // --- BUILT-IN DETERMINISTIC FALLBACK EVALUATION ENGINE ---
        return self::fallbackEvaluate($questionText, $expectedAnswer, $answerText, $topic);
    }

    /**
     * Local Deterministic Rubric Evaluator (Runs without internet or API key)
     */
    private static function fallbackEvaluate(
        string $questionText,
        string $expectedAnswer,
        string $answerText,
        string $topic
    ): array {
        $wordCount = str_word_count($answerText);
        $charCount = strlen(trim($answerText));

        if ($wordCount < 10) {
            // Very brief / trivial answer
            return [
                'overall_score'         => 35.0,
                'relevance_score'       => 40.0,
                'correctness_score'     => 35.0,
                'completeness_score'    => 25.0,
                'technical_score'       => 30.0,
                'clarity_score'         => 45.0,
                'confidence_score'      => 30.0,
                'communication_score'   => 40.0,
                'strengths'             => ['Attempted the question.'],
                'weaknesses'            => ['Answer is overly brief and lacks technical depth.'],
                'feedback'              => 'The answer is too brief to demonstrate full proficiency. The system is using the built-in evaluation engine.',
                'suggested_improvement' => 'Elaborate on core concepts and describe practical scenarios.',
                'source'                => 'fallback_engine',
                'raw'                   => json_encode(['mode' => 'local_fallback_short'])
            ];
        }

        // Extract key tokens from expected answer
        $expectedWords = array_unique(array_filter(explode(' ', strtolower(preg_replace('/[^a-z0-9 ]/i', '', $expectedAnswer)))));
        $candidateWords = array_unique(array_filter(explode(' ', strtolower(preg_replace('/[^a-z0-9 ]/i', '', $answerText)))));

        // Remove common stopwords
        $stopWords = array_flip(['the', 'and', 'a', 'an', 'in', 'on', 'of', 'for', 'to', 'is', 'are', 'with', 'by', 'at', 'this', 'that', 'from', 'it', 'as']);
        $filteredExpected = array_diff_key(array_flip($expectedWords), $stopWords);
        $filteredCandidate = array_diff_key(array_flip($candidateWords), $stopWords);

        $matchedCount = 0;
        foreach (array_keys($filteredExpected) as $expectedToken) {
            if (isset($filteredCandidate[$expectedToken])) {
                $matchedCount++;
            }
        }

        $totalKeywords = max(1, count($filteredExpected));
        $keywordMatchRatio = min(1.0, $matchedCount / $totalKeywords);

        // Compute scores
        $relevance    = min(95.0, 50.0 + ($keywordMatchRatio * 45.0));
        $correctness  = min(92.0, 48.0 + ($keywordMatchRatio * 44.0));
        $completeness = min(90.0, 40.0 + (min(100, $wordCount) / 100.0 * 50.0));
        $technical    = min(95.0, 45.0 + ($keywordMatchRatio * 50.0));
        $clarity      = min(92.0, 60.0 + min(30.0, $wordCount * 0.3));
        $confidence   = min(88.0, 55.0 + min(30.0, $wordCount * 0.25));
        $comm         = min(90.0, 60.0 + ($relevance * 0.3));

        $overall = round(($relevance * 0.25) + ($correctness * 0.25) + ($completeness * 0.2) + ($technical * 0.15) + ($clarity * 0.15), 1);

        $strengths = [];
        $weaknesses = [];

        if ($overall >= 75) {
            $strengths[] = "Strong conceptual grasp of {$topic}.";
            $strengths[] = "Accurate technical terminology and explanation.";
            $weaknesses[] = "Could expand on internal engine trade-offs or performance.";
            $suggestion = "To reach mastery, explain real-world production edge cases.";
        } elseif ($overall >= 55) {
            $strengths[] = "Good fundamental understanding of {$topic}.";
            $strengths[] = "Clear structure in response.";
            $weaknesses[] = "Missing key distinctions compared to ideal answer benchmarks.";
            $suggestion = "Review definitions and syntax specifics for {$topic}.";
        } else {
            $strengths[] = "Relevant keywords included.";
            $weaknesses[] = "Significant gaps in completeness and technical specifics.";
            $weaknesses[] = "Conceptual explanation requires further study.";
            $suggestion = "Practice explaining {$topic} using structured step-by-step points.";
        }

        return [
            'overall_score'         => $overall,
            'relevance_score'       => round($relevance, 1),
            'correctness_score'     => round($correctness, 1),
            'completeness_score'    => round($completeness, 1),
            'technical_score'       => round($technical, 1),
            'clarity_score'         => round($clarity, 1),
            'confidence_score'      => round($confidence, 1),
            'communication_score'   => round($comm, 1),
            'strengths'             => $strengths,
            'weaknesses'            => $weaknesses,
            'feedback'              => "Answer demonstrates basic understanding of {$topic}. The built-in evaluation engine assessed key conceptual coverage and response depth.",
            'suggested_improvement' => $suggestion,
            'source'                => 'fallback_engine',
            'raw'                   => json_encode(['mode' => 'local_fallback', 'matched' => $matchedCount, 'total' => $totalKeywords])
        ];
    }

    /**
     * Generate Actionable Recommendations for Weak Skills
     */
    public static function generateRecommendations(array $weakSkills, string $careerGoal): array {
        if (empty($weakSkills)) {
            return [
                [
                    'topic'               => 'Advanced System Architecture',
                    'recommendation_type' => 'mock_interview',
                    'title'               => 'Maintain Consistent Interview Momentum',
                    'recommendation_text' => 'Your core competencies are strong. Continue practicing full-length mock interviews to maintain sharpness.',
                    'priority'            => 'low'
                ]
            ];
        }

        $listStr = implode(', ', array_slice($weakSkills, 0, 4));
        $prompt = "Candidate for '{$careerGoal}' has demonstrated weaknesses in: {$listStr}.
Generate 3 distinct, high-impact study recommendations.
Output strictly JSON:
[
  {
    \"topic\": \"Specific topic\",
    \"recommendation_type\": \"practice_topic\",
    \"title\": \"Title of recommendation\",
    \"recommendation_text\": \"Specific steps to improve\",
    \"priority\": \"high\"
  }
]";

        $raw = self::callGemini($prompt);
        if ($raw) {
            $parsed = self::extractJSON($raw);
            if (is_array($parsed) && count($parsed) > 0) {
                return $parsed;
            }
        }

        // Fallback recommendations
        $recs = [];
        foreach (array_slice($weakSkills, 0, 3) as $topic) {
            $recs[] = [
                'topic'               => $topic,
                'recommendation_type' => 'practice_topic',
                'title'               => "Targeted Practice: {$topic}",
                'recommendation_text' => "Focus on foundational exercises, read official documentation, and complete 5 mock questions in {$topic}.",
                'priority'            => 'high'
            ];
        }
        return $recs;
    }

    /**
     * Generate 7-Day Improvement Plan based on detected weak points
     */
    public static function generateImprovementPlan(array $weakSkills, string $careerGoal): array {
        $topics = empty($weakSkills) ? ['Core Coding Principles', 'System Architecture', 'Communication Skills'] : $weakSkills;
        $t1 = $topics[0] ?? 'Foundational Syntax';
        $t2 = $topics[1] ?? ($topics[0] ?? 'Data Structures');
        $t3 = $topics[2] ?? ($topics[1] ?? 'Algorithms & Design');

        $prompt = "Create a structured 7-day technical improvement roadmap for a candidate aiming for '{$careerGoal}', focusing on improving weak areas: {$t1}, {$t2}, {$t3}.
Output strictly a JSON array of 7 items with this schema:
[
  {\"day\": 1, \"title\": \"Day 1 Focus\", \"topic\": \"{$t1}\", \"activity\": \"Specific 1-hour study task\", \"status\": \"pending\"},
  ...
]";

        $raw = self::callGemini($prompt);
        if ($raw) {
            $parsed = self::extractJSON($raw);
            if (is_array($parsed) && count($parsed) >= 5) {
                return $parsed;
            }
        }

        // Deterministic Fallback 7-Day Plan
        return [
            ['day' => 1, 'title' => "Mastering {$t1} Fundamentals", 'topic' => $t1, 'activity' => "Review core definitions, syntax, and standard library behaviors for {$t1}.", 'status' => 'pending'],
            ['day' => 2, 'title' => "Hands-on Code Practice with {$t1}", 'topic' => $t1, 'activity' => "Implement 3 practical scenarios and edge cases in {$t1}.", 'status' => 'pending'],
            ['day' => 3, 'title' => "Deep Dive into {$t2}", 'topic' => $t2, 'activity' => "Understand the internal architecture, memory models, and execution flow of {$t2}.", 'status' => 'pending'],
            ['day' => 4, 'title' => "Problem Solving & Query/Code Tuning", 'topic' => $t2, 'activity' => "Solve 4 intermediate problems focusing on time and space optimization.", 'status' => 'pending'],
            ['day' => 5, 'title' => "Behavioral & Communication Articulation", 'topic' => 'Communication', 'activity' => "Practice the STAR framework on 3 recent technical project decisions.", 'status' => 'pending'],
            ['day' => 6, 'title' => "Reviewing {$t3} & Common Pitfalls", 'topic' => $t3, 'activity' => "Study top 10 interview pitfalls and tricky interview questions in {$t3}.", 'status' => 'pending'],
            ['day' => 7, 'title' => "Full Adaptive Mock Simulation", 'topic' => 'Comprehensive Mock', 'activity' => "Take a 10-question adaptive interview on the platform to benchmark your progress.", 'status' => 'pending']
        ];
    }
}
