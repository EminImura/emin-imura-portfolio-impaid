(function () {
    'use strict';

    function openLightbox(url, trigger) {
        var lb = document.getElementById('lightbox');
        var stage = document.getElementById('lightboxStage');
        if (!lb || !stage) { return; }
        stage.innerHTML = '';
        var el;
        if (/\.pdf$/i.test(url)) {
            el = document.createElement('iframe');
            el.src = url;
            el.setAttribute('title', 'Receipt PDF');
        } else {
            el = document.createElement('img');
            el.src = url;
            el.alt = 'Receipt';
        }
        stage.appendChild(el);
        lb.hidden = false;
        document.body.classList.add('has-lightbox');
        var closeBtn = lb.querySelector('.lightbox-close');
        closeBtn.focus();
        lb._close = function () {
            lb.hidden = true;
            document.body.classList.remove('has-lightbox');
            stage.innerHTML = '';
            if (trigger) { trigger.focus(); }
        };
    }

    document.addEventListener('DOMContentLoaded', function () {
        var lb = document.getElementById('lightbox');
        if (lb) {
            lb.addEventListener('click', function (e) {
                if (e.target.classList.contains('lightbox-backdrop') && lb._close) { lb._close(); }
            });
            var closeBtn = lb.querySelector('.lightbox-close');
            if (closeBtn) {
                closeBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    if (lb._close) { lb._close(); }
                });
            }
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !lb.hidden && lb._close) { lb._close(); }
            });
        }
        document.querySelectorAll('.js-receipt').forEach(function (link) {
            link.addEventListener('click', function (e) {
                e.preventDefault();
                openLightbox(link.dataset.src || link.href, link);
            });
        });
    });

    document.addEventListener('DOMContentLoaded', function () {
        if (!window.finChartData || typeof Chart === 'undefined') {
            return;
        }

        var dark = document.documentElement.getAttribute('data-theme') === 'dark';
        var tickColor = dark ? '#8B93A1' : '#626978';
        var gridColor = dark ? 'rgba(255,255,255,0.08)' : 'rgba(22,24,29,0.08)';
        var sliceBorder = dark ? '#16191E' : '#FFFFFF';
        var mono = "'JetBrains Mono', 'Segoe UI Symbol', 'DejaVu Sans Mono', monospace";

        var d = window.finChartData;

        if (d.trend && d.trend.labels.length && document.getElementById('finTrendChart')) {
            new Chart(document.getElementById('finTrendChart'), {
                type: 'bar',
                data: {
                    labels: d.trend.labels,
                    datasets: [
                        {
                            label: 'Income',
                            data: d.trend.income,
                            backgroundColor: dark ? '#7CA3FF' : '#1F56F2',
                            borderRadius: 4
                        },
                        {
                            label: 'Expense',
                            data: d.trend.expense,
                            backgroundColor: dark ? '#FF6B5E' : '#C73427',
                            borderRadius: 4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            labels: { font: { family: mono, size: 11 }, color: tickColor, boxWidth: 12 }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { font: { family: mono, size: 10 }, color: tickColor }
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: gridColor },
                            ticks: {
                                font: { family: mono, size: 10 },
                                color: tickColor,
                                callback: function (value) { return '\u20B1' + value; }
                            }
                        }
                    }
                }
            });
        }

        if (d.byCategory && d.byCategory.total > 0 && document.getElementById('finCategoryChart')) {
            new Chart(document.getElementById('finCategoryChart'), {
                type: 'doughnut',
                data: {
                    labels: d.byCategory.labels,
                    datasets: [{
                        data: d.byCategory.data,
                        backgroundColor: d.byCategory.colors,
                        borderColor: sliceBorder,
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: { font: { family: mono, size: 11 }, color: tickColor, boxWidth: 12 }
                        }
                    }
                }
            });
        }
    });
})();