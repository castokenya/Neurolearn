document.querySelectorAll('[data-ai-helper]').forEach((root) => {
    const toggle = root.querySelector('[data-ai-helper-toggle]');
    const drawer = root.querySelector('[data-ai-helper-drawer]');
    const backdrop = root.querySelector('[data-ai-helper-backdrop]');
    const closeButton = root.querySelector('[data-ai-helper-close]');
    const messages = root.querySelector('[data-ai-helper-messages]');
    const form = root.querySelector('[data-ai-helper-form]');
    const input = root.querySelector('[data-ai-helper-input]');
    const submitButton = root.querySelector('[data-ai-helper-submit]');
    const loading = root.querySelector('[data-ai-helper-loading]');
    const conversation = [];

    function setOpen(isOpen) {
        drawer.classList.toggle('is-open', isOpen);
        backdrop.classList.toggle('is-open', isOpen);
        drawer.setAttribute('aria-hidden', String(!isOpen));
        toggle.setAttribute('aria-expanded', String(isOpen));
        if (isOpen) {
            input.focus();
        } else {
            toggle.focus();
        }
    }

    function appendMessage(role, text) {
        const row = document.createElement('div');
        row.className = `ai-helper-message ${role}`;

        const bubble = document.createElement('div');
        bubble.className = 'ai-helper-bubble';
        bubble.textContent = text;
        row.appendChild(bubble);

        if (role === 'assistant' && typeof window.speakText === 'function') {
            const readButton = document.createElement('button');
            readButton.type = 'button';
            readButton.className = 'ai-helper-read-aloud';
            readButton.innerHTML = '<i class="bi bi-volume-up-fill" aria-hidden="true"></i> Read Aloud';
            readButton.addEventListener('click', () => window.speakText(text, readButton));
            row.appendChild(readButton);
        }

        messages.appendChild(row);
        messages.scrollTop = messages.scrollHeight;
    }

    toggle.addEventListener('click', () => setOpen(!drawer.classList.contains('is-open')));
    closeButton.addEventListener('click', () => setOpen(false));
    backdrop.addEventListener('click', () => setOpen(false));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && drawer.classList.contains('is-open')) {
            setOpen(false);
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (form.getAttribute('aria-busy') === 'true') return;

        const prompt = input.value.trim();
        if (!prompt) return;

        input.value = '';
        appendMessage('user', prompt);
        submitButton.disabled = true;
        input.disabled = true;
        form.setAttribute('aria-busy', 'true');
        loading.hidden = false;

        try {
            const response = await fetch(root.dataset.endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({
                    prompt,
                    history: conversation.slice(-10),
                }),
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(data.reply || data.message || `The Study Helper request failed (${response.status}).`);
            }
            if (typeof data.reply !== 'string' || data.reply.trim() === '') {
                throw new Error('The Study Helper returned an empty answer. Please try again.');
            }

            appendMessage('assistant', data.reply);
            conversation.push(
                { role: 'user', content: prompt },
                { role: 'assistant', content: data.reply }
            );
        } catch (error) {
            if (!input.value.trim()) input.value = prompt;
            const message = error instanceof TypeError
                ? 'The Study Helper could not connect. Check your connection and try again; your question is still in the input.'
                : (error instanceof Error
                    ? error.message
                    : 'The Study Helper could not respond. Please try again.');
            appendMessage('assistant', message);
            console.error('Study Helper request failed.', error);
        } finally {
            loading.hidden = true;
            submitButton.disabled = false;
            input.disabled = false;
            form.removeAttribute('aria-busy');
        }
    });
});
