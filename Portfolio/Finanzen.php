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
