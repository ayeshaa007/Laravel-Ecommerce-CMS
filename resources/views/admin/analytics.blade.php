@extends('layouts.adminLayout')

@section('content')
<div class="analytics-container">
    <div class="analytics-header">
        <h1>Analytics &amp; KPI Dashboard</h1>
        <p class="subtitle">Revenue, orders, and fulfillment metrics</p>
    </div>

    <!-- Date Range Selector -->
    <div class="date-range-selector">
        <div class="preset-buttons">
            <form method="GET" action="{{ route('analytics.index') }}" class="inline-form">
                <button type="submit" name="preset" value="today" class="btn-preset {{ $preset === 'today' ? 'active' : '' }}">
                    Today
                </button>
            </form>
            <form method="GET" action="{{ route('analytics.index') }}" class="inline-form">
                <button type="submit" name="preset" value="7d" class="btn-preset {{ $preset === '7d' ? 'active' : '' }}">
                    Last 7 Days
                </button>
            </form>
            <form method="GET" action="{{ route('analytics.index') }}" class="inline-form">
                <button type="submit" name="preset" value="30d" class="btn-preset {{ $preset === '30d' ? 'active' : '' }}">
                    Last 30 Days
                </button>
            </form>
        </div>

        @if ($preset === 'custom')
        <div class="custom-range-active">
            <strong>Custom Range:</strong>
            {{ $from->format('M d, Y') }} &mdash; {{ $to->format('M d, Y') }}
        </div>
        @endif
    </div>

    <!-- KPI Cards -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-label">Fulfilled Revenue</div>
            <div class="kpi-value">{{ 'Rs. ' . number_format($revenue, 2) }}</div>
            <div class="kpi-meta">
                {{ $deliveredOrderCount }} delivered {{ \Illuminate\Support\Str::plural('order', $deliveredOrderCount) }}
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-label">Average Order Value</div>
            <div class="kpi-value">{{ 'Rs. ' . number_format($aov, 2) }}</div>
            <div class="kpi-meta">
                @if ($deliveredOrderCount > 0)
                    Across {{ $deliveredOrderCount }} delivered {{ \Illuminate\Support\Str::plural('order', $deliveredOrderCount) }}
                @else
                    No delivered orders
                @endif
            </div>
        </div>

        <div class="kpi-card kpi-warning">
            <div class="kpi-label">Pending Fulfillment</div>
            <div class="kpi-value">{{ $pendingFulfillment }}</div>
            <div class="kpi-meta">
                Active pending or processing in range
            </div>
        </div>

        <div class="kpi-card kpi-alert">
            <div class="kpi-label">Low Stock SKUs</div>
            <div class="kpi-value">{{ $lowStockCount }}</div>
            <div class="kpi-meta">
                Below threshold
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="charts-grid">
        <div class="chart-container">
            <h3>Revenue Trend</h3>
            <canvas id="revenueChart" data-endpoint="{{ route('analytics.series', ['preset' => $preset, 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"></canvas>
        </div>

        <div class="chart-container">
            <h3>Delivered Order Volume</h3>
            <canvas id="ordersChart" data-endpoint="{{ route('analytics.series', ['preset' => $preset, 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"></canvas>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.0/dist/chart.umd.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const endpoint = document.getElementById('revenueChart').dataset.endpoint;

    // Fetch series data
    fetch(endpoint)
        .then(r => r.json())
        .then(data => {
            const labels = data.map(d => d.date);
            const revenueData = data.map(d => d.revenue);
            const orderData = data.map(d => d.orders);

            // Revenue Chart
            const revenueCtx = document.getElementById('revenueChart').getContext('2d');
            new Chart(revenueCtx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Revenue (Rs.)',
                        data: revenueData,
                        borderColor: '#B86F52',
                        backgroundColor: 'rgba(184, 111, 82, 0.1)',
                        tension: 0.4,
                        fill: true,
                        pointBackgroundColor: '#B86F52',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { callback: v => 'Rs. ' + v.toLocaleString() }
                        }
                    }
                }
            });

            // Orders Chart
            const ordersCtx = document.getElementById('ordersChart').getContext('2d');
            new Chart(ordersCtx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Delivered Orders',
                        data: orderData,
                        backgroundColor: '#D8C3A5',
                        borderColor: '#B86F52',
                        borderWidth: 1,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1 }
                        }
                    }
                }
            });
        })
        .catch(err => console.error('Failed to load analytics data:', err));
});
</script>

<style>
.analytics-container {
    padding: 2rem;
    max-width: 1200px;
}

.analytics-header {
    margin-bottom: 2rem;
}

.analytics-header h1 {
    font-size: 2rem;
    color: var(--text-primary);
    margin: 0 0 0.5rem 0;
}

.subtitle {
    color: var(--text-secondary);
    margin: 0;
}

.date-range-selector {
    display: flex;
    align-items: center;
    gap: 2rem;
    margin-bottom: 2rem;
    padding: 1.5rem;
    background: var(--surface-bg);
    border-radius: 8px;
    border: 1px solid var(--border-light);
}

.preset-buttons {
    display: flex;
    gap: 1rem;
}

.inline-form {
    display: contents;
}

.btn-preset {
    padding: 0.5rem 1rem;
    border: 1px solid var(--border-light);
    background: var(--page-bg);
    color: var(--text-primary);
    border-radius: 6px;
    cursor: pointer;
    font-size: 0.875rem;
    font-weight: 500;
    transition: all 0.2s;
}

.btn-preset:hover {
    border-color: var(--accent);
    background: var(--accent-soft);
}

.btn-preset.active {
    background: var(--accent);
    color: white;
    border-color: var(--accent);
}

.custom-range-active {
    color: var(--text-secondary);
    font-size: 0.875rem;
}

.kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.kpi-card {
    background: var(--surface-bg);
    border: 1px solid var(--border-light);
    border-radius: 8px;
    padding: 1.5rem;
    transition: all 0.3s;
}

.kpi-card:hover {
    border-color: var(--accent);
    box-shadow: 0 4px 12px rgba(184, 111, 82, 0.1);
}

.kpi-label {
    font-size: 0.875rem;
    color: var(--text-secondary);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 0.5rem;
}

.kpi-value {
    font-size: 2.5rem;
    font-weight: 600;
    color: var(--text-primary);
    line-height: 1;
    margin-bottom: 0.75rem;
}

.kpi-meta {
    font-size: 0.875rem;
    color: var(--text-tertiary);
}

.kpi-warning {
    border-left: 4px solid #FF9500;
}

.kpi-alert {
    border-left: 4px solid #EF4444;
}

.charts-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 2rem;
}

.chart-container {
    background: var(--surface-bg);
    border: 1px solid var(--border-light);
    border-radius: 8px;
    padding: 1.5rem;
}

.chart-container h3 {
    margin: 0 0 1rem 0;
    font-size: 1.125rem;
    color: var(--text-primary);
}

.chart-container canvas {
    max-height: 300px;
}

@media (max-width: 768px) {
    .analytics-container {
        padding: 1rem;
    }

    .date-range-selector {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }

    .preset-buttons {
        flex-wrap: wrap;
    }

    .kpi-grid {
        grid-template-columns: 1fr;
    }

    .charts-grid {
        grid-template-columns: 1fr;
    }
}
</style>
@endsection
