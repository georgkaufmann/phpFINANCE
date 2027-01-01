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
