import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    LinearScale,
    Tooltip,
} from 'chart.js';

Chart.register(
    BarController,
    BarElement,
    DoughnutController,
    ArcElement,
    CategoryScale,
    LinearScale,
    Tooltip
);

const LIGHT_DEFAULTS = {
    barTrack: '#cfc8be',
    barTrackHover: '#9e9589',
    barActive: '#4a4640',
    donutColors: ['#4a4640', '#7c7469', '#b0a79b', '#d7d1c7'],
    tickColor: '#6d665e',
    activeTickColor: '#4a4640',
    gridColor: 'rgba(158, 149, 137, 0.25)',
    tooltipBg: '#2b2723',
    tooltipFg: '#f8f7f4',
    tooltipBorder: 'rgba(158, 149, 137, 0.35)',
    emptyTrack: '#e3ddd4',
};

const DARK_DEFAULTS = {
    barTrack: 'rgba(232, 223, 255, 0.28)',
    barTrackHover: 'rgba(232, 223, 255, 0.45)',
    barActive: '#FF6EB4',
    donutColors: ['#966DFF', '#FF6EB4', '#38BDF8', '#E8DFFF'],
    tickColor: '#D2C6F7',
    activeTickColor: '#FF78BE',
    gridColor: 'rgba(232, 223, 255, 0.14)',
    tooltipBg: '#14033E',
    tooltipFg: '#E8DFFF',
    tooltipBorder: 'rgba(150, 109, 255, 0.45)',
    emptyTrack: 'rgba(232, 223, 255, 0.16)',
};

function readCssColor(style, name, fallback) {
    if (!style) return fallback;
    const raw = style.getPropertyValue(name)?.trim();
    if (!raw || raw.includes('var(') || raw.includes('color-mix(')) {
        return fallback;
    }
    return raw;
}

/**
 * Resolve concrete Canvas-safe palette colors from workspace CSS custom properties.
 */
export function resolveDashboardChartPalette(containerEl, isDark) {
    const base = isDark ? DARK_DEFAULTS : LIGHT_DEFAULTS;
    const style =
        typeof window !== 'undefined' && containerEl
            ? window.getComputedStyle(containerEl)
            : null;

    return {
        ...base,
        barTrack: readCssColor(style, '--color-chart-track', base.barTrack),
        barActive: readCssColor(style, '--color-chart-active', base.barActive),
        donutColors: [
            readCssColor(style, '--color-chart-1', base.donutColors[0]),
            readCssColor(style, '--color-chart-2', base.donutColors[1]),
            readCssColor(style, '--color-chart-3', base.donutColors[2]),
            readCssColor(style, '--color-chart-4', base.donutColors[3]),
        ],
    };
}

function buildTooltipOptions(palette, labelCallback) {
    return {
        backgroundColor: palette.tooltipBg,
        titleColor: palette.tooltipFg,
        bodyColor: palette.tooltipFg,
        borderColor: palette.tooltipBorder,
        borderWidth: 1,
        padding: 10,
        cornerRadius: 10,
        displayColors: false,
        callbacks: {
            label: labelCallback,
        },
    };
}

/**
 * Build Chart.js configuration for the Shipment Status bar chart.
 */
export function buildStatusBarConfig({ labels, counts, activeIndex, palette, reducedMotion }) {
    const backgroundColor = counts.map((_, idx) =>
        idx === activeIndex ? palette.barActive : palette.barTrack
    );
    const hoverBackgroundColor = counts.map((_, idx) =>
        idx === activeIndex ? palette.barActive : palette.barTrackHover
    );

    return {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    data: counts,
                    backgroundColor,
                    hoverBackgroundColor,
                    borderRadius: { topLeft: 10, topRight: 10, bottomLeft: 0, bottomRight: 0 },
                    borderSkipped: 'bottom',
                    maxBarThickness: 46,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: reducedMotion ? false : { duration: 600, easing: 'easeOutQuart' },
            plugins: {
                legend: { display: false },
                tooltip: buildTooltipOptions(palette, (ctx) => `${ctx.parsed.y} kargo`),
            },
            scales: {
                x: {
                    grid: { display: false },
                    border: { color: palette.gridColor },
                    ticks: {
                        color: (ctx) =>
                            ctx.index === activeIndex ? palette.activeTickColor : palette.tickColor,
                        font: (ctx) => ({
                            size: 11,
                            weight: ctx.index === activeIndex ? 600 : 500,
                        }),
                    },
                },
                y: {
                    beginAtZero: true,
                    border: { display: false },
                    grid: { color: palette.gridColor },
                    ticks: {
                        precision: 0,
                        maxTicksLimit: 5,
                        color: palette.tickColor,
                        font: { size: 10, family: 'ui-monospace, SFMono-Regular, monospace' },
                    },
                },
            },
        },
    };
}

/**
 * Build Chart.js configuration for the Carrier Allocation doughnut chart.
 */
export function buildCarrierDonutConfig({ items, palette, reducedMotion }) {
    const hasItems = items.length > 0;
    const tooltip = buildTooltipOptions(palette, (ctx) => `${ctx.label}: ${ctx.parsed} kargo`);
    tooltip.enabled = hasItems;

    return {
        type: 'doughnut',
        data: {
            labels: hasItems ? items.map((item) => item.name) : ['Empty'],
            datasets: [
                {
                    data: hasItems ? items.map((item) => item.count) : [1],
                    backgroundColor: hasItems
                        ? items.map((_, idx) => palette.donutColors[idx % palette.donutColors.length])
                        : [palette.emptyTrack],
                    borderWidth: 0,
                    hoverOffset: hasItems ? 6 : 0,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '72%',
            animation: reducedMotion ? false : { duration: 650, easing: 'easeOutQuart' },
            plugins: {
                legend: { display: false },
                tooltip,
            },
        },
    };
}

/**
 * Instantiate a Chart.js instance bound to a canvas element.
 */
export function createChart(canvas, config) {
    return new Chart(canvas, config);
}
