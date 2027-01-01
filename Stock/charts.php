<?php
require_once __DIR__ . '/PortfolioEngine.php';
require_once __DIR__ . '/portfolio_loader.php';

$forceRefresh = isset($_GET['refresh']) && $_GET['refresh'] === '1';
$engine       = new PortfolioEngine(__DIR__ . '/div/etf_data', $config['preferred_suffix'], $forceRefresh);
$report       = $engine->calculatePortfolio($config['holdings'], $config['end_date']);

$positions  = $report['positions'];
$timeSeries = $report['time_series'];
$cacheStats = $engine->getCacheStats();

// Prepare arrays for Chart.js
$dates         = array_keys($timeSeries);
$totalValues   = array_map(fn($r) => round($r['total_value'], 2), array_values($timeSeries));
$investedCaps  = array_map(fn($r) => round($r['total_invested'], 2), array_values($timeSeries));

// Build per-ETF datasets
$palette     = ['#2563eb', '#16a34a', '#d97706', '#dc2626', '#7c3aed', '#0891b2', '#db2777'];
$etfDatasets = [];
$colorIndex  = 0;

foreach ($positions as $isin => $pos) {
    $series = [];
    foreach ($timeSeries as $row) {
        $cell     = $row['holdings'][$isin] ?? null;
        $series[] = $cell !== null ? round($cell['value'], 2) : null;
    }

    $color         = $palette[$colorIndex % count($palette)];
    $etfDatasets[] = [
        'label' => "{$pos['name']} ({$pos['symbol']})",
        'data'            => $series,
        'borderColor'     => $color,
        'backgroundColor' => $color,
        'borderWidth'     => 2,
        'pointRadius'     => 0,
        'spanGaps'        => false,
    ];
    $colorIndex++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>ETF Portfolio Charts</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; margin: 2rem; background: #f8fafc; color: #0f172a; }
        .container { max-width: 1150px; margin: auto; }
        .meta { color: #475569; margin-bottom: 1.5rem; font-size: 0.95rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; }
        /* Replace your existing .nav rules in <style> with these: */
        .nav { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 0.9rem; border-bottom: 1px solid #cbd5e1; flex-wrap: wrap; gap: 1rem; }
        .nav-tabs { display: flex; align-items: center; flex-wrap: wrap; gap: 0.45rem; }
        .nav-tabs a, .nav-tabs .active-tab { text-decoration: none; padding: 0.4rem 0.75rem; border-radius: 6px; font-size: 0.88rem; font-weight: 600; }
        .nav-tabs a { color: #334155; background: #e2e8f0; }
        .nav-tabs a:hover { background: #cbd5e1; color: #0f172a; }
        .nav-tabs .active-tab { background: #2563eb; color: #ffffff; }
        .nav-links a { text-decoration: none; color: #2563eb; font-weight: 600; margin-right: 1rem; }
        .nav-links a:hover { text-decoration: underline; }
        .badge { background: #e2e8f0; color: #1e293b; padding: 0.2rem 0.5rem; border-radius: 4px; font-weight: 600; }

        .card { background: #fff; padding: 1.5rem; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); margin-bottom: 2rem; }
        h2 { margin-top: 0; font-size: 1.15rem; color: #1e293b; }
    </style>
</head>
<body>
<div class="container">
     <div class="nav">
        <div class="nav-tabs">
            <a href="index.php">Data Tables</a>
            <span class="active-tab">Timeline Charts</span>
            <a href="pie.php">Allocation Pie</a>
            <a href="manage.php">Manage Holdings</a>
            <a href="benchmark.php">Benchmark</a>
        </div>
        <div>
            <?= renderPortfolioSwitcher($availablePortfolios, $activePortfolioFile) ?>
        </div>
    </div>
     <div class="meta">
        <div class="nav-links">
            <span>
                <!--End Date: <strong><?= htmlspecialchars($endDate) ?></strong> |-->
                End date: <span class="badge"><?= htmlspecialchars($config['end_date']) ?></span>
                Cache Hits: <span class="badge"><?= $cacheStats['hits'] ?></span>
                API Downloads: <span class="badge"><?= $cacheStats['misses'] ?></span>
            </span>
        </div>
        <div>
            <a class="btn" href="?refresh=1">Force Refresh from Yahoo</a>
        </div>
    </div>



    <div class="card">
        <h2>1. Total Portfolio Value vs. Invested Capital</h2>
        <canvas id="portfolioChart" height="100"></canvas>
    </div>

    <div class="card">
        <h2>2. Individual ETF Holdings Over Time</h2>
        <canvas id="holdingsChart" height="100"></canvas>
    </div>
</div>

<script>
    const labels       = <?= json_encode($dates) ?>;
    const totalValues  = <?= json_encode($totalValues) ?>;
    const investedCaps = <?= json_encode($investedCaps) ?>;
    const etfDatasets  = <?= json_encode($etfDatasets) ?>;

    const s = document.createElement('script');
    s.src = 'js/chart.js';
    s.onload = initCharts;
    document.head.appendChild(s);

    function initCharts() {
        const commonOptions = {
            responsive: true,
            interaction: { mode: 'index', intersect: false },
            scales: { y: { ticks: { callback: v => v.toLocaleString() } } }
        };

        new Chart(document.getElementById('portfolioChart'), {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    { label: 'Total Portfolio Value', data: totalValues, borderColor: '#16a34a', backgroundColor: 'rgba(22, 163, 74, 0.1)', fill: true, borderWidth: 2, pointRadius: 0 },
                    { label: 'Invested Capital', data: investedCaps, borderColor: '#64748b', borderDash: new Array(6, 4), borderWidth: 2, pointRadius: 0 }
                ]
            },
            options: commonOptions
        });

        new Chart(document.getElementById('holdingsChart'), {
            type: 'line',
            data: { labels: labels, datasets: etfDatasets },
            options: commonOptions
        });
    }
</script>
</body>
</html>

