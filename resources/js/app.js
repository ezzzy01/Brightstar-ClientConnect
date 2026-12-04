import Alpine from 'alpinejs';
import { initTheme } from './theme';
import { initConfirm } from './confirm';
import { initBackLinks } from './back';

window.Alpine = Alpine;

initTheme(Alpine); // light / dark / auto switch in the top bar
Alpine.start();
initConfirm(); // "Are you sure?" for forms with data-confirm (deleting a customer, ticket, interaction, user)
initBackLinks(); // "← Back to …" returns through history, keeping the scroll position

// "/" jumps to the search box in the top bar (as on GitHub), unless you're typing somewhere.
document.addEventListener('keydown', (event) => {
    if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) {
        return;
    }
    const target = event.target;
    if (target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)) {
        return;
    }
    const search = document.querySelector('[data-search-shortcut]');
    if (search) {
        event.preventDefault();
        search.focus();
        search.select();
    }
});

// Filter forms with data-auto-submit (the ticket, interaction and customer lists): choosing in a list
// applies it straight away, so nobody is left wondering why nothing changed. Typed searches still
// use the Search button (or Enter); without JavaScript the button does everything.
document.addEventListener('change', (event) => {
    const form = event.target.closest('form[data-auto-submit]');
    if (form && event.target.tagName === 'SELECT') {
        form.requestSubmit();
    }
});

// Load the chart code only on pages that have charts. import() is itself async:
// Vite puts dashboard.js + Chart.js in a separate file that other pages never download.
const charts = document.querySelector('[data-dashboard-charts]');
if (charts) {
    import('./dashboard').then(({ loadDashboardCharts }) => loadDashboardCharts(charts));
}

// AI buttons (customer page, ticket form): same idea, loaded only where they appear.
const summary = document.querySelector('[data-ai-summary]');
const priority = document.querySelector('[data-ai-priority]');
if (summary || priority) {
    import('./ai').then((ai) => {
        if (summary) ai.initCustomerSummary(summary);
        if (priority) ai.initPrioritySuggestion(priority);
    });
}
