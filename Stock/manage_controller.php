<?php
declare(strict_types=1);

require_once __DIR__ . '/PortfolioEngine.php';

//$holdingsFile = __DIR__ . '/holdings.php';
//$config       = file_exists($holdingsFile)
//    ? require $holdingsFile
//    : ['end_date' => date('Y-m-d'), 'preferred_suffix' => '.DE', 'holdings' => []];
require_once __DIR__ . '/portfolio_loader.php';
$holdingsFile = $activePortfolioPath;

$message     = null;
$messageType = 'success';

// Load existing ISIN -> Ticker/Name map from cache for display
$isinMapFile = __DIR__ . '/div/etf_data/isin_map.json';
$isinMap     = file_exists($isinMapFile)
    ? (json_decode((string)file_get_contents($isinMapFile), true) ?: [])
    : [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $preferredSuffix = trim((string)($_POST['preferred_suffix'] ?? '.DE'));
    if ($preferredSuffix !== '' && $preferredSuffix[0] !== '.') {
        $preferredSuffix = '.' . $preferredSuffix;
    }

    $useDynamicToday = isset($_POST['use_dynamic_today']) && $_POST['use_dynamic_today'] === '1';
    $fixedEndDate    = trim((string)($_POST['end_date'] ?? date('Y-m-d')));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fixedEndDate)) {
        $fixedEndDate = date('Y-m-d');
    }

    $isins      = $_POST['isin'] ?? [];
    $startDates = $_POST['start_date'] ?? [];
    $sharesList = $_POST['shares'] ?? [];
    $notes      = $_POST['note'] ?? [];

    $newHoldings = [];
    $errors      = [];

    foreach ($isins as $idx => $rawIsin) {
        $isin      = strtoupper(trim((string)$rawIsin));
        $startDate = trim((string)($startDates[$idx] ?? ''));
        // Support both dot and comma decimals (e.g., German "25,5" -> 25.5)
        $sharesRaw = str_replace(',', '.', trim((string)($sharesList[$idx] ?? '0')));
        $shares    = (float)$sharesRaw;
        $note      = trim((string)($notes[$idx] ?? ''));

        // Skip completely empty rows
        if ($isin === '' && $shares <= 0) {
            continue;
        }

        if (!preg_match('/^[A-Z0-9]{12}$/', $isin)) {
            $errors[] = "Row " . ($idx + 1) . ": Invalid ISIN '{$isin}' (must be 12 alphanumeric characters).";
            continue;
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            $errors[] = "Row " . ($idx + 1) . " ({$isin}): Invalid start date '{$startDate}'.";
            continue;
        }

        if ($shares <= 0) {
            $errors[] = "Row " . ($idx + 1) . " ({$isin}): Shares must be greater than 0.";
            continue;
        }

        $newHoldings[] = [
            'isin'       => $isin,
            'start_date' => $startDate,
            'shares'     => $shares,
            'note'       => $note,
        ];
    }

    if (!empty($errors)) {
        $message     = implode('<br>', array_map('htmlspecialchars', $errors));
        $messageType = 'error';
        // Keep submitted values in form so user does not lose edits
        $config = [
            'end_date'         => $useDynamicToday ? date('Y-m-d') : $fixedEndDate,
            'preferred_suffix' => $preferredSuffix,
            'holdings'         => $newHoldings,
        ];
    } else {
        // Build clean, human-readable PHP source for holdings.php
        $endDateExport = $useDynamicToday
            ? "date('Y-m-d')"
            : "'" . addslashes($fixedEndDate) . "'";

        $php  = "<?php\n";
        $php .= "// holdings.php - Shared portfolio configuration (updated via manage.php)\n";
        $php .= "return [\n";
        $php .= "    'end_date'         => {$endDateExport},\n";
        $php .= "    'preferred_suffix' => '" . addslashes($preferredSuffix) . "',\n";
        $php .= "    'holdings'         => [\n";

        foreach ($newHoldings as $item) {
            $comment = $item['note'] !== '' ? " // " . str_replace(["\r", "\n"], ' ', $item['note']) : '';
            $php .= "        [\n";
            $php .= "            'isin'       => '" . addslashes($item['isin']) . "',{$comment}\n";
            $php .= "            'start_date' => '" . addslashes($item['start_date']) . "',\n";
            $php .= "            'shares'     => " . rtrim(rtrim(number_format($item['shares'], 6, '.', ''), '0'), '.') . ",\n";
            $php .= "        ],\n";
        }

        $php .= "    ],\n";
        $php .= "];\n";

        if (file_put_contents($holdingsFile, $php, LOCK_EX) !== false) {
            $message     = "Saved " . count($newHoldings) . " holding(s) to <code>holdings.php</code>.";
            $messageType = 'success';
            $config      = require $holdingsFile;
        } else {
            $message     = "Failed to write to <code>holdings.php</code>. Check file permissions.";
            $messageType = 'error';
        }
    }
}

// Detect whether holdings.php currently uses dynamic date('Y-m-d')
$rawFileContent = file_exists($holdingsFile) ? (string)file_get_contents($holdingsFile) : '';
$isDynamicToday = str_contains($rawFileContent, "date('Y-m-d')") || str_contains($rawFileContent, 'date("Y-m-d")');
$suffix         = $config['preferred_suffix'] ?? '.DE';
$holdings       = $config['holdings'] ?? [];

