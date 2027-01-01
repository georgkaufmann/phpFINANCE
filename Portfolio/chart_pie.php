<?php
/**
 * 2. Doughnut-Diagramm für die aktuelle Vermögensaufteilung (ohne Doppelzählung)
 */
function renderAllocationChart(array $data): void
{
    $metrics = prepareChartMetrics($data);
    $banks = $metrics['banks'];
    $dates = $metrics['dates'];
    $lookup = $metrics['lookup'];
    $etfLookup = $metrics['etfLookup'];
    $allIsins = $metrics['allIsins'];
    $etfColors = $metrics['etfColors'];

    $labels = array();
    $values = array();
    $colors = array();

    // A) Cash-Konten (keine Depots, da deren ETFs einzeln aufgelistet werden)
    foreach ($banks as $bankName => $bankData) {
        foreach (($bankData['accounts'] ?? array()) as $accId => $info) {
            if (($info['type'] ?? 'checking') !== 'depot') {
                $lastVal = 0.0;
                foreach ($dates as $d) {
                    if (isset($lookup[$bankName][$accId][$d])) {
                        $lastVal = $lookup[$bankName][$accId][$d];
                    }
                }
                if ($lastVal > 0) {
                    $labels[] = $bankName . ' – ' . ($info['name'] ?? $accId);
                    $values[] = round($lastVal, 2);
                    $colors[] = $info['color'] ?? '#3b82f6';
                }
            }
        }
    }

    // B) Einzelne ETFs aus allen Depots
    foreach ($allIsins as $colorIdx => $isin) {
        $lastEtfVal = 0.0;
        foreach ($dates as $d) {
            if (isset($etfLookup[$isin][$d])) {
                $lastEtfVal = $etfLookup[$isin][$d];
            }
        }
        if ($lastEtfVal > 0) {
            $labels[] = 'ETF: ' . $isin;
            $values[] = round($lastEtfVal, 2);
            $colors[] = $etfColors[$colorIdx % count($etfColors)];
        }
    }

    $doughnutDatasets = array(
        array(
            'data' => $values,
            'backgroundColor' => $colors,
            'borderWidth' => 2
        )
    );
    $latestDateLabel = !empty($dates) ? htmlspecialchars(end($dates)) : '-';
    ?>
    <div class="card" style="flex: 1; min-width: 280px; margin-bottom: 0;">
        <h3 style="margin-top: 0;">Aktuelle Aufteilung (<?= $latestDateLabel ?>)</h3>
        <canvas id="allocationChart"></canvas>
    </div>

    <script>
        new Chart(document.getElementById('allocationChart'), {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($labels) ?>,
                datasets: <?= json_encode($doughnutDatasets) ?>
            },
            options: {
                responsive: true,
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const val = context.parsed;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const pct = total > 0 ? ((val / total) * 100).toFixed(1) : '0.0';
                                return ` ${context.label}: ${val.toLocaleString('de-DE', {minimumFractionDigits: 2})} € (${pct} %)`;
                            }
                        }
                    }
                }
            }
        });
    </script>
    <?php
}
?>
