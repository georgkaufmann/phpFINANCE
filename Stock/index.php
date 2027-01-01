<?php
require_once __DIR__ . '/PortfolioEngine.php';
require_once __DIR__ . '/portfolio_loader.php';

// 1. DEFINE YOUR PORTFOLIO HOLDINGS

$holdings = $config['holdings'];
$endDate = $config['end_date'];

$forceRefresh = isset($_GET['refresh']) && $_GET['refresh'] === '1';

// 2. RUN CALCULATION (reads from local CSV cache unless ?refresh=1)
$engine = new PortfolioEngine(__DIR__ . '/div/etf_data', '.DE', $forceRefresh);
$report = $engine->calculatePortfolio($holdings, $endDate);

$positions  = $report['positions'];
$timeSeries = $report['time_series'];
$errors     = $engine->getErrors();
$cacheStats = $engine->getCacheStats();

$grandInvested = array_sum(array_column($positions, 'invested_amount'));
$grandValue    = array_sum(array_column($positions, 'current_value'));
$grandPnL      = $grandValue - $grandInvested;
$grandReturn   = $grandInvested > 0 ? ($grandPnL / $grandInvested) * 100 : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>ETF Portfolio Time Series</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; margin: 2rem; background: #f8fafc; color: #0f172a; }
        .container { max-width: 1200px; margin: auto; }
        h1, h2 { margin-bottom: 0.5rem; }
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
        .btn { background: #2563eb; color: #fff; text-decoration: none; padding: 0.45rem 0.9rem; border-radius: 5px; font-size: 0.85rem; font-weight: 500; }
        .btn:hover { background: #1d4ed8; }
        .badge { background: #e2e8f0; color: #1e293b; padding: 0.2rem 0.5rem; border-radius: 4px; font-weight: 600; }
        .error { background: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; }
        table { width: 100%; border-collapse: collapse; background: #fff; margin-bottom: 2rem; box-shadow: 0 1px 3px rgba(0,0,0,0.08); font-size: 0.9rem; }
        th, td { padding: 0.65rem 0.8rem; border-bottom: 1px solid #e2e8f0; text-align: right; }
        th { background: #f1f5f9; font-weight: 600; color: #334155; }
        th:first-child, td:first-child, th:nth-child(2), td:nth-child(2) { text-align: left; }
        tfoot td { font-weight: 700; background: #f8fafc; border-top: 2px solid #cbd5e1; }
        .pos { color: #15803d; }
        .neg { color: #b91c1c; }
        .table-scroll { max-height: 550px; overflow-y: auto; border: 1px solid #e2e8f0; }
        .table-scroll thead th { position: sticky; top: 0; z-index: 1; }
    </style>
</head>
<body>
<div class="container">
     <div class="nav">
        <div class="nav-tabs">
            <span class="active-tab">Data Tables</span>
            <a href="charts.php">Timeline Charts</a>
            <a href="pie.php">Allocation Pie</a>
            <a href="manage.php">Manage Holdings</a>
            <a href="benchmark.php">Benchmark</a>
        </div>
        <div>
            <?= renderPortfolioSwitcher($availablePortfolios, $activePortfolioFile) ?>
        </div>
    </div>

    <h1>Portfolio Time-Series Report</h1>
    <div class="meta">
        <div class="nav-links">
            <span>
                End Date: <span class="badge"><?= htmlspecialchars($endDate) ?></span> |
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

    <h2>1. Holdings Summary (Start &amp; End Dates Used)</h2>
    <table>
        <thead>
            <tr>
                <th>ISIN / Ticker</th>
                <th>Fund Name</th>
                <th>Shares</th>
                <th>Start Date Used</th>
                <th>End Date Used</th>
                <th>Start Price</th>
                <th>End Price</th>
                <th>Cost Basis</th>
                <th>Current Value</th>
                <th>P&amp;L</th>
                <th>Return</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($positions as $p): ?>
                <tr>
                    <td>
                        <strong><?= htmlspecialchars($p['name']) ?></strong><br>
                        <small><?= htmlspecialchars($p['symbol']) ?> (<?= htmlspecialchars($p['isin']) ?>)</small>
                    </td>
                    <td><?= htmlspecialchars($p['name']) ?> <br><small>(<?= htmlspecialchars($p['symbol']) ?>)</small></td>
                    <td><?= number_format($p['shares'], 4) ?></td>
                    <td>
                        <?= htmlspecialchars($p['actual_start_date']) ?>
                        <?php if ($p['actual_start_date'] !== $p['requested_start']): ?>
                            <br><small>(req: <?= htmlspecialchars($p['requested_start']) ?>)</small>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($p['actual_end_date']) ?></td>
                    <td><?= number_format($p['start_price'], 2) ?></td>
                    <td><?= number_format($p['end_price'], 2) ?></td>
                    <td><?= number_format($p['invested_amount'], 2) ?></td>
                    <td><?= number_format($p['current_value'], 2) ?></td>
                    <td class="<?= $p['profit_loss'] >= 0 ? 'pos' : 'neg' ?>">
                        <?= ($p['profit_loss'] >= 0 ? '+' : '') . number_format($p['profit_loss'], 2) ?>
                    </td>
                    <td class="<?= $p['return_pct'] >= 0 ? 'pos' : 'neg' ?>">
                        <?= ($p['return_pct'] >= 0 ? '+' : '') . number_format($p['return_pct'], 2) ?>%
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="7">Total Portfolio</td>
                <td><?= number_format($grandInvested, 2) ?></td>
                <td><?= number_format($grandValue, 2) ?></td>
                <td class="<?= $grandPnL >= 0 ? 'pos' : 'neg' ?>">
                    <?= ($grandPnL >= 0 ? '+' : '') . number_format($grandPnL, 2) ?>
                </td>
                <td class="<?= $grandReturn >= 0 ? 'pos' : 'neg' ?>">
                    <?= ($grandReturn >= 0 ? '+' : '') . number_format($grandReturn, 2) ?>%
                </td>
            </tr>
        </tfoot>
    </table>

<!--
    <h2>2. Daily Portfolio Valuation Time Series</h2>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <?php foreach ($positions as $p): ?>
                        <th><?= htmlspecialchars($p['symbol']) ?> Value<br><small>(<?= htmlspecialchars($p['isin']) ?>)</small></th>
                    <?php endforeach; ?>
                    <th>Invested Capital</th>
                    <th>Total Portfolio Value</th>
                    <th>Cumulative P&amp;L</th>
                    <th>Return %</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($timeSeries as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['date']) ?></td>
                        <?php foreach ($positions as $isin => $p): ?>
                            <?php $cell = $row['holdings'][$isin] ?? null; ?>
                            <td>
                                <?= $cell !== null ? number_format($cell['value'], 2) : '—' ?>
                            </td>
                        <?php endforeach; ?>
                        <td><?= number_format($row['total_invested'], 2) ?></td>
                        <td><strong><?= number_format($row['total_value'], 2) ?></strong></td>
                        <td class="<?= $row['profit_loss'] >= 0 ? 'pos' : 'neg' ?>">
                            <?= ($row['profit_loss'] >= 0 ? '+' : '') . number_format($row['profit_loss'], 2) ?>
                        </td>
                        <td class="<?= $row['return_pct'] >= 0 ? 'pos' : 'neg' ?>">
                            <?= ($row['return_pct'] >= 0 ? '+' : '') . number_format($row['return_pct'], 2) ?>%
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
-->
</div>
</body>
</html>

