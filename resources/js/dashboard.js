/**
 * Dashboard charts. Loaded only on the dashboard (see app.js), as a separate file.
 *
 * Async: the page is already visible when this runs. fetch() asks the server for
 * the chart data and returns a Promise; `await` waits for it WITHOUT freezing the
 * page, so the user can scroll and click while the charts load.
 */
import { BarController, BarElement, CategoryScale, Chart, Legend, LinearScale, Tooltip } from 'chart.js';

// Only the Chart.js parts we use are bundled (smaller download).
Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip, Legend);

// Interaction types: categorical slots 1-4 in fixed order, Brightstar blue first. Each mode has
// its own steps, checked with a colour-blindness validator against that mode's card colour:
//   light: worst adjacent pair ΔE 11.8 (legend + table view cover the < 3:1 contrast slots)
//   dark:  worst adjacent pair ΔE 11.1, every slot >= 3:1 on #17181a
// Colour follows the interaction type, never its rank, and matches the badges on every page.
//
// Ticket priorities: the same red / amber / grey as the priority badges, because priority means
// urgency. Same validator, every pair compared (stacked segments touch each other):
//   light: worst pair ΔE 11.9 colour-blind, 19.7 normal vision; amber is under 3:1 on white,
//          so the legend, the bar totals and the table view carry the numbers
//   dark:  worst pair ΔE 9.3 colour-blind, 19.7 normal vision; every segment >= 3:1 on #17181a
const PALETTES = {
    light: {
        types: { call: '#1b75bc', email: '#f47230', meeting: '#00b894', whatsapp: '#f2a600' },
        priorities: { high: '#da3f3f', medium: '#e89d00', low: '#8b929a' },
    },
    dark: {
        types: { call: '#4a9be0', email: '#e76624', meeting: '#00a888', whatsapp: '#d28e05' },
        priorities: { high: '#e5534b', medium: '#fbb315', low: '#7b828a' },
    },
};

// Dark when <html> has the "dark" class: from the switch in the top bar, or the computer on "auto".
const isDark = () => document.documentElement.classList.contains('dark');

// Text, grid and card colours come from the theme's CSS variables (resources/css/app.css),
// so the charts always match the page, in light and dark.
function readTheme() {
    const css = getComputedStyle(document.documentElement);
    const token = (name) => `rgb(${css.getPropertyValue(`--${name}`).trim()})`;
    return { ...PALETTES[isDark() ? 'dark' : 'light'], text: token('ink'), muted: token('muted'), grid: token('line'), surface: token('surface') };
}

let theme = readTheme();
const drawn = []; // [{ chart, redraw }] so the charts can be redrawn when the mode changes

// Switching between light and dark (the top-bar switch, or the computer on "auto") redraws the
// charts in the new colours. resources/js/theme.js sends the event.
document.addEventListener('themechange', () => {
    theme = readTheme();
    drawn.splice(0).forEach(({ chart, redraw }) => { chart.destroy(); redraw(); });
});

Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;

export async function loadDashboardCharts(root) {
    const status = root.querySelector('[data-chart-status]');

    try {
        // Wait for the data and for the Inter font together: a canvas draws its text once, so drawing
        // before the font has loaded would leave the labels in the fallback font.
        const [response] = await Promise.all([
            fetch(root.dataset.url, { headers: { Accept: 'application/json' } }),
            document.fonts.ready,
        ]);
        if (!response.ok) {
            throw new Error(`Server answered ${response.status}`);
        }
        const data = await response.json();
        const weekly = data.interactionsPerWeek;
        const byStatus = data.activeTicketsByStatus;

        drawInteractions(root.querySelector('#chart-interactions'), weekly);
        drawStatuses(root.querySelector('#chart-statuses'), byStatus);
        fillTable(root.querySelector('#table-interactions'), ['Week', ...weekly.series.map((s) => s.label)],
            weekly.labels.map((week, i) => [week, ...weekly.series.map((s) => s.data[i])]));
        fillTable(root.querySelector('#table-statuses'), ['Status', ...byStatus.series.map((s) => s.label), 'Total'],
            byStatus.labels.map((label, i) => {
                const counts = byStatus.series.map((s) => s.data[i]);
                return [label, ...counts, counts.reduce((sum, n) => sum + n, 0)];
            }));

        status.remove();
    } catch (error) {
        // The rest of the dashboard still works; only the charts are missing.
        status.textContent = 'Charts could not be loaded. Refresh the page to try again.';
        status.classList.add('text-bad');
        console.error('Dashboard charts:', error);
    }
}

function drawInteractions(canvas, data) {
    const { labels, series } = data;
    Chart.defaults.color = theme.muted;
    const chart = new Chart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: series.map((s) => ({
                label: s.label,
                data: s.data,
                backgroundColor: theme.types[s.key],
                borderColor: theme.surface,   // 2px surface gap between stacked segments
                borderWidth: { top: 2 },
                borderSkipped: 'bottom',
                borderRadius: 4,              // stacked: Chart.js rounds only the top of each column
                maxBarThickness: 28,
            })),
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false }, // hover anywhere in a column
            scales: {
                x: { stacked: true, grid: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 12 } },
                y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: theme.grid }, border: { display: false } },
            },
            plugins: {
                legend: { position: 'top', align: 'start', labels: { color: theme.text, boxWidth: 10, boxHeight: 10, useBorderRadius: true, borderRadius: 2 } },
                tooltip: {
                    callbacks: {
                        title: (items) => `Week of ${items[0].label}`,
                        footer: (items) => `Total: ${items.reduce((sum, item) => sum + item.parsed.y, 0)}`,
                    },
                },
            },
        },
    });
    drawn.push({ chart, redraw: () => drawInteractions(canvas, data) });
}

/** Small plugin: writes each bar's total just past the end of its stack (shown series only). */
const stackTotals = {
    id: 'stackTotals',
    afterDatasetsDraw(chart) {
        const { ctx, scales } = chart;
        ctx.save();
        ctx.fillStyle = theme.text;
        ctx.font = `600 12px ${Chart.defaults.font.family}`;
        ctx.textBaseline = 'middle';
        chart.data.labels.forEach((_, i) => {
            const total = chart.data.datasets.reduce((sum, d, di) => sum + (chart.isDatasetVisible(di) ? d.data[i] : 0), 0);
            ctx.fillText(String(total), scales.x.getPixelForValue(total) + 6, scales.y.getPixelForValue(i));
        });
        ctx.restore();
    },
};

// One bar per active status (Open, In progress), split High / Medium / Low.
function drawStatuses(canvas, input) {
    const { labels, series } = input;
    Chart.defaults.color = theme.muted;
    const chart = new Chart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: series.map((s) => ({
                label: s.label,
                data: s.data,
                backgroundColor: theme.priorities[s.key],
                borderColor: theme.surface,   // 2px surface gap between segments
                borderWidth: { right: 2 },
                borderSkipped: 'start',
                borderRadius: 4,              // stacked: Chart.js rounds only the end of each bar
                maxBarThickness: 34,
            })),
        },
        plugins: [stackTotals],
        options: {
            indexAxis: 'y', // horizontal bars: status names are easy to read
            responsive: true,
            maintainAspectRatio: false,
            layout: { padding: { right: 28 } },
            interaction: { mode: 'index', axis: 'y', intersect: false }, // hover anywhere on a bar's row
            scales: {
                x: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: theme.grid }, border: { display: false } },
                y: { stacked: true, grid: { display: false }, ticks: { color: theme.text } },
            },
            plugins: {
                legend: { position: 'top', align: 'start', labels: { color: theme.text, boxWidth: 10, boxHeight: 10, useBorderRadius: true, borderRadius: 2 } },
                tooltip: { callbacks: { footer: (items) => `Total: ${items.reduce((sum, item) => sum + item.parsed.x, 0)}` } },
            },
        },
    });
    drawn.push({ chart, redraw: () => drawStatuses(canvas, input) });
}

/**
 * The same numbers as an HTML table, for screen readers and anyone who prefers numbers.
 * Built with createElement + textContent (never innerHTML), so no value can become HTML.
 */
function fillTable(table, headings, rows) {
    const row = (cells, tag) => {
        const tr = document.createElement('tr');
        cells.forEach((value) => {
            const cell = document.createElement(tag);
            cell.className = tag === 'th' ? 'px-2 py-1 text-left font-medium' : 'px-2 py-1';
            if (tag === 'th') {
                cell.scope = 'col';
            }
            cell.textContent = String(value);
            tr.append(cell);
        });
        return tr;
    };
    const head = document.createElement('thead');
    head.append(row(headings, 'th'));
    const body = document.createElement('tbody');
    rows.forEach((r) => body.append(row(r, 'td')));
    table.replaceChildren(head, body);
}
