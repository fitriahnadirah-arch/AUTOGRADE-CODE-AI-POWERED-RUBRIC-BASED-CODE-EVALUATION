<?php

namespace App\Libraries;

class AiGradingService
{
    // 🔧 Ollama setup
    private string $ollamaUrl = 'http://localhost:11434/api/generate';
    private string $model = 'llama3.2:3b';
    private int $timeout = 600;

    /**
     * Grade multiple questions from one submission
     */
    public function gradeMultiQuestion(array $questions, string $studentCode): array
    {
        $results = [];
        $overallScore = 0;
        $count = 0;

        foreach ($questions as $q) {
            $questionText = $q['text'] ?? '';
            $rubric = $q['rubric'] ?? [];

            $questionCode = $this->extractCodeForQuestion($questionText, $studentCode);
            $grade = $this->gradeCode($questionText, $rubric, $questionCode);

            $results[] = [
                'question' => $questionText,
                'code_excerpt' => mb_substr($questionCode, 0, 400),
                'grading' => $grade
            ];

            if (!isset($grade['error'])) {
                $overallScore += $grade['total_score'] ?? 0;
                $count++;
            }
        }

        $average = $count > 0 ? round($overallScore / $count, 2) : 0;

        return [
            'questions' => $results,
            'overall_score' => $average,
        ];
    }

    /**
     * Grade one question
     */
    public function gradeCode(string $question, array $rubric, string $studentCode, int $attempt = 1): array
    {
        set_time_limit($this->timeout);

        $rubricText = $this->formatRubricForPrompt($rubric);

        $prompt = <<<PROMPT
You are an experienced programming lecturer grading a student's Java code using the rubric below.

---
### Question
{$question}

---
### Rubric
{$rubricText}

Each criterion is scored from 1–5:
5=Excellent, 4=Good, 3=Fair, 2=Poor, 1=Very Poor

---
### Student Code
{$studentCode}

---
### Instructions
- Analyze the code carefully.
- Grade **each rubric criterion** from 1–5.
- Give **short feedback** for each.
- Return ONLY valid JSON in this exact structure, with no explanations or extra text:
{
  "criteria_scores": {
    "Criterion Name": {"score": <1-5>, "comment": "Short feedback"},
    ...
  },
  "summary": "Brief 1–3 sentence summary"
}
PROMPT;

        $response = $this->callOllama($prompt);

        if (isset($response['error'])) {
            return $response;
        }

        // Log the raw response for debugging
        log_message('debug', '[AI RAW RESPONSE] ' . $response['response']);

        $decoded = $this->decodeAiResponse($response['response']);

        // Retry once if failed to decode
        if ((!isset($decoded['criteria_scores']) || json_last_error() !== JSON_ERROR_NONE) && $attempt < 2) {
            sleep(2);
            return $this->gradeCode($question, $rubric, $studentCode, $attempt + 1);
        }

        [$criteriaScores, $finalScore] = $this->calculateWeightedScore($rubric, $decoded);

        return [
            'criteria_scores' => $criteriaScores,
            'total_score' => $finalScore,
            'summary' => $decoded['summary'] ?? 'No summary provided.',
        ];
    }

    /**
     * Extract only code related to a question (if multiple Qs in submission)
     */
    private function extractCodeForQuestion(string $question, string $studentCode): string
    {
        $prompt = <<<PROMPT
You are an assistant that extracts only the relevant Java code that answers this question:

Question: "{$question}"

From the following submission, return only the relevant code.
Do NOT explain or add text. Return raw code only.

---
{$studentCode}
PROMPT;

        $response = $this->callOllama($prompt);

        if (isset($response['error'])) {
            return $studentCode;
        }

        $raw = $this->extractJson($response['response']);
        return trim($raw) ?: $studentCode;
    }

    /**
     * Format rubric for display in prompt
     */
    private function formatRubricForPrompt(array $rubric): string
    {
        $text = '';
        foreach ($rubric as $r) {
            $criteria = $r['criteria'] ?? 'Unnamed Criteria';
            $weight = $r['weight'] ?? $this->detectWeight($r);
            $text .= "- {$criteria} (Weight: {$weight}%):\n";
            for ($i = 5; $i >= 1; $i--) {
                if (isset($r["scale_{$i}"])) {
                    $text .= "  Scale {$i}: {$r["scale_{$i}"]}\n";
                }
            }
            $text .= "\n";
        }
        return $text;
    }

    /**
     * Call Ollama API
     */
    private function callOllama(string $prompt): array
    {
        $data = [
            'model' => $this->model,
            'prompt' => $prompt,
            'stream' => false,
            'options' => [
                'temperature' => 0.1,
                'num_ctx' => 4096,
                'format' => 'json'
            ],
        ];

        $ch = curl_init($this->ollamaUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT => $this->timeout,
        ]);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if (!$response) {
            return ['error' => 'No response from AI model', 'curl_error' => $error];
        }

        $json = json_decode($response, true);
        if (!isset($json['response'])) {
            return ['error' => 'Unexpected response format', 'raw' => $response];
        }

        return ['response' => $json['response']];
    }

    /**
     * Decode JSON safely
     */
    private function decodeAiResponse(string $aiText): array
    {
        $aiText = trim($aiText);
        $json = $this->extractJson($aiText);
        $decoded = json_decode($json, true);

        if (!$decoded) {
            return ['criteria_scores' => [], 'summary' => 'Invalid AI JSON'];
        }

        return $decoded;
    }

    /**
     * Calculate weighted total
     */
    private function calculateWeightedScore(array $rubric, array $decoded): array
    {
        $scores = [];
        $total = 0;
        $weightSum = 0;

        foreach ($rubric as $r) {
            $criteria = $r['criteria'] ?? 'Unnamed Criteria';
            $weight = (float) ($r['weight'] ?? $this->detectWeight($r));
            $weight = max($weight, 1);

            $score = $decoded['criteria_scores'][$criteria]['score'] ?? 0;
            $comment = $decoded['criteria_scores'][$criteria]['comment'] ?? 'No feedback';

            $weighted = ($score / 5) * $weight;

            $scores[$criteria] = [
                'raw_score' => $score,
                'weighted_score' => round($weighted, 2),
                'comment' => $comment,
            ];

            $total += $weighted;
            $weightSum += $weight;
        }

        $final = $weightSum > 0 ? round(($total / $weightSum) * 100, 2) : 0;

        return [$scores, $final];
    }

    /**
     * Auto-detect weight from rubric data
     */
    private function detectWeight(array $r): float
    {
        foreach ($r as $k => $v) {
            if (is_numeric($v) && !str_starts_with(strtolower($k), 'scale_')) {
                return (float) $v;
            }
        }
        return 1.0;
    }

    /**
     * Extract JSON safely
     */
    private function extractJson(string $text): string
    {
        if (preg_match('/\{.*\}/s', $text, $matches)) {
            return $matches[0];
        }
        return $text;
    }
}
