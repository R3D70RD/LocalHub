import Chart from 'chart.js/auto';

const canvas = document.getElementById('publicationsChart');

if (canvas) {
    const labels = JSON.parse(canvas.dataset.labels || '[]');
    const values = JSON.parse(canvas.dataset.values || '[]');

    const lireCouleurs = () => {
        const styles = getComputedStyle(document.documentElement);

        return {
            accent: styles.getPropertyValue('--lh-accent').trim() || '#c2410c',
            accentSoft: styles.getPropertyValue('--lh-accent-soft').trim() || 'rgba(194, 65, 12, 0.15)',
            border: styles.getPropertyValue('--lh-border').trim() || '#e2e8f0',
            muted: styles.getPropertyValue('--lh-muted').trim() || '#475569',
        };
    };

    let couleurs = lireCouleurs();

    const chart = new Chart(canvas, {
        type: 'line',
        data: {
            labels,
            datasets: [{
                label: 'Publications',
                data: values,
                borderColor: couleurs.accent,
                backgroundColor: couleurs.accentSoft,
                fill: true,
                tension: 0.3,
                pointBackgroundColor: couleurs.accent,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: {
                    grid: { color: couleurs.border },
                    ticks: { color: couleurs.muted },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: couleurs.border },
                    ticks: { precision: 0, color: couleurs.muted },
                },
            },
        },
    });

    document.addEventListener('lh:themechange', () => {
        couleurs = lireCouleurs();
        chart.data.datasets[0].borderColor = couleurs.accent;
        chart.data.datasets[0].backgroundColor = couleurs.accentSoft;
        chart.data.datasets[0].pointBackgroundColor = couleurs.accent;
        chart.options.scales.x.grid.color = couleurs.border;
        chart.options.scales.x.ticks.color = couleurs.muted;
        chart.options.scales.y.grid.color = couleurs.border;
        chart.options.scales.y.ticks.color = couleurs.muted;
        chart.update();
    });
}
