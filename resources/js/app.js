import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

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
