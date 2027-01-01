<!DOCTYPE html>
<!--  Written by Georg Kaufmann -->
<html lang='de'>
<head>
    <title>Finanzen</title>
    <meta charset="utf-8">
    <meta name="author" content="Georg Kaufmann">
    <meta name="description" content="Finanzen, Georg Kaufmann">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="favicon.ico" type="image/x-icon">
    <link href="Finanzen.css" rel="stylesheet">
    <script src="js/Finanzen.js"></script>
    <script src='js/chart.js'></script>
</head>

<body>
<?php 
require_once __DIR__ . '/post_handler.php';
require_once __DIR__ . '/forms.php';
require_once __DIR__ . '/Finanzen.php';
require_once __DIR__ . '/list_Banks.php';
require_once __DIR__ . '/list_Snapshots.php';
require_once __DIR__ . '/plot_banksIndividual.php';
require_once __DIR__ . '/plot_banksSummary.php';
require_once __DIR__ . '/plot_banksPie.php';
require_once __DIR__ . '/import_csv.php';
?>
<!-- ========================================================================= -->
<div class="header">
<h1>Vermögen</h1>
<h1>Summe: <?= number_format($latestNetWorth, 2, ',', '.') ?> €</h1>
<?php
?>
</div>
<!-- ========================================================================= -->
<div class="card">
    <div class="nav-tabs">
        <a href="index.php">Overview</a>
        <a href="index.php?mode=list">Listing</a>
        <a href="index.php?mode=timeline">Timeline</a>
        <a href="index.php?mode=timelines">Timelines</a>
        <a href="index.php?mode=pie">Allocation</a>
        <a href="index.php?mode=edit">Manage</a>
        <a href="index.php?mode=import">Import</a>
        <a href="index.php?mode=export">Export</a>
    </div>
</div>
<!-- ========================================================================= -->
<div class="main">
<?php
    if (!isset($_GET['mode'])){ cash_listBanks($data);}
    if (isset($_GET['mode']) and $_GET['mode']=='list'){ cash_ListSnapshots($data);}
    if (isset($_GET['mode']) and $_GET['mode']=='timeline'){ cash_renderBankChart($data);}
    if (isset($_GET['mode']) and $_GET['mode']=='timelines'){ cash_renderBankBreakdownCharts($data);}
    if (isset($_GET['mode']) and $_GET['mode']=='pie'){ cash_renderBankAllocationPie($data);}
    if (isset($_GET['mode']) and $_GET['mode']=='edit'){ renderAddAccountForm($data);renderSnapshotForm($data);}
    if (isset($_GET['mode']) and $_GET['mode']=='import'){ importCsv($jsonFile);}
    if (isset($_GET['mode']) and $_GET['mode']=='export'){ exportCsv($jsonFile);}
?>
</div>
<!-- ========================================================================= -->
<div class="footer">
[Impressum][Datensch(m)utz]
</div>
</body>
</html>
