import Chart from 'chart.js/auto';

let variantKey = 0;

window.productForm = (initialVariants, defaultThreshold = 5) => ({
    variants: initialVariants.map((variant) => ({ ...variant, _key: ++variantKey })),
    addVariant() {
        this.variants.push({
            _key: ++variantKey,
            id: null,
            size_id: '',
            colour_id: '',
            sku: '',
            price: '',
            low_stock_threshold: defaultThreshold,
            initial_stock: 0,
            is_active: true,
        });
    },
    removeVariant(index) {
        if (this.variants.length === 1) {
            return;
        }

        this.variants.splice(index, 1);
    },
});

document.querySelectorAll('[data-admin-line-chart]').forEach((canvas) => {
    const encoded = canvas.dataset.adminLineChart;

    if (!encoded) {
        return;
    }

    const rows = JSON.parse(atob(encoded));

    new Chart(canvas, {
        type: 'line',
        data: {
            labels: rows.map((row) => row.label),
            datasets: [{
                label: 'Stock movement',
                data: rows.map((row) => row.value),
                borderColor: '#A85C68',
                backgroundColor: 'rgba(168, 92, 104, 0.12)',
                borderWidth: 2,
                pointRadius: 0,
                pointHoverRadius: 4,
                fill: true,
                tension: 0.35,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { maxTicksLimit: 7, color: '#8a857c', font: { size: 10 } },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(21, 21, 21, 0.06)' },
                    ticks: { precision: 0, color: '#8a857c', font: { size: 10 } },
                },
            },
        },
    });
});
