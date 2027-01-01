<?php
function ensureChartJsLoaded(): void
{
    static $loaded = false;
    if (!$loaded) {
        echo '<script src="https://jsdelivr.net"></script>' . "\n";
        $loaded = true;
    }
}

/**
 * Hilfsfunktion: Bereitet Daten, Kontenstände und ETF-Werte aus $data auf.
 */
function prepareChartMetrics(array $data): array
{
    $banks = $data['banks'] ?? array();
    $snapshots = $data['snapshots'] ?? array();

    $dates = array_values(array_unique(array_column($snapshots, 'date')));
    sort($dates);

    $sortedSnapshots = $snapshots;
    usort($sortedSnapshots, fn($a, $b) => strcmp($a['date'] ?? '', $b['date'] ?? ''));

    $lookup = array();
    $etfLookup = array();
    $allIsins = array();

    foreach ($sortedSnapshots as $s) {
        $bank = $s['bank'] ?? '';
        $acc = $s['account'] ?? '';
        $date = $s['date'] ?? '';

        if (!empty($s['holdings']) && is_array($s['holdings'])) {
            $accountBalance = 0.0;
            foreach ($s['holdings'] as $h) {
                $isin = $h['isin'] ?? 'Unbekannt';
                $allIsins[$isin] = true;
                $val = round((float) ($h['shares'] ?? 0) * (float) ($h['price'] ?? 0), 2);
                $accountBalance += $val;
                $etfLookup[$isin][$date] = ($etfLookup[$isin][$date] ?? 0.0) + $val;
            }
        } else {
            $accountBalance = (float) ($s['balance'] ?? 0.0);
        }

        $lookup[$bank][$acc][$date] = round($accountBalance, 2);
    }

    return array(
        'banks' => $banks,
        'dates' => $dates,
        'lookup' => $lookup,
        'etfLookup' => $etfLookup,
        'allIsins' => array_keys($allIsins),
        'etfColors' => array('#10b981', '#8b5cf6', '#f59e0b', '#ec4899', '#06b6d4', '#6366f1', '#84cc16')
    );
}

/**
 * 1. Linien-Diagramm für den Zeitverlauf (Konten, Bank-Summen, ETFs & Gesamtvermögen)
 */
function renderWealthChart(array $data): void
{
    $metrics = prepareChartMetrics($data);
    $banks = $metrics['banks'];
    $dates = $metrics['dates'];
    $lookup = $metrics['lookup'];
    $etfLookup = $metrics['etfLookup'];
    $allIsins = $metrics['allIsins'];
    $etfColors = $metrics['etfColors'];

    $datasets = array();
    $netWorthSeries = !empty($dates) ? array_fill(0, count($dates), 0.0) : array();
    $bankSeriesMap = array();

    // A) Einzelne Konten & Depots (Forward-Fill)
    foreach ($banks as $bankName => $bankData) {
        $bankSeriesMap[$bankName] = !empty($dates) ? array_fill(0, count($dates), 0.0) : array();
        $bankHasData = !empty($dates) ? array_fill(0, count($dates), false) : array();

        foreach (($bankData['accounts'] ?? array()) as $accId => $info) {
            $series = array();
            $lastVal = null;

            foreach ($dates as $index => $d) {
                if (isset($lookup[$bankName][$accId][$d])) {
                    $lastVal = $lookup[$bankName][$accId][$d];
                }
                $series[] = $lastVal;

                if ($lastVal !== null) {
                    $netWorthSeries[$index] += $lastVal;
                    $bankSeriesMap[$bankName][$index] += $lastVal;
                    $bankHasData[$index] = true;
                }
            }

            $datasets[] = array(
                'label' => $bankName . ' – ' . ($info['name'] ?? $accId),
                'data' => $series,
                'borderColor' => $info['color'] ?? '#3b82f6',
                'tension' => 0.2
            );
        }

        // B) Summenlinie pro Bank (standardmäßig ausgeblendet)
        if (!empty($dates) && count($bankData['accounts'] ?? array()) > 1) {
            $bankTotalSeries = array();
            foreach ($dates as $index => $d) {
                $bankTotalSeries[] = $bankHasData[$index] ? round($bankSeriesMap[$bankName][$index], 2) : null;
            }
            $firstAcc = reset($bankData['accounts']);
            $datasets[] = array(
                'label' => 'Summe ' . $bankName,
                'data' => $bankTotalSeries,
                'borderColor' => $firstAcc['color'] ?? '#4b5563',
                'borderDash' => array(4, 4),
                'borderWidth' => 2,
                'tension' => 0.2,
                'hidden' => true
            );
        }
    }

    // C) Einzelne ETFs (standardmäßig ausgeblendet)
    foreach ($allIsins as $colorIdx => $isin) {
        $etfSeries = array();
        $lastEtfVal = null;

        foreach ($dates as $d) {
            if (isset($etfLookup[$isin][$d])) {
                $lastEtfVal = $etfLookup[$isin][$d];
            }
            $etfSeries[] = $lastEtfVal;
        }

        $datasets[] = array(
            'label' => 'ETF: ' . $isin,
            'data' => $etfSeries,
            'borderColor' => $etfColors[$colorIdx % count($etfColors)],
            'borderDash' => array(2, 3),
            'borderWidth' => 2,
            'tension' => 0.2,
            'hidden' => true
        );
    }

    // D) Gesamtvermögen (Net Worth)
    if (!empty($dates)) {
        $datasets[] = array(
            'label' => 'Gesamtvermögen (Net Worth)',
            'data' => array_map(fn($v) => round($v, 2), $netWorthSeries),
            'borderColor' => '#111827',
            'backgroundColor' => 'rgba(17, 24, 39, 0.08)',
            'borderWidth' => 3,
            'borderDash' => array(6, 4),
            'fill' => true,
            'tension' => 0.2
        );
    }
    ?>
    <div class="card" style="flex: 2; min-width: 320px; margin-bottom: 0;">
        <h3 style="margin-top: 0;">Zeitverlauf (Klick auf Legende zum Ein-/Ausblenden)</h3>
        <canvas id="wealthChart"></canvas>
    </div>

    <script>
        new Chart(document.getElementById('wealthChart'), {
            type: 'line',
            data: {
                labels: <?= json_encode($dates) ?>,
                datasets: <?= json_encode($datasets) ?>
            },
            options: {
                responsive: true,
                interaction: { mode: 'index', intersect: false }
            }
        });
    </script>
    <?php
}
?>
