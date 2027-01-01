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
