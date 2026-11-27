<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { size: A4 portrait; margin: 18mm 17mm 22mm; }
        body { color: #172033; font-family: "DejaVu Sans", sans-serif; font-size: 10pt; line-height: 1.45; }
        .school-header { border-bottom: 2px solid #263b67; padding-bottom: 11px; margin-bottom: 16px; }
        .school-header table, .candidate-fields, .metadata { width: 100%; border-collapse: collapse; }
        .logo { width: 58px; height: 58px; object-fit: contain; }
        .crest { width: 48px; height: 48px; border: 2px solid #263b67; border-radius: 50%; color: #263b67; font-size: 24pt; font-weight: bold; text-align: center; line-height: 48px; }
        .school-name { color: #263b67; font-size: 17pt; font-weight: bold; }
        .school-caption { color: #657187; font-size: 8pt; letter-spacing: 1.2px; text-transform: uppercase; }
        h1 { margin: 0 0 8px; text-align: center; font-size: 16pt; }
        .metadata td { border: 1px solid #bcc5d2; padding: 6px 8px; width: 50%; }
        .instructions { margin: 12px 0; padding: 8px 10px; background: #f2f5fa; border-left: 3px solid #263b67; }
        .question { margin: 13px 0 16px; page-break-inside: avoid; }
        .question-title { font-weight: bold; }
        .question-type { color: #647084; font-size: 8pt; }
        .question-image { display: block; max-width: 440px; max-height: 170px; margin: 8px 0; }
        .choice { margin: 4px 0 4px 13px; }
        .checkbox { display: inline-block; width: 10px; height: 10px; border: 1px solid #374151; margin-right: 7px; vertical-align: -1px; }
        .answer-line { display: inline-block; min-width: 250px; height: 15px; border-bottom: 1px solid #657187; }
        .answer-key { page-break-before: always; }
        .answer-key h2 { color: #263b67; font-size: 15pt; border-bottom: 2px solid #263b67; padding-bottom: 7px; }
        .key-row { padding: 6px 2px; border-bottom: 1px solid #e1e5eb; }
    </style>
</head>
<body>
    <header class="school-header">
        <table>
            <tr>
                <td style="width: 66px; vertical-align: middle; padding-right: 12px;">
                    @if($logoData)
                    <img class="logo" src="{{ $logoData }}" alt="School logo">
                    @else
                    <div class="crest">{{ strtoupper(substr($schoolName, 0, 1)) }}</div>
                    @endif
                </td>
                <td style="vertical-align: middle;">
                    <div class="school-name">{{ $schoolName }}</div>
                    <div class="school-caption">Learning · Growth · Achievement</div>
                </td>
            </tr>
        </table>
    </header>

    <h1>{{ $exam->title }}</h1>
    <table class="metadata">
        <tr>
            <td><strong>Class:</strong> {{ $exam->schoolClass->name ?? '—' }}</td>
            <td><strong>Subject:</strong> {{ $exam->subject ?: $exam->title }}</td>
        </tr>
        <tr>
            <td><strong>Candidate name:</strong> ___________________________________</td>
            <td><strong>Admission number:</strong> _________________________________</td>
        </tr>
        <tr>
            <td colspan="2"><strong>Date:</strong> ____________________________</td>
        </tr>
    </table>

    @if($exam->literal_instructions)
    <div class="instructions"><strong>Instructions:</strong><br>{{ $exam->literal_instructions }}</div>
    @endif

    @foreach($exam->questions as $index => $question)
    <section class="question">
        <div class="question-title">{{ $index + 1 }}. {{ $question->question_text }}</div>
        <div class="question-type">
            {{ ['mcq' => 'Multiple Choice', 'true_false' => 'True / False', 'matching' => 'Matching', 'fill_blank' => 'Fill in the Blank'][$question->question_type] ?? 'Question' }}
            · {{ $question->points }} {{ $question->points === 1 ? 'point' : 'points' }}
        </div>
        @if($question->question_image)
        <img class="question-image" src="{{ $question->question_image }}" alt="Question illustration">
        @endif
        @if($question->question_type === 'fill_blank')
        <p><span class="answer-line"></span></p>
        @else
        @foreach($question->options ?? [] as $optionIndex => $option)
        <div class="choice"><span class="checkbox"></span>{{ chr(65 + $optionIndex) }}. {{ $option }}</div>
        @endforeach
        @if($question->question_type === 'true_false' && empty($question->options))
        <div class="choice"><span class="checkbox"></span>A. True</div>
        <div class="choice"><span class="checkbox"></span>B. False</div>
        @endif
        @endif
    </section>
    @endforeach

    <section class="answer-key">
        <h2>Answer Key — Teacher Copy</h2>
        <p>Keep this page separate from candidate copies.</p>
        @foreach($exam->questions as $index => $question)
        <div class="key-row"><strong>{{ $index + 1 }}.</strong> {{ $question->correct_answer ?: 'Not provided' }}</div>
        @endforeach
    </section>
</body>
</html>
