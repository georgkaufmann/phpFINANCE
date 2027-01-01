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
