/**
 * EFindIt - Dashboard Charts
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize charts if data exists
    if (typeof window.dashboardData !== 'undefined') {
        initMonthlyChart();
        initStatusChart();
    }

    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Period buttons for monthly chart
    document.querySelectorAll('[data-period]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.querySelectorAll('[data-period]').forEach(function(b) {
                b.classList.remove('active');
            });
            this.classList.add('active');
            // Could fetch new data here via AJAX
        });
    });

    // Export reports function
    window.exportReports = function() {
        var search = document.querySelector('input[name="q"]')?.value || '';
        var dateFrom = document.querySelector('input[name="date_from"]')?.value || '';
        var dateTo = document.querySelector('input[name="date_to"]')?.value || '';
        
        var url = window.APP_URL + '/api/reports.php?' + new URLSearchParams({
            q: search,
            date_from: dateFrom,
            date_to: dateTo,
            per_page: 1000
        });
        
        window.open(url, '_blank');
    };
});

function initMonthlyChart() {
    var ctx = document.getElementById('monthlyChart');
    if (!ctx) return;

    var data = window.dashboardData.monthly;
    if (!data || !data.labels || !data.data || data.labels.length === 0 || data.data.length === 0) return;

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [{
                label: 'Reports',
                data: data.data,
                backgroundColor: 'rgba(7, 91, 255, 0.8)',
                borderColor: '#075BFF',
                borderWidth: 1,
                borderRadius: 6,
                borderSkipped: false,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: '#1e293b',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    padding: 12,
                    cornerRadius: 8
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0,0,0,0.05)'
                    },
                    ticks: {
                        stepSize: 1
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
}

function initStatusChart() {
    var ctx = document.getElementById('statusChart');
    if (!ctx) return;

    var data = window.dashboardData.status;
    if (!data || !data.labels || !data.data || data.labels.length === 0 || data.data.length === 0) return;

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: data.labels,
            datasets: [{
                data: data.data,
                backgroundColor: data.colors || ['#10b981', '#f59e0b', '#E52430', '#6b7280'],
                borderWidth: 0,
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 20,
                        usePointStyle: true,
                        font: {
                            size: 12
                        }
                    }
                },
                tooltip: {
                    backgroundColor: '#1e293b',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    padding: 12,
                    cornerRadius: 8,
                    callbacks: {
                        label: function(context) {
                            var total = context.dataset.data.reduce(function(a, b) { return a + b; }, 0);
                            var percentage = ((context.raw / total) * 100).toFixed(1);
                            return context.label + ': ' + context.raw + ' (' + percentage + '%)';
                        }
                    }
                }
            }
        }
    });
}

// Auto-refresh dashboard stats every 60 seconds
setInterval(function() {
    fetch(window.APP_URL + '/api/stats.php')
        .then(function(response) { return response.json(); })
        .then(function(data) {
            // Update stat cards if needed
            console.log('Stats updated:', data);
        })
        .catch(function(err) { console.error('Stats refresh failed:', err); });
}, 60000);