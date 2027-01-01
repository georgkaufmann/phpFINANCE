<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Discover all holdings*.php files in the project root
$availablePortfolios = [];
foreach (glob(__DIR__ . '/holdings*.php') ?: [] as $filePath) {
    $fileName = basename($filePath);
    // Create a clean display label: holdings-georg.php -> Georg, holdings.php -> Default
    $slug  = preg_replace('/^holdings-?|\.php$/', '', $fileName);
    $label = $slug === '' ? 'Default (holdings.php)' : ucwords(str_replace(['-', '_'], ' ', $slug));
    $availablePortfolios[$fileName] = [
        'file'  => $fileName,
        'path'  => $filePath,
        'label' => $label,
    ];
}

// Fallback if no holdings*.php exists yet
if (empty($availablePortfolios)) {
    $availablePortfolios['holdings.php'] = [
        'file'  => 'holdings.php',
        'path'  => __DIR__ . '/holdings.php',
        'label' => 'Default (holdings.php)',
    ];
}

// Handle switching via ?portfolio=holdings-georg.php
if (isset($_GET['portfolio']) && isset($availablePortfolios[$_GET['portfolio']])) {
    $_SESSION['active_portfolio'] = $_GET['portfolio'];
}

$activePortfolioFile = $_SESSION['active_portfolio'] ?? 'holdings.php';
if (!isset($availablePortfolios[$activePortfolioFile])) {
    $activePortfolioFile = array_key_first($availablePortfolios);
}

$activePortfolioPath = $availablePortfolios[$activePortfolioFile]['path'];
$config = file_exists($activePortfolioPath)
    ? require $activePortfolioPath
    : ['end_date' => date('Y-m-d'), 'preferred_suffix' => '.DE', 'holdings' => []];

/**
 * Helper to render the portfolio switcher dropdown anywhere in your navigation bar.
 */
function renderPortfolioSwitcher(array $availablePortfolios, string $activePortfolioFile): string
{
    $html  = '<form method="GET" style="display:inline-flex; align-items:center; gap:0.4rem; margin:0;">';
    // Preserve other GET parameters (like ?benchmark=...) when switching portfolios
    foreach ($_GET as $key => $val) {
        if ($key !== 'portfolio' && $key !== 'refresh' && is_string($val)) {
            $html .= '<input type="hidden" name="' . htmlspecialchars($key) . '" value="' . htmlspecialchars($val) . '">';
        }
    }
    $html .= '<label for="portfolioSelect" style="font-size:0.85rem; font-weight:600; color:#334155;">Portfolio:</label>';
    $html .= '<select id="portfolioSelect" name="portfolio" onchange="this.form.submit()" style="padding:0.35rem 0.6rem; border:1px solid #cbd5e1; border-radius:6px; font-size:0.85rem; background:#fff; font-weight:600; color:#0f172a;">';
    foreach ($availablePortfolios as $file => $info) {
        $selected = $file === $activePortfolioFile ? ' selected' : '';
        $html .= '<option value="' . htmlspecialchars($file) . '"' . $selected . '>' . htmlspecialchars($info['label']) . '</option>';
    }
    $html .= '</select>';
    $html .= '</form>';
    return $html;
}

