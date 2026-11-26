<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Picture Login – NeuroLearn</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --nl-primary: #4a7c59;
            --nl-primary-lt: #e8f2eb;
        }
        body { background: #f5f6f2; font-family: 'Segoe UI', system-ui, sans-serif; }
        .nl-pin-wrap {
            min-height: 100vh; display: flex; align-items: center; justify-content: center;
            padding: 1.5rem;
        }
        .nl-login-card {
            background: #fff; border-radius: 20px; padding: 2.2rem 2rem;
            max-width: 540px; width: 100%;
            box-shadow: 0 4px 32px rgba(0,0,0,.07);
        }
        .nl-logo { width: 48px; height: 48px; background: var(--nl-primary); border-radius: 14px;
            display: grid; place-items: center; color: #fff; font-size: 1.5rem; }
        .pin-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: .9rem; }
        .pin-btn {
            aspect-ratio: 1; border-radius: 14px;
            border: 2.5px solid #e2e5df;
            background: #fff; cursor: pointer;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            gap: .3rem; font-size: .72rem; font-weight: 700; color: #6b7a6c;
            transition: transform .12s, border-color .12s, background .12s;
        }
        .pin-btn:hover { transform: scale(1.06); border-color: var(--nl-primary); }
        .pin-btn.selected-pin { border-color: var(--nl-primary); background: var(--nl-primary-lt); color: var(--nl-primary); transform: scale(1.06); }
        .pin-btn i { font-size: 1.9rem; }
        .pin-sequence-display {
            display: flex; gap: .5rem; align-items: center; min-height: 42px;
            padding: .6rem .9rem; background: #f5f6f2; border-radius: 10px;
            border: 1.5px solid #e2e5df; flex-wrap: wrap;
        }
        .pin-seq-item {
            background: var(--nl-primary); color: #fff; border-radius: 8px;
            padding: .25rem .6rem; font-size: .8rem; font-weight: 700;
            display: flex; align-items: center; gap: .3rem;
        }
        .btn-nl { background: var(--nl-primary); color: #fff; border: none; border-radius: 10px;
            padding: .75rem 1.5rem; font-weight: 700; font-size: .9rem; cursor: pointer; }
        .btn-nl:hover { opacity: .9; }
        .student-select { border-radius: 10px; border: 2px solid #e2e5df; padding: .6rem .9rem; font-size: .88rem; width: 100%; }
        .student-select:focus { border-color: var(--nl-primary); outline: none; }
    </style>
</head>
<body>
<div class="nl-pin-wrap">
    <div class="nl-login-card">
        {{-- Header --}}
        <div class="d-flex align-items-center gap-3 mb-4">
            <div class="nl-logo"><i class="bi bi-puzzle-fill"></i></div>
            <div>
                <div class="fw-bold fs-5">NeuroLearn</div>
                <div style="font-size:.78rem;color:#6b7a6c">Picture Login</div>
            </div>
        </div>

        <h1 class="fw-bold mb-1" style="font-size:1.3rem">Tap your picture sequence 🎉</h1>
        <p class="mb-4" style="font-size:.88rem;color:#6b7a6c">
            Choose your name, then tap your 3 special pictures in the right order.
        </p>

        @if($errors->any())
        <div class="alert alert-danger" style="border-radius:10px;font-size:.85rem">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            {{ $errors->first('pin_input') ?? $errors->first() }}
        </div>
        @endif

        {{-- Step 1: Pick your name --}}
        <div class="mb-4">
            <label class="fw-bold mb-2 d-block" style="font-size:.88rem">
                <span class="badge rounded-pill me-1" style="background:var(--nl-primary)">1</span>
                Who are you?
            </label>
            @if($students->count())
            <select id="student-select" class="student-select" onchange="onStudentChange(this.value)">
                <option value="">— Tap to pick your name —</option>
                @foreach($students as $s)
                <option value="{{ $s['id'] }}" {{ old('student_id') == $s['id'] ? 'selected' : '' }}>
                    {{ $s['full_name'] }} ({{ $s['admission_number'] }})
                </option>
                @endforeach
            </select>
            @else
            <p class="text-muted" style="font-size:.85rem">No picture-login students are set up yet. Ask your teacher!</p>
            @endif
        </div>

        {{-- Step 2: Tap the icons --}}
        <div class="mb-3">
            <label class="fw-bold mb-2 d-block" style="font-size:.88rem">
                <span class="badge rounded-pill me-1" style="background:var(--nl-primary)">2</span>
                Tap your 3 pictures in order
            </label>
            <div class="pin-grid mb-3">
                @foreach($icons as $key => $meta)
                <button type="button"
                    class="pin-btn"
                    data-key="{{ $key }}"
                    onclick="selectPin('{{ $key }}', '{{ $meta['label'] }}')"
                    title="{{ $meta['label'] }}">
                    <i class="bi {{ $meta['icon'] }} {{ $meta['color'] }}"></i>
                    <span>{{ $meta['label'] }}</span>
                </button>
                @endforeach
            </div>

            <div class="mb-2" style="font-size:.8rem;font-weight:600;color:#6b7a6c">Your sequence:</div>
            <div class="pin-sequence-display mb-2" id="pin-display">
                <span style="font-size:.8rem;color:#9ca3af" id="pin-placeholder">Nothing tapped yet…</span>
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="clearPin()"
                style="border-radius:8px;font-size:.78rem">
                <i class="bi bi-x-circle me-1"></i> Start over
            </button>
        </div>

        {{-- Hidden form --}}
        <form method="POST" action="{{ route('student.picture-login.submit') }}" id="pin-form">
            @csrf
            <input type="hidden" name="student_id" id="form-student-id" value="{{ old('student_id') }}">
            <input type="hidden" name="pin_input"  id="form-pin-input"  value="">

            <button type="button" onclick="submitPin()"
                class="btn-nl w-100 mt-3" id="submit-btn" disabled>
                <i class="bi bi-check2-circle me-1"></i> That's my picture code! Log me in →
            </button>
        </form>

        <div class="text-center mt-4" style="font-size:.8rem;color:#9ca3af">
            <a href="{{ route('login') }}" style="color:var(--nl-primary)">Use email login instead</a>
        </div>
    </div>
</div>

<script>
const selectedSequence = [];
const MAX_PIN = 3;

function onStudentChange(id) {
    document.getElementById('form-student-id').value = id;
    clearPin();
}

function selectPin(key, label) {
    if (selectedSequence.length >= MAX_PIN) return; // max 3

    selectedSequence.push(key);

    const display = document.getElementById('pin-display');
    const placeholder = document.getElementById('pin-placeholder');
    if (placeholder) placeholder.remove();

    const item = document.createElement('div');
    item.className = 'pin-seq-item';
    item.dataset.key = key;
    item.textContent = label;
    display.appendChild(item);

    // Briefly highlight the button
    document.querySelectorAll('.pin-btn').forEach(b => {
        if (b.dataset.key === key) {
            b.classList.add('selected-pin');
            setTimeout(() => b.classList.remove('selected-pin'), 400);
        }
    });

    document.getElementById('form-pin-input').value = selectedSequence.join('-');
    checkSubmitEnabled();
}

function clearPin() {
    selectedSequence.length = 0;
    const display = document.getElementById('pin-display');
    display.innerHTML = '<span style="font-size:.8rem;color:#9ca3af" id="pin-placeholder">Nothing tapped yet…</span>';
    document.getElementById('form-pin-input').value = '';
    checkSubmitEnabled();
}

function checkSubmitEnabled() {
    const hasStudent = document.getElementById('form-student-id').value !== '';
    const hasPin     = selectedSequence.length === MAX_PIN;
    document.getElementById('submit-btn').disabled = !(hasStudent && hasPin);
}

function submitPin() {
    const studentId = document.getElementById('form-student-id').value;
    if (!studentId) { alert('Please pick your name first!'); return; }
    if (selectedSequence.length < MAX_PIN) { alert('Tap 3 pictures to make your code!'); return; }
    document.getElementById('pin-form').submit();
}
</script>
</body>
</html>
