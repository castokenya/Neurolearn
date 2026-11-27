<div data-ai-helper data-endpoint="{{ route('ai-helper') }}">
    <button type="button" class="ai-helper-trigger" data-ai-helper-toggle
        aria-label="Open Study Helper" aria-controls="ai-helper-drawer" aria-expanded="false"
        title="Open Study Helper">
        <span class="ai-helper-trigger-icon" aria-hidden="true"><i class="bi bi-stars"></i></span>
        <span class="ai-helper-trigger-label">Study Helper</span>
    </button>

    <div class="ai-helper-backdrop" data-ai-helper-backdrop aria-hidden="true"></div>
    <aside id="ai-helper-drawer" class="ai-helper-drawer" data-ai-helper-drawer
        role="complementary" aria-label="Study Helper" aria-hidden="true">
        <div class="ai-helper-heading">
            <div class="ai-helper-title">
                <i class="bi bi-robot" aria-hidden="true"></i>
                <strong>Study Helper</strong>
            </div>
            <button type="button" class="ai-helper-close" data-ai-helper-close aria-label="Close Study Helper">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>

        <div class="ai-helper-messages" data-ai-helper-messages role="log" aria-live="polite" aria-relevant="additions">
            <div class="ai-helper-welcome">
                Ask a question about learning or using NeuroLearn. I will give clear, practical steps.
            </div>
        </div>

        <form class="ai-helper-form" data-ai-helper-form>
            <div class="ai-helper-input-row">
                <input type="text" class="ai-helper-input" data-ai-helper-input
                    placeholder="Ask a question..." maxlength="1000" required aria-label="Your question">
                <button type="submit" class="ai-helper-send" data-ai-helper-submit aria-label="Send question">
                    <i class="bi bi-send-fill" aria-hidden="true"></i>
                </button>
            </div>
            <div class="ai-helper-loading" data-ai-helper-loading role="status" aria-live="polite" hidden>
                Thinking...
            </div>
        </form>
    </aside>

    @vite(['resources/css/ai-helper.css', 'resources/js/ai-helper.js'])
</div>
