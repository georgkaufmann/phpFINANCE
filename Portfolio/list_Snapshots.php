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



