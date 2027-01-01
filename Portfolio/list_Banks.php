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
