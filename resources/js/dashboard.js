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

// Categorical slots 1-4 in fixed order, Brightstar blue first, checked with a colour-blindness
// validator (worst adjacent pair ΔE 11.8). Colour follows the interaction type, never its rank,
// and matches the interaction badges on every page.
const SERIES = { call: '#1b75bc', email: '#f47230', meeting: '#00b894', whatsapp: '#f2a600' };
const SINGLE = '#1b75bc'; // one series -> one hue (Brightstar blue)

// Text, grid and background come from the theme's CSS variables (resources/css/app.css),
// so the charts always match the page.
const token = (name) => `rgb(${getComputedStyle(document.documentElement).getPropertyValue(`--${name}`).trim()})`;
const TEXT = token('ink');
const MUTED = token('muted');
const GRID = token('line');
const SURFACE = token('surface');

Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
Chart.defaults.color = MUTED;

export async function loadDashboardCharts(root) {
    const status = root.querySelector('[data-chart-status]');

    try {
        const response = await fetch(root.dataset.url, { headers: { Accept: 'application/json' } });
        if (!response.ok) {
            throw new Error(`Server answered ${response.status}`);
        }
        const data = await response.json();

        drawInteractions(root.querySelector('#chart-interactions'), data.interactionsPerWeek);
        drawPriorities(root.querySelector('#chart-priorities'), data.activeTicketsByPriority);
        fillTable(root.querySelector('#table-interactions'), ['Week', ...data.interactionsPerWeek.series.map((s) => s.label)],
            data.interactionsPerWeek.labels.map((week, i) => [week, ...data.interactionsPerWeek.series.map((s) => s.data[i])]));
        fillTable(root.querySelector('#table-priorities'), ['Priority', 'Active tickets'],
            data.activeTicketsByPriority.labels.map((label, i) => [label, data.activeTicketsByPriority.data[i]]));

        status.remove();
    } catch (error) {
        // The rest of the dashboard still works; only the charts are missing.
        status.textContent = 'Charts could not be loaded. Refresh the page to try again.';
        status.classList.add('text-red-700');
        console.error('Dashboard charts:', error);
    }
}

function drawInteractions(canvas, { labels, series }) {
    new Chart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: series.map((s, index) => ({
                label: s.label,
                data: s.data,
                backgroundColor: SERIES[s.key],
                borderColor: SURFACE,   // 2px surface gap between stacked segments
                borderWidth: { top: 2 },
                borderSkipped: 'bottom',
                // round only the top of the stack
                borderRadius: index === series.length - 1 ? { topLeft: 4, topRight: 4 } : 0,
                maxBarThickness: 28,
            })),
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false }, // hover anywhere in a column
            scales: {
                x: { stacked: true, grid: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 12 } },
                y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: GRID }, border: { display: false } },
            },
            plugins: {
                legend: { position: 'top', align: 'start', labels: { color: TEXT, boxWidth: 10, boxHeight: 10, useBorderRadius: true, borderRadius: 2 } },
                tooltip: {
                    callbacks: {
                        title: (items) => `Week of ${items[0].label}`,
                        footer: (items) => `Total: ${items.reduce((sum, item) => sum + item.parsed.y, 0)}`,
                    },
                },
            },
        },
    });
}

/** Small plugin: writes each bar's value just past its end (direct labels, one series). */
const valueLabels = {
    id: 'valueLabels',
    afterDatasetsDraw(chart) {
        const { ctx } = chart;
        ctx.save();
        ctx.fillStyle = TEXT;
        ctx.font = '600 12px Figtree, ui-sans-serif, system-ui, sans-serif';
        ctx.textBaseline = 'middle';
        chart.getDatasetMeta(0).data.forEach((bar, i) => {
            ctx.fillText(String(chart.data.datasets[0].data[i]), bar.x + 6, bar.y);
        });
        ctx.restore();
    },
};

function drawPriorities(canvas, { labels, data }) {
    new Chart(canvas, {
        type: 'bar',
        data: { labels, datasets: [{ label: 'Active tickets', data, backgroundColor: SINGLE, borderRadius: 4, borderSkipped: 'start', maxBarThickness: 26 }] },
        plugins: [valueLabels],
        options: {
            indexAxis: 'y', // horizontal bars: category names are easy to read
            responsive: true,
            maintainAspectRatio: false,
            layout: { padding: { right: 28 } },
            scales: {
                x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: GRID }, border: { display: false } },
                y: { grid: { display: false }, ticks: { color: TEXT } },
            },
            plugins: { legend: { display: false } }, // one series: the card title names it
        },
    });
}

/** The same numbers as an HTML table, for screen readers and anyone who prefers numbers. */
function fillTable(table, headings, rows) {
    const esc = (v) => String(v).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
    table.innerHTML =
        `<thead><tr>${headings.map((h) => `<th scope="col" class="px-2 py-1 text-left font-medium">${esc(h)}</th>`).join('')}</tr></thead>` +
        `<tbody>${rows.map((r) => `<tr>${r.map((c) => `<td class="px-2 py-1">${esc(c)}</td>`).join('')}</tr>`).join('')}</tbody>`;
}
