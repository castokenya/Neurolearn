<x-student-layout title="AAC Help – NeuroLearn" pageTitle="AAC Help & Communication Board">
    @push('head')
    <style>
        .aac-intro {
            padding: 1.25rem;
            border: 1px solid #dfe8de;
            border-radius: 16px;
            background: #fff;
            color: #536454;
        }
        .aac-categories {
            display: flex;
            flex-wrap: wrap;
            gap: .55rem;
        }
        .aac-category {
            min-height: 44px;
            padding: .6rem 1rem;
            border: 1px solid #d5ded4;
            border-radius: 999px;
            background: #fff;
            color: #435446;
            font-weight: 650;
        }
        .aac-category[aria-pressed="true"] {
            border-color: #4a7c59;
            background: #e8f2eb;
            color: #2d6a4f;
        }
        .aac-category:focus-visible,
        .aac-tile:focus-visible,
        .aac-action:focus-visible {
            outline: 3px solid #6b8cae;
            outline-offset: 3px;
        }
        .aac-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .75rem;
        }
        .aac-tile {
            display: flex;
            min-height: 112px;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: .55rem;
            padding: 1rem .75rem;
            border: 1px solid #dfe8de;
            border-radius: 16px;
            background: #fff;
            color: #2d3a2e;
            font-size: .9rem;
            font-weight: 700;
            text-align: center;
        }
        .aac-tile:hover { border-color: #8eae95; background: #f7faf6; }
        .aac-tile i { color: #4a7c59; font-size: 1.5rem; }
        .aac-phrase {
            min-height: 76px;
            padding: 1rem;
            border: 1px solid #d5ded4;
            border-radius: 14px;
            background: #f5f6f2;
            color: #2d3a2e;
            font-size: 1.1rem;
            font-weight: 650;
            overflow-wrap: anywhere;
        }
        .aac-action {
            min-height: 44px;
            border-radius: 11px;
            font-weight: 650;
        }
        .aac-action.btn-success {
            border-color: #4a7c59;
            background: #4a7c59;
        }
        .aac-action.btn-success:hover { border-color: #3d684a; background: #3d684a; }
        @media (min-width: 576px) {
            .aac-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (min-width: 992px) {
            .aac-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        }
        @media (prefers-reduced-motion: reduce) {
            .aac-tile, .aac-category, .aac-action { transition: none !important; }
        }
    </style>
    @endpush

    <section class="aac-intro mb-4" aria-labelledby="aac-intro-title">
        <h2 id="aac-intro-title" class="h5 mb-2" style="color:#2d3a2e">Build a message, one choice at a time</h2>
        <p class="mb-0" style="font-size:.9rem">
            Choose a group, then tap the words that say what you need. You can listen to your message or show it to someone nearby.
        </p>
    </section>

    <section id="aac-board" aria-label="AAC communication board">
        <div class="aac-categories mb-3" role="group" aria-label="Message categories">
            <button type="button" class="aac-category" data-aac-category="needs" aria-pressed="true">Needs</button>
            <button type="button" class="aac-category" data-aac-category="feelings" aria-pressed="false">Feelings</button>
            <button type="button" class="aac-category" data-aac-category="activities" aria-pressed="false">Activities</button>
            <button type="button" class="aac-category" data-aac-category="people" aria-pressed="false">People</button>
        </div>

        <div class="nl-card mb-4">
            <p class="mb-2 fw-semibold" style="font-size:.85rem;color:#536454">My message</p>
            <div id="aac-phrase" class="aac-phrase mb-3" aria-live="polite" aria-atomic="true">Tap a word to start.</div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" id="aac-say" class="btn btn-success aac-action" disabled>
                    <i class="bi bi-volume-up-fill me-1" aria-hidden="true"></i> Say message
                </button>
                <button type="button" id="aac-undo" class="btn btn-outline-secondary aac-action" disabled>Undo last word</button>
                <button type="button" id="aac-clear" class="btn btn-outline-secondary aac-action" disabled>Clear message</button>
            </div>
            <p id="aac-status" class="mt-2 mb-0 small" role="status" aria-live="polite" style="color:#6b7a6c">
                Your message stays on this device.
            </p>
        </div>

        <div data-aac-panel="needs" class="aac-grid" aria-label="Needs">
            <button type="button" class="aac-tile" data-aac-phrase="I need help"><i class="bi bi-hand-thumbs-up-fill" aria-hidden="true"></i><span>I need help</span></button>
            <button type="button" class="aac-tile" data-aac-phrase="I need a break"><i class="bi bi-pause-circle-fill" aria-hidden="true"></i><span>I need a break</span></button>
            <button type="button" class="aac-tile" data-aac-phrase="I need water"><i class="bi bi-cup-straw" aria-hidden="true"></i><span>I need water</span></button>
            <button type="button" class="aac-tile" data-aac-phrase="I am hungry"><i class="bi bi-egg-fried" aria-hidden="true"></i><span>I am hungry</span></button>
            <button type="button" class="aac-tile" data-aac-phrase="I need the bathroom"><i class="bi bi-door-open-fill" aria-hidden="true"></i><span>I need the bathroom</span></button>
            <button type="button" class="aac-tile" data-aac-phrase="Please wait"><i class="bi bi-hourglass-split" aria-hidden="true"></i><span>Please wait</span></button>
        </div>
        <div data-aac-panel="feelings" class="aac-grid" aria-label="Feelings" hidden>
            <button type="button" class="aac-tile" data-aac-phrase="I feel happy"><i class="bi bi-emoji-smile-fill" aria-hidden="true"></i><span>I feel happy</span></button>
            <button type="button" class="aac-tile" data-aac-phrase="I feel calm"><i class="bi bi-cloud-sun-fill" aria-hidden="true"></i><span>I feel calm</span></button>
            <button type="button" class="aac-tile" data-aac-phrase="I feel worried"><i class="bi bi-emoji-neutral-fill" aria-hidden="true"></i><span>I feel worried</span></button>
            <button type="button" class="aac-tile" data-aac-phrase="I feel upset"><i class="bi bi-emoji-frown-fill" aria-hidden="true"></i><span>I feel upset</span></button>
            <button type="button" class="aac-tile" data-aac-phrase="I feel tired"><i class="bi bi-moon-stars-fill" aria-hidden="true"></i><span>I feel tired</span></button>
            <button type="button" class="aac-tile" data-aac-phrase="I am excited"><i class="bi bi-stars" aria-hidden="true"></i><span>I am excited</span></button>
        </div>
        <div data-aac-panel="activities" class="aac-grid" aria-label="Activities" hidden>
            <button type="button" class="aac-tile" data-aac-phrase="I want to learn"><i class="bi bi-book-fill" aria-hidden="true"></i><span>I want to learn</span></button>
            <button type="button" class="aac-tile" data-aac-phrase="I want to play"><i class="bi bi-puzzle-fill" aria-hidden="true"></i><span>I want to play</span></button>
            <button type="button" class="aac-tile" data-aac-phrase="I want to read"><i class="bi bi-journal-bookmark-fill" aria-hidden="true"></i><span>I want to read</span></button>
            <button type="button" class="aac-tile" data-aac-phrase="I want to draw"><i class="bi bi-palette-fill" aria-hidden="true"></i><span>I want to draw</span></button>
            <button type="button" class="aac-tile" data-aac-phrase="I want quiet"><i class="bi bi-volume-mute-fill" aria-hidden="true"></i><span>I want quiet</span></button>
            <button type="button" class="aac-tile" data-aac-phrase="I am ready"><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>I am ready</span></button>
        </div>
        <div data-aac-panel="people" class="aac-grid" aria-label="People" hidden>
            <button type="button" class="aac-tile" data-aac-phrase="I want my teacher"><i class="bi bi-person-workspace" aria-hidden="true"></i><span>I want my teacher</span></button>
            <button type="button" class="aac-tile" data-aac-phrase="I want my parent"><i class="bi bi-house-heart-fill" aria-hidden="true"></i><span>I want my parent</span></button>
            <button type="button" class="aac-tile" data-aac-phrase="I want a friend"><i class="bi bi-people-fill" aria-hidden="true"></i><span>I want a friend</span></button>
            <button type="button" class="aac-tile" data-aac-phrase="Please listen"><i class="bi bi-ear-fill" aria-hidden="true"></i><span>Please listen</span></button>
            <button type="button" class="aac-tile" data-aac-phrase="Come with me"><i class="bi bi-person-walking" aria-hidden="true"></i><span>Come with me</span></button>
            <button type="button" class="aac-tile" data-aac-phrase="I want to be alone"><i class="bi bi-person-fill" aria-hidden="true"></i><span>I want to be alone</span></button>
        </div>
    </section>

    @push('scripts')
    <script>
        (() => {
            const board = document.getElementById('aac-board');
            if (!board) return;

            const phraseOutput = document.getElementById('aac-phrase');
            const status = document.getElementById('aac-status');
            const sayButton = document.getElementById('aac-say');
            const undoButton = document.getElementById('aac-undo');
            const clearButton = document.getElementById('aac-clear');
            const words = [];

            const updatePhrase = () => {
                phraseOutput.textContent = words.length ? words.join(' ') : 'Tap a word to start.';
                sayButton.disabled = words.length === 0;
                undoButton.disabled = words.length === 0;
                clearButton.disabled = words.length === 0;
            };

            board.querySelectorAll('[data-aac-category]').forEach((button) => {
                button.addEventListener('click', () => {
                    board.querySelectorAll('[data-aac-category]').forEach((category) => {
                        category.setAttribute('aria-pressed', String(category === button));
                    });
                    board.querySelectorAll('[data-aac-panel]').forEach((panel) => {
                        panel.hidden = panel.dataset.aacPanel !== button.dataset.aacCategory;
                    });
                });
            });

            board.querySelectorAll('[data-aac-phrase]').forEach((tile) => {
                tile.addEventListener('click', () => {
                    words.push(tile.dataset.aacPhrase);
                    updatePhrase();
                });
            });

            undoButton.addEventListener('click', () => {
                words.pop();
                updatePhrase();
            });

            clearButton.addEventListener('click', () => {
                words.length = 0;
                if ('speechSynthesis' in window) window.speechSynthesis.cancel();
                updatePhrase();
                status.textContent = 'Your message has been cleared.';
            });

            sayButton.addEventListener('click', () => {
                if (!('speechSynthesis' in window)) {
                    status.textContent = 'Speech is not available in this browser. You can still show your message.';
                    return;
                }

                window.speechSynthesis.cancel();
                const utterance = new SpeechSynthesisUtterance(words.join(' '));
                utterance.lang = 'en-US';
                utterance.rate = 0.88;
                utterance.onend = () => { status.textContent = 'Your message stays on this device.'; };
                utterance.onerror = () => { status.textContent = 'Speech could not be played. You can still show your message.'; };
                status.textContent = 'Speaking your message.';
                window.speechSynthesis.speak(utterance);
            });
        })();
    </script>
    @endpush
</x-student-layout>
