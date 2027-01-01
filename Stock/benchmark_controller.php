<?php
declare(strict_types=1);

require_once __DIR__ . '/PortfolioEngine.php';
require_once __DIR__ . '/portfolio_loader.php';

$forceRefresh = isset($_GET['refresh']) && $_GET['refresh'] === '1';

// Available benchmark ETFs (ISIN => Label)
$benchmarks = [
    'IE00B4L5Y983' => 'MSCI World (iShares Core EUNL.DE)',
    'IE00B5BMR087' => 'S&P 500 (iShares Core SXR8.DE)',
    'DE0005933931' => 'DAX (iShares Core EXS1.DE)',
    'IE00B4L5YC18' => 'MSCI Emerging Markets (EIMI / IS3N.DE)',
];

$selectedBenchmarkIsin = $_GET['benchmark'] ?? 'IE00B4L5Y983';
if (!isset($benchmarks[$selectedBenchmarkIsin])) {
    $selectedBenchmarkIsin = 'IE00B4L5Y983';
}

$engine = new PortfolioEngine(__DIR__ . '/div/etf_data', $config['preferred_suffix'], $forceRefresh);

// 1. Calculate user's portfolio
$report     = $engine->calculatePortfolio($config['holdings'], $config['end_date']);
$positions  = $report['positions'];
$timeSeries = $report['time_series'];
$dates      = array_keys($timeSeries);

// 2. Calculate benchmark return over the exact same date window
$earliestDate = !empty($dates) ? reset($dates) : date('Y-m-d', strtotime('-1 year'));
$benchReport  = $engine->calculatePortfolio([
    [
        'isin'       => $selectedBenchmarkIsin,
        'start_date' => $earliestDate,
        'shares'     => 1.0,
    ]
], $config['end_date']);

$benchPos    = $benchReport['positions'][$selectedBenchmarkIsin] ?? null;
$benchSeries = [];
$benchBase   = null;

foreach ($dates as $d) {
    $price = $benchPos['prices'][$d] ?? null;
    if ($price !== null && $benchBase === null && $price > 0) {
        $benchBase = $price;
    }
    if ($price !== null && $benchBase !== null) {
        $benchSeries[] = round((($price - $benchBase) / $benchBase) * 100, 2);
    } else {
        $benchSeries[] = !empty($benchSeries) ? end($benchSeries) : null;
    }
}

// 3. Extract Total Portfolio cumulative % return series
$portfolioReturnSeries = array_map(
    fn(array $row): float => round((float)$row['return_pct'], 2),
    array_values($timeSeries)
);

// 4. Build normalized (% return from Day 1) datasets for every holding
$palette     = ['#2563eb', '#16a34a', '#d97706', '#dc2626', '#7c3aed', '#0891b2', '#db2777', '#4f46e5'];
$etfDatasets = [];
$summaryRows = [];
$colorIndex  = 0;

foreach ($positions as $isin => $pos) {
    $basePrice  = (float)$pos['start_price'];
    $normSeries = [];

    foreach ($dates as $d) {
        $cell = $timeSeries[$d]['holdings'][$isin] ?? null;
        if ($cell === null || $basePrice <= 0) {
            $normSeries[] = null;
        } else {
            $normSeries[] = round((($cell['price'] - $basePrice) / $basePrice) * 100, 2);
        }
    }

    $color         = $palette[$colorIndex % count($palette)];
    $etfDatasets[] = [
        'label'           => "{$pos['name']} ({$pos['symbol']})",
        'data'            => $normSeries,
        'borderColor'     => $color,
        'backgroundColor' => $color,
        'borderWidth'     => 2,
        'pointRadius'     => 0,
        'spanGaps'        => false,
    ];

    $benchFinalPct = !empty($benchSeries) ? (float)end($benchSeries) : 0.0;
    $alphaPct      = (float)$pos['return_pct'] - $benchFinalPct;

    $summaryRows[] = [
        'symbol'     => $pos['symbol'],
        'name'       => $pos['name'],
        'color'      => $color,
        'return_pct' => (float)$pos['return_pct'],
        'bench_pct'  => $benchFinalPct,
        'alpha_pct'  => $alphaPct,
    ];

    $colorIndex++;
}

// Sort leaderboard from highest % return to lowest
usort($summaryRows, fn($a, $b) => $b['return_pct'] <=> $a['return_pct']);

$portfolioFinalPct = !empty($portfolioReturnSeries) ? (float)end($portfolioReturnSeries) : 0.0;
$benchFinalPct     = !empty($benchSeries) ? (float)end($benchSeries) : 0.0;
$portfolioAlpha    = $portfolioFinalPct - $benchFinalPct;

$errors     = $engine->getErrors();
$cacheStats = $engine->getCacheStats();

