<?php
declare(strict_types=1);

class PortfolioEngine {
    private string $downloadDir;
    private string $preferredSuffix;
    private string $isinMapFile;
    private array $isinMap = array();
    private array $errors = array();
    private array $cacheStats = array('hits' => 0, 'misses' => 0);
    private bool $forceRefresh;

    public function __construct(string $downloadDir, string $preferredSuffix = '.DE', bool $forceRefresh = false) {
        $this->downloadDir     = rtrim($downloadDir, '/');
        $this->preferredSuffix = $preferredSuffix;
        $this->forceRefresh    = $forceRefresh;
        $this->isinMapFile     = "{$this->downloadDir}/isin_map.json";

        if (!is_dir($this->downloadDir)) {
            mkdir($this->downloadDir, 0755, true);
        }

        if (file_exists($this->isinMapFile)) {
            $decoded = json_decode((string)file_get_contents($this->isinMapFile), true);
            if (is_array($decoded)) {
                $this->isinMap = $decoded;
            }
        }
    }

    public function getErrors(): array {
        return $this->errors;
    }

    public function getCacheStats(): array {
        return $this->cacheStats;
    }

    public function calculatePortfolio(array $holdings, string $endDate): array {
        $positions = array();
        $allDates  = array();

        foreach ($holdings as $item) {
            $isin      = trim($item['isin']);
            $startDate = $item['start_date'];
            $shares    = (float)$item['shares'];

            $resolved = $this->resolveIsinToTicker($isin);
            if (!$resolved) {
                $this->errors[] = "Could not resolve ISIN: {$isin}";
                continue;
            }

            $symbol = $resolved['symbol'];
            $name   = $resolved['name'];

            $history = $this->getHistory($isin, $symbol, $startDate, $endDate);

            if (empty($history)) {
                continue;
            }

            $tradingDates    = array_keys($history);
            $actualStartDate = reset($tradingDates);
            $actualEndDate   = end($tradingDates);
            $initialPrice    = $history[$actualStartDate];
            $latestPrice     = $history[$actualEndDate];

            $investedAmount  = $shares * $initialPrice;
            $currentValue    = $shares * $latestPrice;
            $profitLoss      = $currentValue - $investedAmount;
            $returnPct       = $investedAmount > 0 ? ($profitLoss / $investedAmount) * 100 : 0.0;

            $positions[$isin] = array(
                'isin'              => $isin,
                'symbol'            => $symbol,
                'name'              => $name,
                'shares'            => $shares,
                'requested_start'   => $startDate,
                'actual_start_date' => $actualStartDate,
                'actual_end_date'   => $actualEndDate,
                'start_price'       => $initialPrice,
                'end_price'         => $latestPrice,
                'invested_amount'   => $investedAmount,
                'current_value'     => $currentValue,
                'profit_loss'       => $profitLoss,
                'return_pct'        => $returnPct,
                'prices'            => $history,
            );

            foreach ($tradingDates as $d) {
                $allDates[$d] = true;
            }
        }

        $sortedDates = array_keys($allDates);
        sort($sortedDates);

        $timeSeries      = array();
        $lastKnownPrices = array();

        foreach ($sortedDates as $date) {
            $dailyTotalValue    = 0.0;
            $dailyTotalInvested = 0.0;
            $breakdown          = array();

            foreach ($positions as $isin => $pos) {
                if ($date < $pos['actual_start_date']) {
                    $breakdown[$isin] = null;
                    continue;
                }

                if (isset($pos['prices'][$date])) {
                    $lastKnownPrices[$isin] = $pos['prices'][$date];
                }

                $price         = $lastKnownPrices[$isin] ?? 0.0;
                $positionValue = $pos['shares'] * $price;

                $dailyTotalValue    += $positionValue;
                $dailyTotalInvested += $pos['invested_amount'];

                $breakdown[$isin] = array(
                    'price' => $price,
                    'value' => $positionValue,
                );
            }

            $dailyPnL       = $dailyTotalValue - $dailyTotalInvested;
            $dailyReturnPct = $dailyTotalInvested > 0 ? ($dailyPnL / $dailyTotalInvested) * 100 : 0.0;

            $timeSeries[$date] = array(
                'date'           => $date,
                'total_invested' => $dailyTotalInvested,
                'total_value'    => $dailyTotalValue,
                'profit_loss'    => $dailyPnL,
                'return_pct'     => $dailyReturnPct,
                'holdings'       => $breakdown,
            );
        }

        return array(
            'positions'   => $positions,
            'time_series' => $timeSeries,
        );
    }

    private function getHistory(string $isin, string $symbol, string $startDate, string $endDate): array {
        $csvPath = "{$this->downloadDir}/{$isin}_{$symbol}.csv";

        if (!$this->forceRefresh && file_exists($csvPath)) {
            $cached = $this->readCsvHistory($csvPath);

            if (!empty($cached)) {
                $cachedDates     = array_keys($cached);
                $cachedFirstDate = reset($cachedDates);
                $cachedLastDate  = end($cachedDates);

                $startCovers       = strtotime($cachedFirstDate) <= strtotime($startDate . ' +5 days');
                $fileModifiedToday = date('Y-m-d', filemtime($csvPath)) === date('Y-m-d');
                $endCovers         = ($cachedLastDate >= $endDate) || $fileModifiedToday;

                if ($startCovers && $endCovers) {
                    $this->cacheStats['hits']++;
                    return $this->filterDateRange($cached, $startDate, $endDate);
                }
            }
        }

        $this->cacheStats['misses']++;
        $period1    = strtotime($startDate . ' 00:00:00 UTC');
        $period2    = strtotime(max($endDate, date('Y-m-d')) . ' 23:59:59 UTC');
        $downloaded = $this->fetchAndSaveCsv($csvPath, $isin, $symbol, $period1, $period2);

        return $this->filterDateRange($downloaded, $startDate, $endDate);
    }

    private function readCsvHistory(string $csvPath): array {
        $history = array();
        if (($handle = fopen($csvPath, 'r')) !== false) {
            fgetcsv($handle);
            while (($row = fgetcsv($handle)) !== false) {
                $dateVal  = array_shift($row);
                $priceVal = array_shift($row);
                if ($dateVal !== null && $priceVal !== null && $dateVal !== '') {
                    $history[$dateVal] = (float)$priceVal;
                }
            }
            fclose($handle);
        }
        return $history;
    }

    private function filterDateRange(array $history, string $startDate, string $endDate): array {
        return array_filter(
            $history,
            fn(string $date): bool => $date >= $startDate && $date <= $endDate,
            ARRAY_FILTER_USE_KEY
        );
    }

    private function resolveIsinToTicker(string $isin): ?array {
        $cacheKey = "{$isin}_{$this->preferredSuffix}";

        if (!$this->forceRefresh && isset($this->isinMap[$cacheKey])) {
            return $this->isinMap[$cacheKey];
        }

        $host = 'https://' . 'query2.finance.' . 'yahoo.com';
        $path = '/v1/finance/search?q=' . urlencode($isin) . '&quotesCount=10&newsCount=0';
        $res  = $this->httpGet($host . $path);

        if ($res['code'] !== 200 || !$res['body']) {
            return null;
        }

        $data   = json_decode($res['body'], true);
        $quotes = $data['quotes'] ?? array();

        if (empty($quotes)) {
            return null;
        }

        $resolved = null;
        foreach ($quotes as $q) {
            if (!empty($q['symbol']) && str_ends_with($q['symbol'], $this->preferredSuffix)) {
                $resolved = array(
                    'symbol' => $q['symbol'],
                    'name'   => $q['shortname'] ?? $q['longname'] ?? $isin,
                );
                break;
            }
        }

        if ($resolved === null) {
            $firstQuote = reset($quotes);
            $resolved = array(
                'symbol' => $firstQuote['symbol'],
                'name'   => $firstQuote['shortname'] ?? $firstQuote['longname'] ?? $isin,
            );
        }

        $this->isinMap[$cacheKey] = $resolved;
        file_put_contents($this->isinMapFile, json_encode($this->isinMap, JSON_PRETTY_PRINT));

        return $resolved;
    }

    private function fetchAndSaveCsv(string $csvPath, string $isin, string $symbol, int $period1, int $period2): array {
        $host = 'https://' . 'query1.finance.' . 'yahoo.com';
        $path = '/v8/finance/chart/' . urlencode($symbol) . "?period1={$period1}&period2={$period2}&interval=1d";
        $res  = $this->httpGet($host . $path);

        if ($res['code'] !== 200 || !$res['body']) {
            $this->errors[] = "{$isin} ({$symbol}): HTTP {$res['code']} ({$res['error']})";
            return array();
        }

        $json       = json_decode($res['body'], true);
        $resultList = $json['chart']['result'] ?? array();
        $result     = is_array($resultList) ? reset($resultList) : null;

        if (!$result || empty($result['timestamp'])) {
            $apiErr = $json['chart']['error']['description'] ?? 'No price data returned';
            $this->errors[] = "{$isin} ({$symbol}): {$apiErr}";
            return array();
        }

        $timestamps = $result['timestamp'];
        $quoteList  = $result['indicators']['quote'] ?? array();
        $firstQuote = is_array($quoteList) ? reset($quoteList) : array();
$closes     = $firstQuote['close'] ?? array();
$csvFile = fopen($csvPath, 'w');
fputcsv($csvFile, array('Date', 'Close', 'ISIN', 'Ticker'));
$history = array();
foreach ($timestamps as $idx => $ts) {
$price = $closes[$idx] ?? null;
if ($price === null) {
continue;
}
$date         = date('Y-m-d', $ts);
$roundedPrice = round((float)$price, 4);
$history[$date] = $roundedPrice;
fputcsv($csvFile, array($date, $roundedPrice, $isin, $symbol));
}
fclose($csvFile);
return $history;
}
private function httpGet(string $url): array {
$ch = curl_init();
curl_setopt_array($ch, array(
CURLOPT_URL            => $url,
CURLOPT_RETURNTRANSFER => true,
CURLOPT_FOLLOWLOCATION => true,
CURLOPT_HTTPHEADER     => array(
'Accept: application/json',
'Accept-Language: en-US,en;q=0.9',
),
CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
CURLOPT_TIMEOUT        => 15,
));
$body = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err  = curl_error($ch);
curl_close($ch);
return array('body' => $body, 'code' => $code, 'error' => $err);
}
}
