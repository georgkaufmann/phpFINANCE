<?php
// holdings.php - Shared portfolio configuration
return [
    'end_date'         => date('Y-m-d'),
    'preferred_suffix' => '.DE',
    'holdings'         => [
        [
            'isin'       => 'IE00B4L5Y983', // iShares Core MSCI World
            'start_date' => '2024-01-15',
            'shares'     => 25.5,
        ],
        [
            'isin'       => 'IE00BK5BQT80', // Vanguard FTSE All-World
            'start_date' => '2024-06-03',
            'shares'     => 40.0,
        ],
        [
            'isin'       => 'IE00B5BMR087', // iShares Core S&P 500
            'start_date' => '2025-01-10',
            'shares'     => 10.0,
        ],
    ],
];
