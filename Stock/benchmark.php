<?php require_once __DIR__ . '/benchmark_controller.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Normalized % Performance &amp; Benchmark</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; margin: 2rem; background: #f8fafc; color: #0f172a; }
        .container { max-width: 1150px; margin: auto; }

        /* Replace your existing .nav rules in <style> with these: */
        .nav { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 0.9rem; border-bottom: 1px solid #cbd5e1; flex-wrap: wrap; gap: 1rem; }
        .nav-tabs { display: flex; align-items: center; flex-wrap: wrap; gap: 0.45rem; }
        .nav-tabs a, .nav-tabs .active-tab { text-decoration: none; padding: 0.4rem 0.75rem; border-radius: 6px; font-size: 0.88rem; font-weight: 600; }
        .nav-tabs a { color: #334155; background: #e2e8f0; }
        .nav-tabs a:hover { background: #cbd5e1; color: #0f172a; }
        .nav-tabs .active-tab { background: #2563eb; color: #ffffff; }

        .controls { display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap; }
        select { padding: 0.45rem 0.7rem; border: 1px solid #cbd5e1; border-radius: 5px; font-size: 0.9rem; background: #fff; }
        .btn { background: #2563eb; color: #fff !important; padding: 0.45rem 0.9rem; border-radius: 5px; font-size: 0.85rem; margin-right: 0 !important; }
        .btn:hover { background: #1d4ed8; }
        .card { background: #fff; padding: 1.5rem; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); margin-bottom: 2rem; }
        .kpi-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-bottom: 1.5rem; }
        @media (max-width: 720px) { .kpi-row { grid-template-columns: 1fr; } }
        .kpi { background: #fff; padding: 1.1rem 1.3rem; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); }
        .kpi-label { font-size: 0.82rem; color: #64748b; font-weight: 600; text-transform: uppercase; }
        .kpi-value { font-size: 1.45rem; font-weight: 700; margin-top: 0.25rem; }
        h1 { margin: 0 0 0.4rem 0; font-size: 1.5rem; }
        h2 { margin-top: 0; font-size: 1.1rem; color: #1e293b; }
        table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        th, td { padding: 0.65rem 0.7rem; border-bottom: 1px solid #e2e8f0; text-align: right; }
        th { background: #f1f5f9; font-weight: 600; color: #334155; }
        th:first-child, td:first-child { text-align: left; }
        .pos { color: #15803d; font-weight: 600; }
        .neg { color: #b91c1c; font-weight: 600; }
        .dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: 6px; }
        .error { background: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; }
    </style>
</head>
<body>
<div class="container">

    <div class="nav">
        <div class="nav-tabs">
            <a href="index.php">Data Tables</a>
            <a href="charts.php">Timeline Charts</a>
            <a href="pie.php">Allocation Pie</a>
            <a href="manage.php">Manage Holdings</a>
            <span class="active-tab">Benchmark</span>
        </div>
        <div>
            <?= renderPortfolioSwitcher($availablePortfolios, $activePortfolioFile) ?>
        </div>
        <div class="controls">
            <form method="GET" action="benchmark.php" style="margin:0;">
                <label for="benchmark" style="font-size:0.85rem; font-weight:600; color:#334155;">Benchmark:</label>
                <select name="benchmark" id="benchmark" onchange="this.form.submit()">
                    <?php foreach ($benchmarks as $bIsin => $bLabel): ?>
                        <option value="<?= htmlspecialchars($bIsin) ?>" <?= $bIsin === $selectedBenchmarkIsin ? 'selected' : '' ?>>
                            <?= htmlspecialchars($bLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
            <a class="btn" href="?benchmark=<?= urlencode($selectedBenchmarkIsin) ?>&refresh=1">Force Refresh</a>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="error">
            <strong>Data Retrieval Warnings:</strong><br>
            <?= implode('<br>', array_map('htmlspecialchars', $errors)) ?>
        </div>
    <?php endif; ?>

    <h1>Normalized Return &amp; Benchmark Comparison</h1>
    <p style="color:#475569; margin-top:0; margin-bottom:1.5rem;">
        All positions rebased to <strong>0.0%</strong> on start date (<?= htmlspecialchars($earliestDate) ?> &rarr; <?= htmlspecialchars($config['end_date']) ?>) |
        Cache Hits: <strong><?= $cacheStats['hits'] ?></strong> | Downloads: <strong><?= $cacheStats['misses'] ?></strong>
    </p>

    <div class="kpi-row">
        <div class="kpi">
            <div class="kpi-label">Your Portfolio Return</div>
            <div class="kpi-value <?= $portfolioFinalPct >= 0 ? 'pos' : 'neg' ?>">
                <?= ($portfolioFinalPct >= 0 ? '+' : '') . number_format($portfolioFinalPct, 2) ?>%
            </div>
        </div>
        <div class="kpi">
            <div class="kpi-label"><?= htmlspecialchars($benchmarks[$selectedBenchmarkIsin]) ?></div>
            <div class="kpi-value <?= $benchFinalPct >= 0 ? 'pos' : 'neg' ?>">
                <?= ($benchFinalPct >= 0 ? '+' : '') . number_format($benchFinalPct, 2) ?>%
            </div>
        </div>
        <div class="kpi">
            <div class="kpi-label">Excess Return (Alpha vs. Benchmark)</div>
            <div class="kpi-value <?= $portfolioAlpha >= 0 ? 'pos' : 'neg' ?>">
                <?= ($portfolioAlpha >= 0 ? '+' : '') . number_format($portfolioAlpha, 2) ?>%
            </div>
        </div>
    </div>

    <div class="card">
        <h2>1. Total Portfolio Return (%) vs. Benchmark</h2>
        <canvas id="portfolioBenchChart" height="95"></canvas>
    </div>

    <div class="card">
        <h2>2. Individual Holdings Normalized Return (%) vs. Benchmark</h2>
        <canvas id="normalizedHoldingsChart" height="105"></canvas>
    </div>

    <div class="card">
        <h2>3. Performance Leaderboard vs. <?= htmlspecialchars($benchmarks[$selectedBenchmarkIsin]) ?></h2>
        <table>
            <thead>
                <tr>
                    <th>Holding</th>
                    <th>Cumulative Return</th>
                    <th>Benchmark Return</th>
                    <th>Outperformance (Alpha)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($summaryRows as $row): ?>
                    <tr>
                        <td>
                            <span class="dot" style="background: <?= $row['color'] ?>;"></span>
                            <strong><?= htmlspecialchars($row['name']) ?></strong>
                            <small style="color:#64748b;">(<?= htmlspecialchars($row['symbol']) ?>)</small>
                        </td>
                        <td class="<?= $row['return_pct'] >= 0 ? 'pos' : 'neg' ?>">
                            <?= ($row['return_pct'] >= 0 ? '+' : '') . number_format($row['return_pct'], 2) ?>%
                        </td>
                        <td>
                            <?= ($row['bench_pct'] >= 0 ? '+' : '') . number_format($row['bench_pct'], 2) ?>%
                        </td>
                        <td class="<?= $row['alpha_pct'] >= 0 ? 'pos' : 'neg' ?>">
                            <?= ($row['alpha_pct'] >= 0 ? '+' : '') . number_format($row['alpha_pct'], 2) ?>%
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="js/chart.js"></script>
<script>
    const labels          = <?= json_encode($dates) ?>;
    const portfolioSeries = <?= json_encode($portfolioReturnSeries) ?>;
    const benchSeries     = <?= json_encode($benchSeries) ?>;
    const benchLabel      = <?= json_encode($benchmarks[$selectedBenchmarkIsin]) ?>;
    const etfDatasets     = <?= json_encode($etfDatasets) ?>;

    const pctOptions = {
        responsive: true,
        interaction: { mode: 'index', intersect: false },
        scales: {
            y: {
                ticks: { callback: v => (v > 0 ? '+' : '') + v + '%' },
                grid: {
                    color: ctx => ctx.tick.value === 0 ? '#94a3b8' : '#e2e8f0',
                    lineWidth: ctx => ctx.tick.value === 0 ? 1.5 : 1
                }
            }
        },
        plugins: {
            tooltip: {
                callbacks: {
                    label: ctx => {
                        const v = ctx.parsed.y;
                        if (v === null) return null;
                        return ` ${ctx.dataset.label}: ${v >= 0 ? '+' : ''}${v.toFixed(2)}%`;
                    }
                }
            }
        }
    };

    // Chart 1: Total Portfolio vs Benchmark
    new Chart(document.getElementById('portfolioBenchChart'), {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Total Portfolio (%)',
                    data: portfolioSeries,
                    borderColor: '#16a34a',
                    backgroundColor: 'rgba(22, 163, 74, 0.1)',
                    fill: true,
                    borderWidth: 2.5,
                    pointRadius: 0
                },
                {
                    label: benchLabel,
                    data: benchSeries,
                    borderColor: '#0f172a',
                    borderDash: new Array(6, 4),
                    borderWidth: 2,
                    pointRadius: 0
                }
            ]
        },
        options: pctOptions
    });

    // Chart 2: All Individual Holdings Normalized + Benchmark Overlay
    const allHoldingsWithBench = [
        ...etfDatasets,
        {
            label: benchLabel + ' (Benchmark)',
            data: benchSeries,
            borderColor: '#0f172a',
            borderDash: new Array(6, 4),
            borderWidth: 2.5,
            pointRadius: 0
        }
    ];

    new Chart(document.getElementById('normalizedHoldingsChart'), {
        type: 'line',
        data: {
            labels: labels,
            datasets: allHoldingsWithBench
        },
        options: pctOptions
    });
</script>
</body>
</html>

