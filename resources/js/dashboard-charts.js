import {
    BarController, BarElement, CategoryScale, Chart, LinearScale,
    LineController, LineElement, PointElement, Tooltip,
} from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, LineController, LineElement, PointElement, Tooltip);

const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0, maximumFractionDigits: 2 });
const compactRupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', notation: 'compact' });
const count = new Intl.NumberFormat('id-ID');
const brand = getComputedStyle(document.documentElement).getPropertyValue('--color-brand').trim();
Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;

document.querySelectorAll('[data-dashboard-chart-plot]').forEach((plot) => {
    const currency = plot.dataset.dashboardChartCurrency === 'true';
    const labels = JSON.parse(plot.dataset.dashboardChartLabels);
    const values = JSON.parse(plot.dataset.dashboardChartValues);
    const formatValue = (value) => currency ? rupiah.format(value) : count.format(value);
    const type = plot.dataset.dashboardChartPlot;
    const isLine = type === 'line';
    plot.hidden = false;

    new Chart(plot.querySelector('canvas'), {
        type,
        data: {
            labels,
            datasets: [{
                data: currency ? values.map(value => value / 100) : values,
                borderColor: brand,
                backgroundColor: '#94d2bd',
                ...(isLine ? { borderWidth: 2, pointRadius: labels.length > 14 ? 0 : 3, pointHoverRadius: 5 } : { borderRadius: 4, maxBarThickness: 40 }),
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: reducedMotion ? false : { duration: 220 },
            interaction: { intersect: false, mode: 'index', axis: 'x' },
            plugins: { tooltip: { callbacks: { label: (context) => formatValue(context.parsed.y) } } },
            scales: {
                x: { grid: { display: false }, ticks: { maxRotation: 0, maxTicksLimit: 7 } },
                y: {
                    beginAtZero: true,
                    grid: { color: '#e7eeeb' },
                    ticks: { precision: currency ? 2 : 0, callback: (value) => currency ? compactRupiah.format(value) : count.format(value) },
                },
            },
        },
    });
});
