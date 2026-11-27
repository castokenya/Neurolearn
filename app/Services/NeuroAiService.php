<?php

namespace App\Services;

use App\Models\Student;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use JsonException;
use RuntimeException;

class NeuroAiService
{
    /**
     * Send a prompt to Google Gemini and return the text response.
     */
    public function ask(string $systemInstruction, string $userPrompt, bool $jsonMode = false): string
    {
        return $this->generateContent(
            $systemInstruction,
            [[
                'role' => 'user',
                'parts' => [['text' => $userPrompt]],
            ]],
            $jsonMode
        );
    }

    /**
     * Send prior learner chat turns and the current question to Google Gemini.
     *
     * @param array<int, array{role: 'user'|'assistant', content: string}> $history
     */
    public function askLearnerConversation(
        string $systemInstruction,
        array $history,
        string $userPrompt
    ): string {
        $contents = array_map(
            fn (array $message) => [
                'role' => $message['role'] === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $message['content']]],
            ],
            $history
        );
        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $userPrompt]],
        ];

        return $this->generateContent($systemInstruction, $contents);
    }

    private function generateContent(string $systemInstruction, array $contents, bool $jsonMode = false): string
    {
        $apiKey = config('services.gemini.key');
        $model = config('services.gemini.model') ?: 'gemini-3.8-flash';

        if (empty($apiKey)) {
            throw new RuntimeException('GEMINI_API_KEY is missing in your .env file.');
        }

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $systemInstruction]],
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => 0.3,
            ],
        ];

        if ($jsonMode) {
            $payload['generationConfig']['responseMimeType'] = 'application/json';
        }

        $response = Http::acceptJson()
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->timeout(30)
            ->post(
                'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model)
                    . ':generateContent',
                $payload
            );

        if ($response->failed()) {
            throw new RuntimeException('AI request failed with HTTP ' . $response->status() . '.');
        }

        $parts = data_get($response->json(), 'candidates.0.content.parts', []);
        $textParts = [];
        foreach ((array) $parts as $part) {
            if (isset($part['text']) && is_string($part['text']) && trim($part['text']) !== '') {
                $textParts[] = trim($part['text']);
            }
        }

        if ($textParts === []) {
            $reason = data_get($response->json(), 'candidates.0.finishReason');
            throw new RuntimeException(
                'AI response did not contain text' . (is_string($reason) ? ' (' . $reason . ').' : '.')
            );
        }

        return implode("\n", $textParts);
    }

    /**
     * Convert raw PDF/Word/PPTX text into literal, autism-friendly exam instructions + MCQs.
     */
    public function generateExamFromText(string $rawText, string $learningTrack = 'balanced'): array
    {
        $system = <<<PROMPT
You are an inclusive special-education curriculum assistant for autistic learners.
Convert the provided lesson text into:
1. "literal_instructions": Short, numbered, unambiguous step-by-step instructions. Never use idioms, sarcasm, or vague metaphors.
2. "questions": An array of 5 multiple-choice questions adapted to the "{$learningTrack}" track (if "high_challenge_2e", include deeper analytical reasoning; if "visual_step_by_step", keep sentences short and concrete).

Return ONLY valid JSON matching this exact schema:
{
  "literal_instructions": "string",
  "questions": [
    {
      "question_text": "string",
      "options": ["Option A", "Option B", "Option C", "Option D"],
      "correct_answer": "Option A",
      "points": 10
    }
  ]
}
PROMPT;

        $rawJson = $this->ask($system, mb_substr($rawText, 0, 12000), true);

        return json_decode($rawJson, true) ?? [
            'literal_instructions' => 'Read each question carefully and select one answer.',
            'questions' => [],
        ];
    }

    /**
     * Calm, literal study assistant for an autistic learner.
     */
    public function explainForLearner(string $question, string $learningTrack = 'My Learning Path', ?int $age = null): string
    {
        return $this->explainLearnerConversation([], $question, $learningTrack, $age);
    }

    /**
     * Explain a learner's question using recent successful turns as context.
     *
     * @param array<int, array{role: 'user'|'assistant', content: string}> $history
     */
    public function explainLearnerConversation(
        array $history,
        string $question,
        string $learningTrack = 'My Learning Path',
        ?int $age = null
    ): string {
        $ageBand = $age !== null && $age >= 10 ? 'ages 10–14' : 'ages 5–9';
        $system = <<<PROMPT
You are NeuroLearn Study Helper, a calm tutor for a learner in {$ageBand}. Their learning support is "{$learningTrack}".
Rules:
- Reply using exactly 3 or 4 short, literal, numbered steps.
- For ages 5–9, use very simple words and one clear action in each step.
- For ages 10–14, use clear, direct instructions with useful detail.
- Use zero idioms, sarcasm, jokes, or figurative language.
- Keep the tone calm and helpful. Do not mention the learner's support track or age.
PROMPT;

        return $this->askLearnerConversation($system, $history, $question);
    }

    /**
     * Explain a question for an authenticated non-student portal user.
     *
     * @param array<int, array{role: 'user'|'assistant', content: string}> $history
     */
    public function explainPortalConversation(array $history, string $question, string $role): string
    {
        $audience = match ($role) {
            'teacher' => 'a teacher supporting learners',
            'parent' => 'a parent or guardian supporting a learner',
            'admin' => 'a school administrator',
            default => 'a NeuroLearn Hub user',
        };
        $system = <<<PROMPT
You are NeuroLearn Study Helper supporting {$audience}.
Give accurate, calm, practical answers about learning, classroom support, family learning, and using the school portal.
Use clear language and numbered steps when they make instructions easier to follow.
Do not diagnose learners, invent school records, or claim to take actions in the portal.
Ask one short clarifying question when the request lacks information needed for a reliable answer.
PROMPT;

        return $this->askLearnerConversation($system, $history, $question);
    }

    /**
     * Summarize recent learner signals for the assigned classroom teacher.
     *
     * @return array{strengths: array<int, string>, patterns: array<int, string>, adjustments: array<int, string>, generated_by_ai: bool}
     */
    public function generateTeacherLearnerInsights(Student $student): array
    {
        $signals = $this->learnerSignals($student);
        $fallback = $this->teacherFallback($signals);

        return $this->generateStructuredInsights(
            'teacher',
            $signals,
            $fallback,
            ['strengths', 'patterns', 'adjustments']
        );
    }

    /**
     * Summarize progress and practical home support for a linked learner.
     *
     * @return array{progress_summary: string, home_support: array<int, string>, generated_by_ai: bool}
     */
    public function generateParentProgressInsights(Student $student): array
    {
        $signals = $this->learnerSignals($student);
        $fallback = $this->parentFallback($signals);

        return $this->generateStructuredInsights(
            'parent',
            $signals,
            $fallback,
            ['progress_summary', 'home_support']
        );
    }

    private function generateStructuredInsights(string $audience, array $signals, array $fallback, array $requiredKeys): array
    {
        if (empty(config('services.gemini.key'))) {
            return $fallback + ['generated_by_ai' => false];
        }

        $system = $audience === 'teacher'
            ? 'You support a teacher working with an autistic learner. Use calm, literal, non-judgmental language. Do not diagnose, label, infer causes, or make alarmist claims. Only state patterns supported by the supplied records; describe possible connections as observations, not facts. Give specific classroom actions. For high_challenge_2e, preserve appropriate challenge and offer extensions; for visual_step_by_step, make task order explicit. Avoid idioms and clinical jargon. Return only JSON with string arrays "strengths", "patterns", and "adjustments".'
            : 'You support a parent of an autistic learner. Use calm, literal, non-judgmental everyday language. Do not diagnose, label, infer causes, or make alarmist claims. Only state progress supported by the supplied records and do not treat scores as percentages. Give concrete, manageable home actions that can align with school. For high_challenge_2e, offer optional deeper exploration; for visual_step_by_step, use a clear visual sequence. Avoid idioms and clinical jargon. Return only JSON with a string "progress_summary" and string array "home_support".';

        $promptSignals = $signals;
        unset($promptSignals['student_id']);
        $userPrompt = "Learning track: {$signals['learning_track']}\n"
            . "Accessibility mode: {$signals['accessibility_mode']}\n"
            . "Recent records (JSON):\n"
            . json_encode($promptSignals, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        try {
            $decoded = json_decode($this->ask($system, $userPrompt, true), true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($decoded) || !$this->hasValidInsightShape($decoded, $requiredKeys)) {
                return $fallback + ['generated_by_ai' => false];
            }

            return $this->normalizeInsight($decoded, $requiredKeys) + ['generated_by_ai' => true];
        } catch (ConnectionException|JsonException|RuntimeException $exception) {
            Log::warning('Neuro AI learner insights could not be generated.', [
                'audience' => $audience,
                'student_id' => $signals['student_id'],
                'exception' => $exception::class,
            ]);

            return $fallback + ['generated_by_ai' => false];
        }
    }

    private function hasValidInsightShape(array $insight, array $requiredKeys): bool
    {
        foreach ($requiredKeys as $key) {
            if ($key === 'progress_summary') {
                if (!isset($insight[$key]) || !is_string($insight[$key]) || trim($insight[$key]) === '') {
                    return false;
                }

                continue;
            }

            if (!isset($insight[$key]) || !is_array($insight[$key]) || $insight[$key] === []) {
                return false;
            }

            foreach ($insight[$key] as $item) {
                if (!is_string($item) || trim($item) === '') {
                    return false;
                }
            }
        }

        return true;
    }

    private function normalizeInsight(array $insight, array $requiredKeys): array
    {
        $normalized = [];
        foreach ($requiredKeys as $key) {
            $normalized[$key] = $key === 'progress_summary'
                ? trim($insight[$key])
                : array_values(array_map('trim', array_slice($insight[$key], 0, 5)));
        }

        return $normalized;
    }

    private function learnerSignals(Student $student): array
    {
        $logs = $student->progressLogs()
            ->latest()
            ->take(8)
            ->get(['mood_status', 'learning_response', 'teacher_note', 'parent_reply', 'created_at'])
            ->map(fn ($log) => [
                'date' => $log->created_at?->toDateString(),
                'mood' => $log->mood_status,
                'classroom_response' => $log->learning_response,
                'teacher_note' => $log->teacher_note,
                'home_note' => $log->parent_reply,
            ]);

        $attendance = $student->attendances()
            ->latest('date')
            ->take(14)
            ->get(['date', 'status', 'energy_battery'])
            ->map(fn ($record) => [
                'date' => $record->date?->toDateString(),
                'status' => $record->status,
                'energy_battery' => $record->energy_battery,
            ]);

        $milestones = $student->iepMilestones()
            ->latest()
            ->take(10)
            ->get(['domain', 'goal_title', 'progress_percent', 'status'])
            ->map(fn ($milestone) => [
                'domain' => $milestone->domain,
                'goal' => $milestone->goal_title,
                'progress_percent' => $milestone->progress_percent,
                'status' => $milestone->status,
            ]);

        $results = $student->results()
            ->with('exam:id,title')
            ->latest()
            ->take(10)
            ->get(['exam_id', 'score', 'created_at'])
            ->map(fn ($result) => [
                'date' => $result->created_at?->toDateString(),
                'assessment' => $result->exam?->title ?? 'Assessment',
                'score' => $result->score,
            ]);

        return [
            'student_id' => $student->id,
            'learning_track' => $student->learning_track,
            'accessibility_mode' => $student->accessibility_mode,
            'sensory_preferences' => $student->sensory_preferences,
            'points' => $student->points,
            'streak_days' => $student->streak_days,
            'progress_logs' => $logs->all(),
            'attendance' => $attendance->all(),
            'iep_milestones' => $milestones->all(),
            'results' => $results->all(),
        ];
    }

    private function teacherFallback(array $signals): array
    {
        $strengths = [];
        $recentLog = $signals['progress_logs'][0] ?? null;
        if ($recentLog) {
            if ($recentLog['learning_response']) {
                $strengths[] = 'The latest classroom response recorded was: ' . $recentLog['learning_response'] . '.';
            }
            if ($recentLog['mood'] && preg_match('/calm|focus|engag/i', $recentLog['mood'])) {
                $strengths[] = 'A recent check-in recorded this mood: ' . $recentLog['mood'] . '.';
            }
        }
        foreach (array_slice($signals['iep_milestones'], 0, 2) as $milestone) {
            $strengths[] = $milestone['goal'] . ' (' . $milestone['domain'] . ') is recorded at '
                . $milestone['progress_percent'] . '% progress.';
        }
        if (!$strengths) {
            $strengths[] = 'There are no recent learning or milestone records to summarize yet.';
        }

        $patterns = [];
        $latestAttendance = $signals['attendance'][0] ?? null;
        if ($latestAttendance) {
            $patterns[] = 'The latest attendance record is '
                . str_replace('_', ' ', $latestAttendance['status'])
                . ' with energy recorded as ' . str_replace('_', ' ', $latestAttendance['energy_battery']) . '.';
        }
        if ($recentLog && $recentLog['mood']) {
            $patterns[] = 'The latest recorded mood was: ' . $recentLog['mood'] . '.';
        }
        if ($recentLog && ($recentLog['home_note'] || $recentLog['teacher_note'])) {
            $note = $recentLog['home_note'] ?: $recentLog['teacher_note'];
            $source = $recentLog['home_note'] ? 'home' : 'classroom';
            $patterns[] = 'The latest ' . $source . ' note says: ' . $note;
        }
        if (!$patterns) {
            $patterns[] = 'There are not enough recent attendance and check-in records to identify a pattern.';
        }

        return [
            'strengths' => array_slice($strengths, 0, 5),
            'patterns' => array_slice($patterns, 0, 5),
            'adjustments' => [$this->trackSuggestion($signals['learning_track'], 'classroom')],
        ];
    }

    private function parentFallback(array $signals): array
    {
        $facts = [];
        $milestones = $signals['iep_milestones'];
        if ($milestones) {
            $achieved = count(array_filter($milestones, fn ($milestone) => $milestone['status'] === 'achieved'));
            $facts[] = $achieved . ' of ' . count($milestones) . ' recent IEP milestones are marked achieved.';
        } else {
            $facts[] = 'There are no IEP milestones recorded yet.';
        }

        if ($signals['results']) {
            $result = $signals['results'][0];
            $facts[] = 'The latest recorded score for ' . $result['assessment'] . ' is ' . $result['score'] . '.';
        } else {
            $facts[] = 'There are no assessment scores recorded yet.';
        }

        $latestAttendance = $signals['attendance'][0] ?? null;
        if ($latestAttendance) {
            $facts[] = 'The latest attendance record is '
                . str_replace('_', ' ', $latestAttendance['status'])
                . ', with energy recorded as ' . str_replace('_', ' ', $latestAttendance['energy_battery']) . '.';
        } else {
            $facts[] = 'There are no recent attendance and energy records yet.';
        }

        $recentLog = $signals['progress_logs'][0] ?? null;
        if ($recentLog && $recentLog['teacher_note']) {
            $facts[] = 'The latest teacher note says: ' . $recentLog['teacher_note'];
        }

        $support = [$this->trackSuggestion($signals['learning_track'], 'home')];
        if ($latestAttendance && $latestAttendance['energy_battery'] === 'low_battery') {
            $support[] = "Offer a quiet pause and one small next step. Follow your child's response rather than asking them to continue.";
        }
        if ($recentLog && $recentLog['home_note']) {
            $support[] = 'Use the most recent shared home note to keep the home and school approach consistent.';
        }

        return [
            'progress_summary' => implode(' ', $facts),
            'home_support' => array_slice($support, 0, 5),
        ];
    }

    private function trackSuggestion(string $track, string $setting): string
    {
        $suggestions = [
            'high_challenge_2e' => $setting === 'classroom'
                ? 'Keep the core task appropriately challenging. When it is complete, offer an optional deeper question.'
                : 'Offer an optional deeper question after the main task, and let your child choose whether to try it.',
            'visual_step_by_step' => $setting === 'classroom'
                ? 'Show the task in a short visual sequence. Present one step at a time and check whether the next step is clear.'
                : 'Use a short written or picture sequence. Show one step at a time and pause before giving the next step.',
            'audio_guided' => $setting === 'classroom'
                ? 'Give one short spoken instruction at a time and pair it with a written or visual reminder.'
                : 'Give one short spoken instruction at a time and offer a written reminder that your child can check.',
            'balanced' => $setting === 'classroom'
                ? 'Give a clear task sequence, allow processing time, and offer a choice of two ways to begin.'
                : 'Use a clear task sequence, allow time to respond, and offer a choice of two ways to begin.',
        ];

        return $suggestions[$track] ?? $suggestions['balanced'];
    }
}
