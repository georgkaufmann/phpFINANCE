<?php
function cash_renderBankChart(array $data): void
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

    // 3. Summen pro Bank (mit Forward-Fill pro Konto) und Gesamtvermögen berechnen
    $datasets = array();
    $netWorthSeries = !empty($dates) ? array_fill(0, count($dates), 0.0) : array();

    foreach ($banks as $bankName => $bankData) {
        $bankTotalSeries = !empty($dates) ? array_fill(0, count($dates), 0.0) : array();
        $bankHasData = !empty($dates) ? array_fill(0, count($dates), false) : array();

        foreach (($bankData['accounts'] ?? array()) as $accId => $info) {
            $lastVal = null;
            foreach ($dates as $index => $d) {
                if (isset($lookup[$bankName][$accId][$d])) {
                    $lastVal = $lookup[$bankName][$accId][$d];
                }
                if ($lastVal !== null) {
                    $bankTotalSeries[$index] += $lastVal;
                    $netWorthSeries[$index] += $lastVal;
                    $bankHasData[$index] = true;
                }
            }
        }

        $cleanBankSeries = array();
        foreach ($dates as $index => $d) {
            $cleanBankSeries[] = $bankHasData[$index] ? round($bankTotalSeries[$index], 2) : null;
        }

        $accounts = $bankData['accounts'] ?? array();
        $firstAcc = !empty($accounts) ? reset($accounts) : array();

        $datasets[] = array(
            'label' => $bankName,
            'data' => $cleanBankSeries,
            'borderColor' => $firstAcc['color'] ?? '#3b82f6',
            'borderWidth' => 2,
            'tension' => 0.2
        );
    }

    // 4. Gesamtvermögen (Net Worth) hinzufügen
    if (!empty($dates)) {
        $datasets[] = array(
            'label' => 'Gesamtvermögen',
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

    <div class="card">
        <h3 style="margin-top: 0;">Vermögensentwicklung nach Banken</h3>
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
