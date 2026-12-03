/**
 * Buttons that ask the local AI model, without reloading the page.
 * The server endpoints are in AiController; answers are inserted with textContent
 * (never innerHTML), so text from the model can't inject HTML into the page.
 */
const csrf = () => document.querySelector('meta[name="csrf-token"]').content;

async function postJson(url, body = {}) {
    const response = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify(body),
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        const message = response.status === 429
            ? 'Too many AI requests. Wait a minute and try again.'
            : data.message ?? (data.errors ? Object.values(data.errors).flat().join(' ') : 'The AI request failed.');
        throw new Error(message);
    }
    return data;
}

function busy(button, isBusy, label) {
    button.disabled = isBusy;
    button.setAttribute('aria-busy', isBusy ? 'true' : 'false');
    button.textContent = isBusy ? 'Thinking…' : label;
}

/** Customer page: "Summarise with AI" */
export function initCustomerSummary(root) {
    const button = root.querySelector('button');
    const label = button.textContent;
    const out = root.querySelector('[data-ai-output]');
    const error = root.querySelector('[data-ai-error]');

    button.addEventListener('click', async () => {
        busy(button, true, label);
        error.textContent = '';
        try {
            const data = await postJson(root.dataset.url);
            out.querySelector('[data-field="summary"]').textContent = data.summary;
            out.querySelector('[data-field="next_step"]').textContent = data.next_step;
            const mood = out.querySelector('[data-field="sentiment"]');
            mood.textContent = { positive: 'Positive', neutral: 'Neutral', negative: 'Unhappy' }[data.sentiment];
            mood.className = 'rounded-full px-2 py-0.5 text-xs font-medium ' +
                { positive: 'bg-emerald-50 text-emerald-700', neutral: 'bg-gray-100 text-gray-700', negative: 'bg-red-50 text-red-700' }[data.sentiment];
            out.hidden = false;
            busy(button, false, 'Refresh summary');
        } catch (e) {
            error.textContent = e.message;
            busy(button, false, label);
        }
    });
}

/** Ticket form: "Suggest with AI" fills the priority select; the person can still change it. */
export function initPrioritySuggestion(root) {
    const button = root.querySelector('button');
    const label = button.textContent;
    const note = root.querySelector('[data-ai-note]');
    const form = root.closest('form');

    button.addEventListener('click', async () => {
        const title = form.querySelector('#title').value.trim();
        const description = form.querySelector('#description').value.trim();
        if (!title || description.length < 10) {
            note.textContent = 'Write a title and a description first.';
            return;
        }
        busy(button, true, label);
        note.textContent = '';
        try {
            const data = await postJson(root.dataset.url, { title, description });
            form.querySelector('#priority').value = data.priority;
            note.textContent = `AI suggests ${data.label}: ${data.reason} You can change it.`;
            if (data.warning) {
                const warn = document.createElement('strong');
                warn.className = 'mt-1 block text-amber-800';
                warn.textContent = `⚠ ${data.warning}`;
                note.append(warn);
            }
        } catch (e) {
            note.textContent = e.message;
        } finally {
            busy(button, false, label);
        }
    });
}
