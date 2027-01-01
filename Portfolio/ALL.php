:root {
    --colorBody: #f3f4f6;
    --colorHeaderBG: rgb(150,200,150);
    --colorHeaderTitle: rgb(0,0,220);
    --colorHeaderSubtitle: rgb(0,0,0);
    --colorHeaderText: rgb(255,150,50);
    --colorNavBG: rgb(150,200,150);
    --colorNavButton: rgb(0,200,255);
    --colorNavText: rgb(255,255,255);
    --colorMainBG: rgb(255,255,255);
    --colorAdminBG: rgb(255,200,150);
    --colorFooterBG: rgb(200,200,200);
    --fontSizeTitle: clamp(24px,2.5vw,30px);
    --fontSizeSubtitle: clamp(20px,2.2vw,24px);
    --fontSizeText: clamp(16px,2.5vw,20px);
    --fontSizeTextSmall: clamp(12px,2.0vw,16px);
    --fontFamily: "sans-serif";
    --fontFamily: "Times New Roman";
    --maxWidth: 1000px;
}
*{
    color: inherit;
    font-size: inherit;
    font-family: inherit;
}
body {
    background-color: var(--colorBody);
    margin: auto;
    padding: 20px;
    height: 100vh;
    max-width: var(--maxWidth);
    font-size: var(--fontSizeText);
    font-family: var(--fontFamily);
}

        button { background: #2563eb; color: #fff; border: none; cursor: pointer; font-weight: 500; }
        button:hover { background: #1d4ed8; }
        button.secondary { background: #6b7280; }
        button.danger { background: #dc2626; padding: 5px 10px; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: 10px; border-bottom: 1px solid #e5e7eb; }
        th { background: #f9fafb; }

/* ============================= */
/* header ====================== */
/* ============================= */
.header {
    background-color: var(--colorBody);
    outline: solid 0px red;
    display:flex;
    justify-content: space-between;
    align-items: baseline;
    text-align: center;
    flex-wrap: wrap;
    margin-bottom: 15px;
}
.header a { text-decoration: none;}
.header h1 { margin: 0; font-size: var(--fontSizeTitle); }
.header h2 { font-size: var(--fontSizeTitle); color: var(--colorHeaderTitle); }

/* ============================= */
/* navigation ================== */
/* ============================= */
.navigation {
    background-color: var(--colorNavBG);
    border-bottom: 1px solid #cbd5e1;
    outline: solid 0px red;
    text-align: center;
    align-items: center;
    margin: auto;
    padding: 0.5rem;
    display:flex;
    justify-content: center;
    gap: 1em;
}
.nav { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 0.9rem; border-bottom: 1px solid #cbd5e1; flex-wrap: wrap; gap: 1rem; }
        .nav-tabs { display: flex; align-items: center; flex-wrap: wrap; gap: 0.45rem; }
        .nav-tabs a, .nav-tabs .active-tab { text-decoration: none; padding: 0.4rem 0.75rem; border-radius: 6px; font-size: 0.88rem; font-weight: 600; }
        .nav-tabs a { color: #334155; background: #e2e8f0; }
        .nav-tabs a:hover { background: #cbd5e1; color: #0f172a; }
        .nav-tabs .active-tab { background: #2563eb; color: #ffffff; }
        .nav-links a { text-decoration: none; color: #2563eb; font-weight: 600; margin-right: 1rem; }
        .nav-links a:hover { text-decoration: underline; }

/* ============================= */
/* footer ====================== */
/* ============================= */
.footer {
    background-color: var(--colorFooterBG);
    outline: solid 0px red;
    padding: 0.2rem;
    font-size: 0.8em;
    margin: auto;
}

/* ============================= */
/* main ======================== */
/* ============================= */
.card { background: #ffffff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 20px; }
.main {
    background-color: var(--colorMainBG);
    outline: solid 0px red;
    margin: auto;
    padding: 0.0rem;
}


<?php
// ==================================
// define data file and read data
// ==================================
/*
*/
// read data from json file
$jsonFile = __DIR__ . '/data.json';
handlePostRequests($jsonFile);
// check if data structure exists, if not, create empty structure
if (!file_exists($jsonFile)) {
    $initialData = array(
        'banks' => array(
            'IngDiBa' => array(
                'accounts' => array(
                    'ING_giro' => array('name' => 'ING Girokonto', 'type' => 'checking', 'color' => '#ff6200'),
                    'ING_depot' => array('name' => 'ING Depot', 'type' => 'depot', 'color' => '#1a365d')
                )
            )
        ),
        'snapshots' => array()
    );
    file_put_contents($jsonFile, json_encode($initialData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}
// extract data from json string
$data = json_decode(file_get_contents($jsonFile), true) ?? array('banks' => array(), 'snapshots' => array());


// ==================================
// ==================================
// 2. Daten für Charts & Formular-Vorbefüllung aufbereiten
$dates = array_values(array_unique(array_column($data['snapshots'], 'date')));
sort($dates);

$lookup = array();
$etfLookup = array();
$allIsins = array();
$latestByKey = array();
$processedSnapshots = array();

$sortedSnapshots = $data['snapshots'];
usort($sortedSnapshots, fn($a, $b) => strcmp($a['date'], $b['date']));

foreach ($sortedSnapshots as $s) {
    $bank = $s['bank'] ?? '';
    $acc = $s['account'] ?? '';
    $date = $s['date'] ?? '';

    if (!empty($s['holdings']) && is_array($s['holdings'])) {
        $accountBalance = 0.0;
        foreach ($s['holdings'] as $h) {
            $isin = $h['isin'];
            $allIsins[$isin] = true;
            $val = round((float) $h['shares'] * (float) $h['price'], 2);
            $accountBalance += $val;
            $etfLookup[$isin][$date] = ($etfLookup[$isin][$date] ?? 0.0) + $val;
        }
    } else {
        $accountBalance = (float) ($s['balance'] ?? 0.0);
    }

    $accountBalance = round($accountBalance, 2);
    $lookup[$bank][$acc][$date] = $accountBalance;

    $compositeKey = $bank . '::' . $acc;
    $latestByKey[$compositeKey] = array(
        'balance' => $accountBalance,
        'holdings' => $s['holdings'] ?? array()
    );

    $s['calculated_balance'] = $accountBalance;
    $processedSnapshots[] = $s;
}

$datasets = array();
$netWorthSeries = !empty($dates) ? array_fill(0, count($dates), 0.0) : array();
$bankSeriesMap = array();

// A) Linien für Konten & Depots (Forward-Fill ab Eröffnung)
foreach ($data['banks'] as $bankName => $bankData) {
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
            'label' => $bankName . ' – ' . $info['name'],
            'data' => $series,
            'borderColor' => $info['color'] ?? '#3b82f6',
            'tension' => 0.2
        );
    }

    // B) Optionale Summenlinie pro Bank (standardmäßig ausgeblendet)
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

// C) Linien für Einzel-ETFs (Forward-Fill ab Kauf, standardmäßig ausgeblendet)
$etfColors = array('#10b981', '#8b5cf6', '#f59e0b', '#ec4899', '#06b6d4', '#6366f1', '#84cc16');
$colorIdx = 0;

foreach (array_keys($allIsins) as $isin) {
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
    $colorIdx++;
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

// E) Daten für Doughnut-Chart (Aktuelle Vermögensaufteilung ohne Doppelzählung)
$doughnutLabels = array();
$doughnutValues = array();
$doughnutColors = array();

foreach ($data['banks'] as $bankName => $bankData) {
    foreach (($bankData['accounts'] ?? array()) as $accId => $info) {
        if (($info['type'] ?? 'checking') !== 'depot') {
            $lastAccountVal = 0.0;
            foreach ($dates as $d) {
                if (isset($lookup[$bankName][$accId][$d])) {
                    $lastAccountVal = $lookup[$bankName][$accId][$d];
                }
            }
            if ($lastAccountVal > 0) {
                $doughnutLabels[] = $bankName . ' – ' . $info['name'];
                $doughnutValues[] = round($lastAccountVal, 2);
                $doughnutColors[] = $info['color'] ?? '#3b82f6';
            }
        }
    }
}

$colorIdx = 0;
foreach (array_keys($allIsins) as $isin) {
    $lastEtfVal = 0.0;
    foreach ($dates as $d) {
        if (isset($etfLookup[$isin][$d])) {
            $lastEtfVal = $etfLookup[$isin][$d];
        }
    }
    if ($lastEtfVal > 0) {
        $doughnutLabels[] = 'ETF: ' . $isin;
        $doughnutValues[] = round($lastEtfVal, 2);
        $doughnutColors[] = $etfColors[$colorIdx % count($etfColors)];
    }
    $colorIdx++;
}

$doughnutDatasets = array(
    array(
        'data' => $doughnutValues,
        'backgroundColor' => $doughnutColors,
        'borderWidth' => 2
    )
);

$latestNetWorth = !empty($netWorthSeries) ? end($netWorthSeries) : 0.0;


?>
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
<?php

/**
 * Formular 1: Neues Konto oder Depot unter einer bestehenden oder neuen Bank anlegen
 */
function renderAddAccountForm(array $data): void
{
    $banks = $data['banks'] ?? array();
    ?>
    <details class="card" style="padding: 12px 20px;">
        <summary style="cursor: pointer; font-weight: bold;">+ Neues Konto oder Depot anlegen</summary>
        <form method="POST" style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 15px; align-items: center;">
            <input type="hidden" name="action" value="add_account">

            <select name="bank_select" id="bankSelect" onchange="toggleNewBankInput()" style="min-width: 170px;">
                <?php foreach (array_keys($banks) as $bankName): ?>
                    <option value="<?= htmlspecialchars($bankName) ?>"><?= htmlspecialchars($bankName) ?></option>
                <?php endforeach; ?>
                <option value="__new__">+ Neue Bank anlegen...</option>
            </select>

            <input type="text" name="new_bank_name" id="newBankInput" placeholder="Name der neuen Bank" style="display: <?= empty($banks) ? 'inline-block' : 'none' ?>; min-width: 180px;">

            <input type="text" name="acc_name" placeholder="Kontoname (z. B. ING Depot)" required style="flex: 2; min-width: 200px;">

            <select name="acc_type" style="flex: 1; min-width: 150px;">
                <option value="checking">Girokonto / Cash</option>
                <option value="savings">Tagesgeld / Festgeld</option>
                <option value="depot">Wertpapier-Depot (ETFs)</option>
            </select>

            <label style="display: flex; align-items: center; gap: 6px; font-size: 14px;">
                Farbe:
                <input type="color" name="acc_color" value="#10b981" style="width: 36px; height: 32px; padding: 0; border: none; cursor: pointer;">
            </label>

            <button type="submit">Konto hinzufügen</button>
        </form>
    </details>

    <script>
        function toggleNewBankInput() {
            const select = document.getElementById('bankSelect');
            const input = document.getElementById('newBankInput');
            const isNew = (select.value === '__new__');
            input.style.display = isNew ? 'inline-block' : 'none';
            input.required = isNew;
        }
        toggleNewBankInput();
    </script>
    <?php
}

/**
 * Formular 2: Neuen Stand erfassen (Cash-Betrag oder dynamische ETF-Positionen)
 */
function renderSnapshotForm(array $data): void
{
    $banks = $data['banks'] ?? array();
    $snapshots = $data['snapshots'] ?? array();

    // Letzten Stand pro Bank::Account für die automatische Vorbefüllung ermitteln
    $sortedSnapshots = $snapshots;
    usort($sortedSnapshots, fn($a, $b) => strcmp($a['date'] ?? '', $b['date'] ?? ''));

    $latestByKey = array();
    foreach ($sortedSnapshots as $s) {
        $key = ($s['bank'] ?? '') . '::' . ($s['account'] ?? '');
        $latestByKey[$key] = array(
            'balance' => (float) ($s['balance'] ?? 0.0),
            'holdings' => $s['holdings'] ?? array()
        );
    }
    ?>
    <div class="card">
        <h3 style="margin-top: 0;">Neuen Stand erfassen / aktualisieren</h3>
        <form method="POST" onsubmit="prepareFormSubmission()" style="display: flex; flex-direction: column; gap: 12px;">
            <input type="hidden" name="action" value="save_snapshot">
            <input type="hidden" name="holdings_json" id="holdingsJsonInput">

            <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                <input type="date" name="date" value="<?= date('Y-m-d') ?>" required>
                <select name="bank_account" id="accountSelect" onchange="onAccountChange()" style="min-width: 250px;">
                    <?php foreach ($banks as $bankName => $bankData): ?>
                        <optgroup label="<?= htmlspecialchars($bankName) ?>">
                            <?php foreach (($bankData['accounts'] ?? array()) as $accId => $acc): ?>
                                <?php $val = $bankName . '::' . $accId; ?>
                                <option value="<?= htmlspecialchars($val) ?>" data-type="<?= htmlspecialchars($acc['type'] ?? 'checking') ?>">
                                    <?= htmlspecialchars($acc['name'] ?? $accId) ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Feld für normale Cash-Konten -->
            <div id="cashField">
                <input type="number" step="0.01" name="balance" id="cashBalanceInput" placeholder="Kontostand (€)" style="width: 220px;">
            </div>

            <!-- Dynamische ETF-Zeilen für Depots -->
            <div id="depotFields" style="display: none; border: 1px solid #e5e7eb; padding: 12px; border-radius: 6px; background: #f9fafb;">
                <div style="font-weight: bold; margin-bottom: 8px;">ETF-Positionen (letzter Stand vorausgefüllt):</div>
                <div id="etfList" style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 10px;"></div>
                <button type="button" class="secondary" onclick="addEtfRow()">+ Weiterer ETF</button>
            </div>

            <div>
                <button type="submit">Stand speichern</button>
            </div>
        </form>
    </div>

    <script>
        const latestData = <?= json_encode($latestByKey) ?>;

        function onAccountChange() {
            const select = document.getElementById('accountSelect');
            if (!select || !select.options.length) return;

            const compositeKey = select.value;
            const type = select.options[select.selectedIndex].dataset.type;
            const isDepot = (type === 'depot');

            document.getElementById('depotFields').style.display = isDepot ? 'block' : 'none';
            document.getElementById('cashField').style.display = isDepot ? 'none' : 'block';

            const lastEntry = latestData[compositeKey] || null;

            if (isDepot) {
                const container = document.getElementById('etfList');
                container.innerHTML = '';
                if (lastEntry && lastEntry.holdings && lastEntry.holdings.length > 0) {
                    lastEntry.holdings.forEach(h => addEtfRow(h.isin, h.shares, h.price));
                } else {
                    addEtfRow();
                }
            } else {
                document.getElementById('cashBalanceInput').value = lastEntry ? lastEntry.balance : '';
            }
        }

        function addEtfRow(isin = '', shares = '', price = '') {
            const container = document.getElementById('etfList');
            const row = document.createElement('div');
            row.className = 'etf-row';
            row.style.cssText = 'display: flex; flex-wrap: wrap; gap: 6px; align-items: center;';

            const isinInput = document.createElement('input');
            isinInput.type = 'text';
            isinInput.className = 'etf-isin';
            isinInput.value = isin;
            isinInput.placeholder = 'ISIN / Name (z. B. MSCI World)';
            isinInput.style.cssText = 'flex: 2; min-width: 160px;';

            const sharesInput = document.createElement('input');
            sharesInput.type = 'number';
            sharesInput.step = '0.0001';
            sharesInput.className = 'etf-shares';
            sharesInput.value = shares;
            sharesInput.placeholder = 'Anteile';
            sharesInput.style.cssText = 'flex: 1; min-width: 90px;';

            const priceInput = document.createElement('input');
            priceInput.type = 'number';
            priceInput.step = '0.01';
            priceInput.className = 'etf-price';
            priceInput.value = price;
            priceInput.placeholder = 'Kurs (€)';
            priceInput.style.cssText = 'flex: 1; min-width: 90px;';

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'danger';
            removeBtn.textContent = '×';
            removeBtn.title = 'Zeile entfernen';
            removeBtn.onclick = function() { row.remove(); };

            row.append(isinInput, sharesInput, priceInput, removeBtn);
            container.appendChild(row);
        }

        function prepareFormSubmission() {
            const select = document.getElementById('accountSelect');
            const type = select.options[select.selectedIndex]?.dataset.type;
            const hiddenInput = document.getElementById('holdingsJsonInput');

            if (type === 'depot') {
                const rows = document.querySelectorAll('#etfList .etf-row');
                const holdings = Array.from(rows).map(row => ({
                    isin: row.querySelector('.etf-isin').value,
                    shares: row.querySelector('.etf-shares').value,
                    price: row.querySelector('.etf-price').value
                }));
                hiddenInput.value = JSON.stringify(holdings);
            } else {
                hiddenInput.value = '';
            }
        }

        onAccountChange();
    </script>
    <?php
}
?>
<?php

function importCsv($jsonFile) {
    $csvReport = processCsvImport($jsonFile);
    
    // Danach $data frisch einlesen, damit Charts & Tabellen sofort aktuell sind:
    $data = json_decode(file_get_contents($jsonFile), true) ?? array('banks' => array(), 'snapshots' => array());
    
    // Und im HTML-Bereich:
    renderCsvImportBox($csvReport);
}
function exportCsv($jsonFile) {
    $csvReport = processCsvImport($jsonFile);
    $exportResult = exportSnapshotsToFile($jsonFile, __DIR__);
    renderCsvImportBox($csvReport,$exportResult);
}

/**
 * Hilfsfunktion: Bereinigt Zahlen wie "1.250,50" oder "1250.50" zu float
 */
function parseCsvNumber(string $val): ?float
{
    $val = trim($val);
    if ($val === '') {
        return null;
    }
    // Falls Komma als Dezimaltrennzeichen genutzt wird (z. B. 1.250,50)
    if (str_contains($val, ',')) {
        $val = str_replace('.', '', $val);
        $val = str_replace(',', '.', $val);
    }
    return is_numeric($val) ? (float) $val : null;
}

/**
 * Hilfsfunktion: Normalisiert Datum (YYYY-MM-DD oder DD.MM.YYYY -> YYYY-MM-DD)
 */
function parseCsvDate(string $val): ?string
{
    $val = trim($val);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $val)) {
        return $val;
    }
    if (preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $val, $m)) {
        return "{$m[3]}-{$m[2]}-{$m[1]}";
    }
    return null;
}

/**
 * 1. IMPORT: Prüft und importiert eine hochgeladene CSV-Datei in $jsonFile
 */
function processCsvImport(string $jsonFile): array
{
    $report = array('errors' => array(), 'imported' => 0, 'updated' => 0);

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['action'] ?? '') !== 'import_csv') {
        return $report;
    }

    if (empty($_FILES['csv_file']['tmp_name']) || !is_uploaded_file($_FILES['csv_file']['tmp_name'])) {
        $report['errors'][] = 'Bitte eine gültige CSV-Datei auswählen.';
        return $report;
    }

    $data = json_decode(file_get_contents($jsonFile), true) ?? array('banks' => array(), 'snapshots' => array());
    $banks = $data['banks'] ?? array();

    $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
    if (!$handle) {
        $report['errors'][] = 'Datei konnte nicht geöffnet werden.';
        return $report;
    }

    // Trennzeichen (Semikolon oder Komma) anhand der ersten Zeile erkennen
    $firstLine = fgets($handle);
    rewind($handle);
    $delimiter = (substr_count((string) $firstLine, ';') >= substr_count((string) $firstLine, ',')) ? ';' : ',';

    $rowNum = 0;
    $groupedEntries = array(); // Sammelt Zeilen nach "date|bank|account" (wichtig für Multi-ETF Depots)

    while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
        $rowNum++;

        // Leere Zeilen oder Kopfzeile überspringen
        if (empty(array_filter($row, fn($c) => trim((string) $c) !== ''))) {
            continue;
        }
        if ($rowNum === 1 && strcasecmp(trim((string) ($row[0] ?? '')), 'date') === 0) {
            continue;
        }

        $rawDate = $row[0] ?? '';
        $bank    = trim((string) ($row[1] ?? ''));
        $account = trim((string) ($row[2] ?? ''));
        $balance = parseCsvNumber((string) ($row[3] ?? ''));
        $isin    = trim((string) ($row[4] ?? ''));
        $shares  = parseCsvNumber((string) ($row[5] ?? ''));
        $price   = parseCsvNumber((string) ($row[6] ?? ''));

        // --- DATENPRÜFUNG (VALIDATION) ---
        $date = parseCsvDate((string) $rawDate);
        if (!$date) {
            $report['errors'][] = "Zeile {$rowNum}: Ungültiges Datum '{$rawDate}' (erwartet YYYY-MM-DD oder TT.MM.JJJJ).";
            continue;
        }

        if (!isset($banks[$bank])) {
            $report['errors'][] = "Zeile {$rowNum}: Bank '{$bank}' existiert nicht in data.json.";
            continue;
        }

        if (!isset($banks[$bank]['accounts'][$account])) {
            $report['errors'][] = "Zeile {$rowNum}: Konto '{$account}' existiert nicht bei Bank '{$bank}'.";
            continue;
        }

        $accType = $banks[$bank]['accounts'][$account]['type'] ?? 'checking';
        $groupKey = "{$date}|{$bank}|{$account}";

        if ($accType === 'depot') {
            if ($isin === '' || $shares === null || $shares <= 0 || $price === null || $price <= 0) {
                $report['errors'][] = "Zeile {$rowNum}: Depot '{$account}' benötigt gültige Werte für ISIN, Shares (>0) und Price (>0).";
                continue;
            }
            if (!isset($groupedEntries[$groupKey])) {
                $groupedEntries[$groupKey] = array(
                    'date' => $date,
                    'bank' => $bank,
                    'account' => $account,
                    'holdings' => array()
                );
            }
            $groupedEntries[$groupKey]['holdings'][] = array(
                'isin' => $isin,
                'shares' => $shares,
                'price' => $price
            );
        } else {
            if ($balance === null) {
                $report['errors'][] = "Zeile {$rowNum}: Cash-Konto '{$account}' benötigt einen gültigen Betrag (balance).";
                continue;
            }
            $groupedEntries[$groupKey] = array(
                'date' => $date,
                'bank' => $bank,
                'account' => $account,
                'balance' => round($balance, 2)
            );
        }
    }
    fclose($handle);

    // Nur speichern, wenn keine Fehler aufgetreten sind (All-or-Nothing)
    if (!empty($report['errors']) || empty($groupedEntries)) {
        if (empty($report['errors'])) {
            $report['errors'][] = 'Keine importierbaren Datenzeilen in der CSV gefunden.';
        }
        return $report;
    }

    // In bestehende Snapshots einpflegen (überschreibt identisches Datum+Bank+Konto)
    foreach ($groupedEntries as $newEntry) {
        $found = false;
        foreach ($data['snapshots'] as &$existing) {
            if (
                ($existing['date'] ?? '') === $newEntry['date'] &&
                ($existing['bank'] ?? '') === $newEntry['bank'] &&
                ($existing['account'] ?? '') === $newEntry['account']
            ) {
                $existing = $newEntry;
                $found = true;
                $report['updated']++;
                break;
            }
        }
        unset($existing);

        if (!$found) {
            $data['snapshots'][] = $newEntry;
            $report['imported']++;
        }
    }

    usort($data['snapshots'], fn($a, $b) => strcmp($a['date'] ?? '', $b['date'] ?? ''));
    file_put_contents($jsonFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);

    return $report;
}


/**
 * 2. EXPORT: Speichert alle Snapshots aus $jsonFile als CSV-Datei auf dem Server
 */
function exportSnapshotsToFile(string $jsonFile, string $targetDir = __DIR__): array
{
    $result = array('success' => false, 'message' => '');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['action'] ?? '') !== 'export_csv_file') {
        return $result;
    }

    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
        $result['message'] = "Zielverzeichnis '{$targetDir}' konnte nicht erstellt werden.";
        return $result;
    }

    $data = json_decode(file_get_contents($jsonFile), true) ?? array('snapshots' => array());
    $snapshots = $data['snapshots'] ?? array();

    usort($snapshots, fn($a, $b) => strcmp($a['date'] ?? '', $b['date'] ?? ''));

    $customName = trim($_POST['export_filename'] ?? '');
    if ($customName !== '') {
        $safeName = preg_replace('/[^a-zA-Z0-9_-]+/', '_', pathinfo($customName, PATHINFO_FILENAME));
        $filename = ($safeName ?: 'export') . '.csv';
    } else {
        $filename = 'vermoegen_export_' . date('Y-m-d_His') . '.csv';
    }

    $fullPath = rtrim($targetDir, '/') . '/div/' . $filename;
    $out = fopen($fullPath, 'w');

    if (!$out) {
        $result['message'] = "Datei '{$fullPath}' konnte nicht geschrieben werden (Schreibrechte prüfen).";
        return $result;
    }

    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, array('date', 'bank', 'account', 'balance', 'isin', 'shares', 'price'), ';');

    foreach ($snapshots as $snap) {
        $date = $snap['date'] ?? '';
        $bank = $snap['bank'] ?? '';
        $acc  = $snap['account'] ?? '';

        if (!empty($snap['holdings']) && is_array($snap['holdings'])) {
            foreach ($snap['holdings'] as $h) {
                fputcsv($out, array(
                    $date,
                    $bank,
                    $acc,
                    '',
                    $h['isin'] ?? '',
                    number_format((float) ($h['shares'] ?? 0), 4, ',', ''),
                    number_format((float) ($h['price'] ?? 0), 2, ',', '')
                ), ';');
            }
        } else {
            fputcsv($out, array(
                $date,
                $bank,
                $acc,
                number_format((float) ($snap['balance'] ?? 0), 2, ',', ''),
                '',
                '',
                ''
            ), ';');
        }
    }

    fclose($out);

    $result['success'] = true;
    $result['message'] = "Export erfolgreich gespeichert unter: {$filename}";
    return $result;
}

/**
 * 3. UI-BOX: Rendert Import- und Export-Formular inklusive Statusmeldungen
 */
function renderCsvImportBox(array $report, array $exportResult = array()): void
{
    $isOpen = !empty($report['errors'])
        || ($report['imported'] ?? 0) > 0
        || ($report['updated'] ?? 0) > 0
        || !empty($exportResult['message']);
    ?>
    <details class="card" style="padding: 12px 20px;" <?= $isOpen ? 'open' : '' ?>>
        <summary style="cursor: pointer; font-weight: bold;">CSV-Import & Server-Export</summary>

        <!-- 1. IMPORT-BEREICH -->
        <p style="font-size: 13px; color: #4b5563; margin: 10px 0;">
            Spaltenformat: <code>date;bank;account;balance;isin;shares;price</code> (Depot-Zeilen am selben Tag werden automatisch zusammengefasst).
        </p>

        <form method="POST" enctype="multipart/form-data" style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
            <input type="hidden" name="action" value="import_csv">
            <input type="file" name="csv_file" accept=".csv,text/csv" required>
            <button type="submit">CSV prüfen & importieren</button>
        </form>

        <?php if (!empty($report['errors'])): ?>
            <div style="margin-top: 12px; padding: 10px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 6px; color: #991b1b; font-size: 13px;">
                <strong>Import abgebrochen – folgende Fehler wurden gefunden:</strong>
                <ul style="margin: 6px 0 0 18px; padding: 0;">
                    <?php foreach ($report['errors'] as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php elseif (($report['imported'] ?? 0) > 0 || ($report['updated'] ?? 0) > 0): ?>
            <div style="margin-top: 12px; padding: 10px; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 6px; color: #065f46; font-size: 13px;">
                <strong>Import erfolgreich:</strong> <?= $report['imported'] ?> neue Einträge hinzugefügt, <?= $report['updated'] ?> bestehende aktualisiert.
            </div>
        <?php endif; ?>

        <!-- 2. EXPORT-BEREICH (HIER EINGEFÜGT) -->
        <hr style="border: 0; border-top: 1px solid #e5e7eb; margin: 14px 0;">

        <form method="POST" style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin: 0;">
            <input type="hidden" name="action" value="export_csv_file">
            <input type="text" name="export_filename" placeholder="Dateiname (optional, z. B. backup)" style="min-width: 220px;">
            <button type="submit" class="secondary">In CSV-Datei auf Server speichern</button>
        </form>

        <?php if (!empty($exportResult['message'])): ?>
            <div style="margin-top: 10px; padding: 10px; border-radius: 6px; font-size: 13px; background: <?= $exportResult['success'] ? '#ecfdf5' : '#fef2f2' ?>; color: <?= $exportResult['success'] ? '#065f46' : '#991b1b' ?>; border: 1px solid <?= $exportResult['success'] ? '#a7f3d0' : '#fecaca' ?>;">
                <?= htmlspecialchars($exportResult['message']) ?>
            </div>
        <?php endif; ?>
    </details>
    <?php
}



/**
 * Exportiert alle Snapshots aus $jsonFile als Excel-kompatible CSV-Datei (Semikolon-getrennt)
 */
function processCsvExport(string $jsonFile): void
{
    if (($_GET['action'] ?? '') !== 'export_csv') {
        return;
    }

    $data = json_decode(file_get_contents($jsonFile), true) ?? array('snapshots' => array());
    $snapshots = $data['snapshots'] ?? array();

    usort($snapshots, fn($a, $b) => strcmp($a['date'] ?? '', $b['date'] ?? ''));

    $filename = 'vermoegen_export_' . date('Y-m-d') . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $out = fopen('php://output', 'w');

    // UTF-8 BOM schreiben, damit Excel Umlaute & Sonderzeichen sofort richtig erkennt
    fwrite($out, "\xEF\xBB\xBF");

    // Kopfzeile (identisch zum CSV-Import)
    fputcsv($out, array('date', 'bank', 'account', 'balance', 'isin', 'shares', 'price'), ';');

    foreach ($snapshots as $snap) {
        $date = $snap['date'] ?? '';
        $bank = $snap['bank'] ?? '';
        $acc  = $snap['account'] ?? '';

        if (!empty($snap['holdings']) && is_array($snap['holdings'])) {
            foreach ($snap['holdings'] as $h) {
                $sharesStr = number_format((float) ($h['shares'] ?? 0), 4, ',', '');
                $priceStr  = number_format((float) ($h['price'] ?? 0), 2, ',', '');

                fputcsv($out, array(
                    $date,
                    $bank,
                    $acc,
                    '',
                    $h['isin'] ?? '',
                    $sharesStr,
                    $priceStr
                ), ';');
            }
        } else {
            $balStr = number_format((float) ($snap['balance'] ?? 0), 2, ',', '');
            fputcsv($out, array(
                $date,
                $bank,
                $acc,
                $balStr,
                '',
                '',
                ''
            ), ';');
        }
    }

    fclose($out);
    exit;
}


?>
<!DOCTYPE html>
<!--  Written by Georg Kaufmann -->
<html lang='de'>
<head>
    <title>Finanzen</title>
    <meta charset="utf-8">
    <meta name="author" content="Georg Kaufmann">
    <meta name="description" content="Finanzen, Georg Kaufmann">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="favicon.ico" type="image/x-icon">
    <link href="Finanzen.css" rel="stylesheet">
    <script src="js/Finanzen.js"></script>
    <script src='js/chart.js'></script>
</head>

<body>
<?php 
require_once __DIR__ . '/post_handler.php';
require_once __DIR__ . '/forms.php';
require_once __DIR__ . '/Finanzen.php';
require_once __DIR__ . '/list_Banks.php';
require_once __DIR__ . '/list_Snapshots.php';
require_once __DIR__ . '/plot_banksIndividual.php';
require_once __DIR__ . '/plot_banksSummary.php';
require_once __DIR__ . '/plot_banksPie.php';
require_once __DIR__ . '/import_csv.php';
?>
<!-- ========================================================================= -->
<div class="header">
<h1>Vermögen</h1>
<h1>Summe: <?= number_format($latestNetWorth, 2, ',', '.') ?> €</h1>
<?php
?>
</div>
<!-- ========================================================================= -->
<div class="card">
    <div class="nav-tabs">
        <a href="index.php">Overview</a>
        <a href="index.php?mode=list">Listing</a>
        <a href="index.php?mode=timeline">Timeline</a>
        <a href="index.php?mode=timelines">Timelines</a>
        <a href="index.php?mode=pie">Allocation</a>
        <a href="index.php?mode=edit">Manage</a>
        <a href="index.php?mode=import">Import</a>
        <a href="index.php?mode=export">Export</a>
    </div>
</div>
<!-- ========================================================================= -->
<div class="main">
<?php
    if (!isset($_GET['mode'])){ cash_listBanks($data);}
    if (isset($_GET['mode']) and $_GET['mode']=='list'){ cash_ListSnapshots($data);}
    if (isset($_GET['mode']) and $_GET['mode']=='timeline'){ cash_renderBankChart($data);}
    if (isset($_GET['mode']) and $_GET['mode']=='timelines'){ cash_renderBankBreakdownCharts($data);}
    if (isset($_GET['mode']) and $_GET['mode']=='pie'){ cash_renderBankAllocationPie($data);}
    if (isset($_GET['mode']) and $_GET['mode']=='edit'){ renderAddAccountForm($data);renderSnapshotForm($data);}
    if (isset($_GET['mode']) and $_GET['mode']=='import'){ importCsv($jsonFile);}
    if (isset($_GET['mode']) and $_GET['mode']=='export'){ exportCsv($jsonFile);}
?>
</div>
<!-- ========================================================================= -->
<div class="footer">
[Impressum][Datensch(m)utz]
</div>
</body>
</html>
<?php
function cash_listBanks(array $data): void
{
    $banks = $data['banks'] ?? array();
    $snapshots = $data['snapshots'] ?? array();

    // 1. Chronologisch sortieren, damit wir pro Bank & Konto den aktuellsten Stand erhalten
    $sortedSnapshots = $snapshots;
    usort($sortedSnapshots, fn($a, $b) => strcmp($a['date'] ?? '', $b['date'] ?? ''));

    $latestByAccount = array(); // [bank][account] => ['balance' => float, 'date' => string, 'holdings' => array]

    foreach ($sortedSnapshots as $s) {
        $bank = $s['bank'] ?? '';
        $acc = $s['account'] ?? '';
        $date = $s['date'] ?? '';

        if (!empty($s['holdings']) && is_array($s['holdings'])) {
            $balance = 0.0;
            foreach ($s['holdings'] as $h) {
                $balance += round((float) ($h['shares'] ?? 0) * (float) ($h['price'] ?? 0), 2);
            }
        } else {
            $balance = (float) ($s['balance'] ?? 0.0);
        }

        $latestByAccount[$bank][$acc] = array(
            'balance' => round($balance, 2),
            'date' => $date,
            'holdings' => $s['holdings'] ?? array()
        );
    }

    // 2. Bank-Summen und Gesamtvermögen vorberechnen (für Prozentanteile)
    $bankTotals = array();
    $grandTotal = 0.0;

    foreach ($banks as $bankName => $bankData) {
        $sum = 0.0;
        foreach (($bankData['accounts'] ?? array()) as $accId => $info) {
            $sum += $latestByAccount[$bankName][$accId]['balance'] ?? 0.0;
        }
        $bankTotals[$bankName] = round($sum, 2);
        $grandTotal += $sum;
    }
    $grandTotal = round($grandTotal, 2);

    $typeLabels = array(
        'checking' => 'Girokonto / Cash',
        'savings' => 'Tagesgeld / Festgeld',
        'depot' => 'Wertpapier-Depot'
    );
    ?>
    <div class="card" style="overflow-x: auto;">
        <h3 style="margin-top: 0;">Vermögensübersicht nach Banken & Konten</h3>
        <table>
            <thead>
                <tr>
                    <th>Bank / Konto</th>
                    <th>Typ</th>
                    <th>Letzter Stand</th>
                    <th style="text-align: right;">Anteil</th>
                    <th style="text-align: right;">Betrag</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($banks)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; color: #6b7280;">
                            Noch keine Banken oder Konten angelegt.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($banks as $bankName => $bankData): ?>
                        <?php
                            $bTotal = $bankTotals[$bankName] ?? 0.0;
                            $bShare = $grandTotal > 0 ? ($bTotal / $grandTotal) * 100 : 0.0;
                        ?>
                        <!-- Hauptkategorie: Bank -->
                        <tr style="background: #f3f4f6; font-weight: bold;">
                            <td colspan="3" style="font-size: 15px; color: #111827;">
                                <?= htmlspecialchars($bankName) ?>
                            </td>
                            <td style="text-align: right; color: #4b5563;">
                                <?= number_format($bShare, 1, ',', '.') ?> %
                            </td>
                            <td style="text-align: right; font-size: 15px; color: #111827;">
                                <?= number_format($bTotal, 2, ',', '.') ?> €
                            </td>
                        </tr>

                        <!-- Unterkategorien: Konten dieser Bank -->
                        <?php foreach (($bankData['accounts'] ?? array()) as $accId => $info): ?>
                            <?php
                                $accEntry = $latestByAccount[$bankName][$accId] ?? null;
                                $accVal = $accEntry['balance'] ?? 0.0;
                                $accDate = $accEntry['date'] ?? '–';
                                $accShare = $grandTotal > 0 ? ($accVal / $grandTotal) * 100 : 0.0;
                                $accColor = $info['color'] ?? '#3b82f6';
                                $accType = $typeLabels[$info['type'] ?? 'checking'] ?? ($info['type'] ?? '');
                            ?>
                            <tr>
                                <td style="padding-left: 28px;">
                                    <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: <?= htmlspecialchars($accColor) ?>; margin-right: 8px;"></span>
                                    <?= htmlspecialchars($info['name'] ?? $accId) ?>
                                </td>
                                <td style="font-size: 13px; color: #6b7280;">
                                    <?= htmlspecialchars($accType) ?>
                                </td>
                                <td style="font-size: 13px; color: #6b7280;">
                                    <?= htmlspecialchars($accDate) ?>
                                </td>
                                <td style="text-align: right; font-size: 13px; color: #6b7280;">
                                    <?= number_format($accShare, 1, ',', '.') ?> %
                                </td>
                                <td style="text-align: right;">
                                    <?= number_format($accVal, 2, ',', '.') ?> €
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>

                    <!-- Gesamtsumme unten -->
                    <tr style="background: #e5e7eb; font-weight: bold; border-top: 2px solid #9ca3af;">
                        <td colspan="3">Gesamtvermögen</td>
                        <td style="text-align: right;">100,0 %</td>
                        <td style="text-align: right; font-size: 16px;">
                            <?= number_format($grandTotal, 2, ',', '.') ?> €
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}
?>
<?php
// ==================================
// ==================================
function cash_Overview($data){
    foreach ($data['banks'] as $bank => $accounts){
        echo "Bank: ".$bank."<br>";
        foreach ($data['banks'][$bank]['accounts'] as $account => $details){
            echo "Account: ".$account." Name: ".$details['name']."<br>";
        }
    }
    return;
}

// ==================================
// List all snapshot entries
// ==================================
function cash_ListSnapshots(array $data) {
    $snapshots = $data['snapshots'] ?? array();
    $banks = $data['banks'] ?? array();

    // Chronologisch sortieren (älteste zuerst), danach für die Anzeige umkehren
    usort($snapshots, fn($a, $b) => strcmp($a['date'] ?? '', $b['date'] ?? ''));
    $reversedSnapshots = array_reverse($snapshots);
    ?>
    <div class="card" style="overflow-x: auto;">
        <h3 style="margin-top: 0;">Historie aller Einträge</h3>
        <table>
            <thead>
                <tr>
                    <th>Datum</th>
                    <th>Bank</th>
                    <th>Konto / Depot</th>
                    <th>Details (ETFs)</th>
                    <th style="text-align: right;">Betrag</th>
                    <th style="text-align: center;">Aktion</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reversedSnapshots)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: #6b7280;">
                            Noch keine Einträge vorhanden.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($reversedSnapshots as $snap): ?>
                        <?php
                            $bName = $snap['bank'] ?? '';
                            $aKey = $snap['account'] ?? '';
                            $accName = $banks[$bName]['accounts'][$aKey]['name'] ?? $aKey;

                            // Betrag berechnen (bei Depot aus Holdings, sonst aus balance)
                            if (!empty($snap['holdings']) && is_array($snap['holdings'])) {
                                $totalBalance = 0.0;
                                foreach ($snap['holdings'] as $h) {
                                    $totalBalance += round((float) ($h['shares'] ?? 0) * (float) ($h['price'] ?? 0), 2);
                                }
                            } else {
                                $totalBalance = (float) ($snap['balance'] ?? 0.0);
                            }
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($snap['date'] ?? '') ?></td>
                            <td><strong><?= htmlspecialchars($bName) ?></strong></td>
                            <td><?= htmlspecialchars($accName) ?></td>
                            <td style="font-size: 13px; color: #4b5563;">
                                <?php if (!empty($snap['holdings']) && is_array($snap['holdings'])): ?>
                                    <?php foreach ($snap['holdings'] as $h): ?>
                                        <div>
                                            <?= htmlspecialchars($h['isin'] ?? '') ?>:
                                            <?= number_format((float) ($h['shares'] ?? 0), 4, ',', '.') ?> Stk. ×
                                            <?= number_format((float) ($h['price'] ?? 0), 2, ',', '.') ?> €
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    –
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right; font-weight: bold;">
                                <?= number_format($totalBalance, 2, ',', '.') ?> €
                            </td>
                            <td style="text-align: center;">
                                <form method="POST" style="margin: 0;" onsubmit="return confirm('Eintrag vom <?= htmlspecialchars($snap['date'] ?? '') ?> wirklich löschen?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="date" value="<?= htmlspecialchars($snap['date'] ?? '') ?>">
                                    <input type="hidden" name="bank" value="<?= htmlspecialchars($bName) ?>">
                                    <input type="hidden" name="account" value="<?= htmlspecialchars($aKey) ?>">
                                    <button type="submit" class="danger">Löschen</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}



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
<?php

function handlePostRequests(string $jsonFile): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    $data = json_decode(file_get_contents($jsonFile), true);
    if (!is_array($data)) {
        $data = array('banks' => array(), 'snapshots' => array());
    }
    $data['banks'] = $data['banks'] ?? array();
    $data['snapshots'] = $data['snapshots'] ?? array();

    $action = $_POST['action'] ?? '';

    // 1. Neues Konto oder Depot unter einer Bank anlegen
    if ($action === 'add_account') {
        $bankSelect = trim($_POST['bank_select'] ?? '');
        $newBankName = trim($_POST['new_bank_name'] ?? '');
        $bankName = ($bankSelect === '__new__' || $bankSelect === '') ? $newBankName : $bankSelect;

        $accName = trim($_POST['acc_name'] ?? '');
        $accType = $_POST['acc_type'] ?? 'checking';
        $accColor = $_POST['acc_color'] ?? '#3b82f6';

        if ($bankName !== '' && $accName !== '') {
            if (!isset($data['banks'][$bankName])) {
                $data['banks'][$bankName] = array('accounts' => array());
            }

            // Eindeutige Konto-ID aus dem Namen erzeugen
            $baseId = preg_replace('/[^a-zA-Z0-9]+/', '_', $accName);
            $baseId = trim($baseId, '_') ?: 'account';
            $accId = $baseId;
            $counter = 2;
            while (isset($data['banks'][$bankName]['accounts'][$accId])) {
                $accId = $baseId . '_' . $counter++;
            }

            $data['banks'][$bankName]['accounts'][$accId] = array(
                'name' => $accName,
                'type' => in_array($accType, array('checking', 'savings', 'depot')) ? $accType : 'checking',
                'color' => $accColor
            );

            saveJsonData($jsonFile, $data);
        }
        redirectAfterPost();
    }

    // 2. Neuen Kontostand oder Depot-Snapshot speichern / überschreiben
    if ($action === 'save_snapshot') {
        $date = $_POST['date'] ?? date('Y-m-d');
        $bankAccount = $_POST['bank_account'] ?? ''; // Format: "BankName::AccountId"
        $parts = explode('::', $bankAccount, 2);
        $bankName = $parts[0] ?? '';
        $accId = $parts[1] ?? '';

        if ($bankName !== '' && $accId !== '' && isset($data['banks'][$bankName]['accounts'][$accId])) {
            $accType = $data['banks'][$bankName]['accounts'][$accId]['type'] ?? 'checking';

            $newEntry = array(
                'date' => $date,
                'bank' => $bankName,
                'account' => $accId
            );

            if ($accType === 'depot') {
                // Bei Depots NUR holdings speichern (ohne redundantes balance-Feld)
                $holdingsJson = $_POST['holdings_json'] ?? '';
                $parsedHoldings = json_decode($holdingsJson, true);
                $holdings = array();

                if (is_array($parsedHoldings)) {
                    foreach ($parsedHoldings as $i => $item) {
                        $shares = (float) ($item['shares'] ?? 0);
                        $price = (float) ($item['price'] ?? 0);
                        $isin = trim($item['isin'] ?? '');

                        if ($shares > 0 && $price > 0) {
                            $holdings[] = array(
                                'isin' => $isin !== '' ? $isin : 'ETF-' . ($i + 1),
                                'shares' => $shares,
                                'price' => $price
                            );
                        }
                    }
                }
                $newEntry['holdings'] = $holdings;
            } else {
                // Bei Cash-Konten nur balance speichern
                $balance = (float) ($_POST['balance'] ?? 0);
                $newEntry['balance'] = round($balance, 2);
            }

            // Vorhandenen Eintrag für dasselbe Datum + Bank + Konto aktualisieren
            $updated = false;
            foreach ($data['snapshots'] as &$snap) {
                if (
                    ($snap['date'] ?? '') === $date &&
                    ($snap['bank'] ?? '') === $bankName &&
                    ($snap['account'] ?? '') === $accId
                ) {
                    $snap = $newEntry;
                    $updated = true;
                    break;
                }
            }
            unset($snap);

            if (!$updated) {
                $data['snapshots'][] = $newEntry;
            }

            usort($data['snapshots'], fn($a, $b) => strcmp($a['date'] ?? '', $b['date'] ?? ''));
            saveJsonData($jsonFile, $data);
        }
        redirectAfterPost();
    }

    // 3. Bestehenden Eintrag löschen (wird vom Löschen-Button in der Historie genutzt)
    if ($action === 'delete') {
        $delDate = $_POST['date'] ?? '';
        $delBank = $_POST['bank'] ?? '';
        $delAcc = $_POST['account'] ?? '';

        $data['snapshots'] = array_values(array_filter(
            $data['snapshots'],
            fn($s) => !(
                ($s['date'] ?? '') === $delDate &&
                ($s['bank'] ?? '') === $delBank &&
                ($s['account'] ?? '') === $delAcc
            )
        ));

        saveJsonData($jsonFile, $data);
        redirectAfterPost();
    }
}

function saveJsonData(string $jsonFile, array $data): void
{
    file_put_contents($jsonFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

// Diese Funktion ersetzt die bisherige redirectAfterPost()-Funktion ganz unten:
function redirectAfterPost(): void
{
    if (!headers_sent()) {
        header('Location: ' . $_SERVER['REQUEST_URI']);
    } else {
        echo '<script>window.location.href = ' . json_encode($_SERVER['REQUEST_URI']) . ';</script>';
    }
    exit;
}

?>
