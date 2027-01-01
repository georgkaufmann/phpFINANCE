<?php
function cash_renderBankBreakdownCharts(array $data): void
{
    $banks = $data['banks'] ?? array();
    $snapshots = $data['snapshots'] ?? array();

    // 1. Alle Stichtage chronologisch ermitteln
    $dates = array_values(array_unique(array_column($snapshots, 'date')));
    sort($dates);

    $sortedSnapshots = $snapshots;
    usort($sortedSnapshots, fn($a, $b) => strcmp($a['date'] ?? '', $b['date'] ?? ''));

    // 2. Kontostände pro Bank & Konto nach Datum sammeln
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

    echo '<div style="display: flex; flex-wrap: wrap; gap: 20px;">' . "\n";

    // 3. Schleife über jede einzelne Bank
    $chartIndex = 0;
    foreach ($banks as $bankName => $bankData) {
        $chartIndex++;
        $canvasId = 'bankChart_' . $chartIndex;
        $datasets = array();

        $bankTotalSeries = !empty($dates) ? array_fill(0, count($dates), 0.0) : array();
        $bankHasData = !empty($dates) ? array_fill(0, count($dates), false) : array();

        // Konten dieser Bank aufbereiten (inkl. Forward-Fill)
        foreach (($bankData['accounts'] ?? array()) as $accId => $info) {
            $series = array();
            $lastVal = null;

            foreach ($dates as $index => $d) {
                if (isset($lookup[$bankName][$accId][$d])) {
                    $lastVal = $lookup[$bankName][$accId][$d];
                }
                $series[] = $lastVal;

                if ($lastVal !== null) {
                    $bankTotalSeries[$index] += $lastVal;
                    $bankHasData[$index] = true;
                }
            }

            $datasets[] = array(
                'label' => $info['name'] ?? $accId,
                'data' => $series,
                'borderColor' => $info['color'] ?? '#3b82f6',
                'borderWidth' => 2,
                'tension' => 0.2
            );
        }

        // Gesamtsumme dieser Bank als gestrichelte Linie hinzufügen (falls > 1 Konto)
        if (!empty($dates) && count($bankData['accounts'] ?? array()) > 1) {
            $cleanTotal = array();
            foreach ($dates as $index => $d) {
                $cleanTotal[] = $bankHasData[$index] ? round($bankTotalSeries[$index], 2) : null;
            }

            $datasets[] = array(
                'label' => 'Gesamt ' . $bankName,
                'data' => $cleanTotal,
                'borderColor' => '#111827',
                'backgroundColor' => 'rgba(17, 24, 39, 0.06)',
                'borderWidth' => 2.5,
                'borderDash' => array(5, 4),
                'fill' => true,
                'tension' => 0.2
            );
        }
        ?>
        <div class="card" style="flex: 1; min-width: 320px; margin-bottom: 0;">
            <h3 style="margin-top: 0;"><?= htmlspecialchars($bankName) ?> – Kontenverlauf</h3>
            <canvas id="<?= $canvasId ?>"></canvas>
        </div>

        <script>
            new Chart(document.getElementById('<?= $canvasId ?>'), {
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

    echo "</div>\n";
}
?>

