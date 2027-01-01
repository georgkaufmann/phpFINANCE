// <?php
// 1. POST-Aktionen verarbeiten
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'save_snapshot';

    // A) Bestehenden Eintrag löschen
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

        file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }

    // B) Neues Konto / Depot unter einer Bank anlegen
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

            file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
        }

        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }

    // C) Neuen Kontostand oder Depot-Snapshot speichern
    if ($action === 'save_snapshot') {
        $date = $_POST['date'] ?? date('Y-m-d');
        $bankAccount = $_POST['bank_account'] ?? '';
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
                $balance = (float) ($_POST['balance'] ?? 0);
                $newEntry['balance'] = round($balance, 2);
            }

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

            usort($data['snapshots'], fn($a, $b) => strcmp($a['date'], $b['date']));
            file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
        }

        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
}

?>
