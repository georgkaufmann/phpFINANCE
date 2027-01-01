<?php
require_once __DIR__ . '/PortfolioEngine.php';
require_once __DIR__ . '/portfolio_loader.php';

$forceRefresh = isset($_GET['refresh']) && $_GET['refresh'] === '1';
$engine       = new PortfolioEngine(__DIR__ . '/div/etf_data', $config['preferred_suffix'], $forceRefresh);
$report       = $engine->calculatePortfolio($config['holdings'], $config['end_date']);

$positions  = $report['positions'];
$errors     = $engine->getErrors();
$cacheStats = $engine->getCacheStats();

// Sort positions from largest to smallest current value for a clean pie layout
uasort($positions, fn($a, $b) => $b['current_value'] <=> $a['current_value']);

$palette    = ['#2563eb', '#16a34a', '#d97706', '#dc2626', '#7c3aed', '#0891b2', '#db2777', '#4f46e5', '#059669'];
$pieLabels  = [];
$pieValues  = [];
$pieColors  = [];
$colorIndex = 0;

foreach ($positions as $isin => $pos) {
    //$pieLabels[] = "{$pos['symbol']} — {$pos['name']}";
    $pieLabels[] = $pos['name'];
    $pieValues[] = round((float)$pos['current_value'], 2);
    $pieColors[] = $palette[$colorIndex % count($palette)];
    $colorIndex++;
}

$grandTotal = array_sum($pieValues);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Portfolio Allocation Pie Chart</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; margin: 2rem; background: #f8fafc; color: #0f172a; }
        .container { max-width: 1100px; margin: auto; }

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
        .btn { background: #2563eb; color: #fff !important; padding: 0.45rem 0.9rem; border-radius: 5px; font-size: 0.85rem; margin-right: 0 !important; }
        .btn:hover { background: #1d4ed8; }
        .error { background: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; align-items: start; }
        @media (max-width: 860px) { .grid { grid-template-columns: 1fr; } }
        .card { background: #fff; padding: 1.5rem; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); }
        h1 { margin: 0 0 0.4rem 0; font-size: 1.5rem; }
        h2 { margin-top: 0; font-size: 1.1rem; color: #1e293b; }
        table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        th, td { padding: 0.6rem 0.5rem; border-bottom: 1px solid #e2e8f0; text-align: right; }
        th { background: #f1f5f9; font-weight: 600; color: #334155; }
        th:first-child, td:first-child { text-align: left; }
        tfoot td { font-weight: 700; background: #f8fafc; border-top: 2px solid #cbd5e1; }
        .dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: 6px; }
    </style>
</head>
<body>
<div class="container">
     <div class="nav">
        <div class="nav-tabs">
            <a href="index.php">Data Tables</a>
            <a href="charts.php">Timeline Charts</a>
            <span class="active-tab">Allocation Pie</span>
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

    <?php if (!empty($errors)): ?>
        <div class="error">
            <strong>Data Retrieval Warnings:</strong><br>
            <?= implode('<br>', array_map('htmlspecialchars', $errors)) ?>
        </div>
    <?php endif; ?>

    <h1>Current Portfolio Allocation</h1>
    <p style="color:#475569; margin-top:0; margin-bottom:1.5rem;">
        Total Market Value: <strong><?= number_format($grandTotal, 2) ?></strong>
    </p>

    <div class="grid">
        <div class="card">
            <h2>Portfolio Share by Holding</h2>
            <canvas id="portfolioPieChart"></canvas>
        </div>

        <div class="card">
            <h2>Weight Breakdown</h2>
            <table>
                <thead>
                    <tr>
                        <th>Holding</th>
                        <th>Shares</th>
                        <th>End Price</th>
                        <th>Current Value</th>
                        <th>Share</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $idx = 0; foreach ($positions as $pos): ?>
                        <?php
                            $color = $pieColors[$idx];
                            $sharePct = $grandTotal > 0 ? ($pos['current_value'] / $grandTotal) * 100 : 0;
                            $idx++;
                        ?>
                        <tr>
                            <td>
                                <span class="dot" style="background: <?= $color ?>;"></span>
                                <strong><?= htmlspecialchars($pos['name']) ?></strong><br>
                                <small style="color:#64748b;"><?= htmlspecialchars($pos['symbol']) ?></small>
                            </td>
                            <td><?= number_format($pos['shares'], 2) ?></td>
                            <td><?= number_format($pos['end_price'], 2) ?></td>
                            <td><?= number_format($pos['current_value'], 2) ?></td>
                            <td><strong><?= number_format($sharePct, 1) ?>%</strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3">Total Portfolio</td>
                        <td><?= number_format($grandTotal, 2) ?></td>
                        <td>100.0%</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<script>
    const pieLabels = <?= json_encode($pieLabels) ?>;
    const pieValues = <?= json_encode($pieValues) ?>;
    const pieColors = <?= json_encode($pieColors) ?>;

    const s = document.createElement('script');
    s.src = 'js/chart.js';
    s.onload = initPieChart;
    document.head.appendChild(s);

    function initPieChart() {
        new Chart(document.getElementById('portfolioPieChart'), {
            type: 'pie',
            data: {
                labels: pieLabels,
                datasets: [{
                    data: pieValues,
                    backgroundColor: pieColors,
                    borderColor: '#ffffff',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 12, padding: 12, font: { size: 12 } }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const val   = context.parsed;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const pct   = total > 0 ? ((val / total) * 100).toFixed(1) : '0.0';
                                return ` ${context.label}: ${val.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} (${pct}%)`;
                            }
                        }
                    }
                }
            }
        });
    }
</script>
</body>
</html>

