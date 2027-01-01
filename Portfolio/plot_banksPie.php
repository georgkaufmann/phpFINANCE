<?php
function cash_renderBankAllocationPie(array $data): void
{
    $banks = $data['banks'] ?? array();
    $snapshots = $data['snapshots'] ?? array();

    // 1. Alle Stichtage chronologisch ermitteln
    $dates = array_values(array_unique(array_column($snapshots, 'date')));
    sort($dates);

    $sortedSnapshots = $snapshots;
    usort($sortedSnapshots, fn($a, $b) => strcmp($a['date'] ?? '', $b['date'] ?? ''));

    // 2. Kontostände pro Bank & Konto nach Datum sammeln (Depots aus Holdings berechnen)
    $lookup = array();
    foreach ($sortedSnapshots as $s) {
        $bank = $s['bank'] ?? '';
        $acc = $s['account'] ?? '';
        $date = $s['date'] ?? '';

        if (!empty($s['holdings']) && is_array($s['holdings'])) {
            $accountBalance = 0.0;
            foreach ($s['holdings'] as $h) {
                $accountBalance += round((float) ($h['shares'] ?? 0) * (float) ($h['price'] ?? 0), 2);
            }
        } else {
            $accountBalance = (float) ($s['balance'] ?? 0.0);
        }

        $lookup[$bank][$acc][$date] = round($accountBalance, 2);
    }

    // 3. Aktuellen Gesamtwert pro Bank über Forward-Fill aller Konten berechnen
    $labels = array();
    $values = array();
    $colors = array();
    $fallbackColors = array('#3b82f6', '#ef4444', '#10b981', '#f59e0b', '#8b5cf6', '#06b6d4');
    $bankIdx = 0;

    foreach ($banks as $bankName => $bankData) {
        $bankTotal = 0.0;

        foreach (($bankData['accounts'] ?? array()) as $accId => $info) {
            $lastVal = 0.0;
            foreach ($dates as $d) {
                if (isset($lookup[$bankName][$accId][$d])) {
                    $lastVal = $lookup[$bankName][$accId][$d];
                }
            }
            $bankTotal += $lastVal;
        }

        if ($bankTotal > 0) {
            $accounts = $bankData['accounts'] ?? array();
            $firstAcc = !empty($accounts) ? reset($accounts) : array();

            $labels[] = $bankName;
            $values[] = round($bankTotal, 2);
            $colors[] = $firstAcc['color'] ?? $fallbackColors[$bankIdx % count($fallbackColors)];
        }
        $bankIdx++;
    }

    $pieDatasets = array(
        array(
            'data' => $values,
            'backgroundColor' => $colors,
            'borderWidth' => 2
        )
    );

    $latestDateLabel = !empty($dates) ? htmlspecialchars(end($dates)) : '-';
    ?>

    <div class="card" style="max-width: 480px;">
        <h3 style="margin-top: 0;">Aufteilung nach Banken (<?= $latestDateLabel ?>)</h3>
        <canvas id="bankAllocationPie"></canvas>
    </div>

    <script>
        new Chart(document.getElementById('bankAllocationPie'), {
            type: 'pie',
            data: {
                labels: <?= json_encode($labels) ?>,
                datasets: <?= json_encode($pieDatasets) ?>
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
