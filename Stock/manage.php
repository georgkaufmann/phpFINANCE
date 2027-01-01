<?php require_once __DIR__ . '/manage_controller.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Portfolio Holdings</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; margin: 2rem; background: #f8fafc; color: #0f172a; }
        .container { max-width: 1150px; margin: auto; }
        .meta { color: #475569; margin-bottom: 1.5rem; font-size: 0.95rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; }
        /* Replace your existing .nav rules in <style> with these: */
        .nav { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 0.9rem; border-bottom: 1px solid #cbd5e1; flex-wrap: wrap; gap: 1rem; }
        .nav-tabs { display: flex; align-items: center; flex-wrap: wrap; gap: 0.45rem; }
        .nav-tabs a, .nav-tabs .active-tab { text-decoration: none; padding: 0.4rem 0.75rem; border-radius: 6px; font-size: 0.88rem; font-weight: 600; }
        .nav-tabs a { color: #334155; background: #e2e8f0; }
        .nav-tabs a:hover { background: #cbd5e1; color: #0f172a; }
        .nav-tabs .active-tab { background: #2563eb; color: #ffffff; }
        .nav-links a { text-decoration: none; color: #2563eb; font-weight: 600; margin-right: 1rem; }
        .nav-links a:hover { text-decoration: underline; }


        .card { background: #fff; padding: 1.5rem; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); margin-bottom: 1.5rem; }
        h1 { margin: 0 0 0.4rem 0; font-size: 1.5rem; }
        h2 { margin-top: 0; font-size: 1.1rem; color: #1e293b; }
        .alert { padding: 0.9rem 1.1rem; border-radius: 6px; margin-bottom: 1.5rem; font-size: 0.95rem; }
        .alert.success { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .alert.error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .settings-grid { display: flex; gap: 2rem; flex-wrap: wrap; align-items: center; }
        .field-group { display: flex; flex-direction: column; gap: 0.35rem; }
        .field-group label { font-size: 0.85rem; font-weight: 600; color: #334155; }
        input[type="text"], input[type="date"], input[type="number"] {
            padding: 0.5rem 0.65rem; border: 1px solid #cbd5e1; border-radius: 5px; font-size: 0.9rem; font-family: inherit;
        }
        input:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15); }
        table { width: 100%; border-collapse: collapse; margin-top: 0.5rem; }
        th, td { padding: 0.6rem 0.5rem; border-bottom: 1px solid #e2e8f0; text-align: left; vertical-align: middle; }
        th { background: #f1f5f9; font-weight: 600; color: #334155; font-size: 0.85rem; }
        .resolved-info { font-size: 0.82rem; color: #475569; }
        .resolved-ticker { font-weight: 600; color: #0f172a; }
        .btn { background: #2563eb; color: #fff; border: none; padding: 0.55rem 1.1rem; border-radius: 5px; font-size: 0.9rem; font-weight: 600; cursor: pointer; }
        .btn:hover { background: #1d4ed8; }
        .btn-secondary { background: #e2e8f0; color: #1e293b; }
        .btn-secondary:hover { background: #cbd5e1; }
        .btn-danger { background: #fee2e2; color: #b91c1c; padding: 0.4rem 0.7rem; font-size: 0.82rem; }
        .btn-danger:hover { background: #fecaca; }
        .actions { display: flex; justify-content: space-between; align-items: center; margin-top: 1.25rem; flex-wrap: wrap; gap: 1rem; }
    </style>
</head>
<body>
<div class="container">
    <div class="nav">
        <div class="nav-tabs">
            <a href="index.php">Data Tables</a>
            <a href="charts.php">Timeline Charts</a>
            <a href="pie.php">Allocation Pie</a>
            <span class="active-tab">Manage Holdings</span>
            <a href="benchmark.php">Benchmark</a>
        </div>
    </div>

    <h1>Manage Portfolio Holdings</h1>
    <p style="color:#475569; margin-top:0; margin-bottom:1.5rem;">
        Edit positions below and save directly to <code>holdings.php</code>.
    </p>

    <?php if ($message !== null): ?>
        <div class="alert <?= $messageType ?>">
            <?= $message ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="manage.php">
        <div class="card">
            <h2>1. Global Settings</h2>
            <div class="settings-grid">
                <div class="field-group">
                    <label for="preferred_suffix">Preferred Exchange Suffix</label>
                    <input type="text" id="preferred_suffix" name="preferred_suffix" value="<?= htmlspecialchars($suffix) ?>" placeholder=".DE" style="width: 110px;">
                </div>

                <div class="field-group">
                    <label for="end_date">Fixed End Date</label>
                    <input type="date" id="end_date" name="end_date" value="<?= htmlspecialchars($config['end_date'] ?? date('Y-m-d')) ?>" <?= $isDynamicToday ? 'disabled' : '' ?>>
                </div>

                <div class="field-group" style="justify-content: flex-end; padding-top: 1.2rem;">
                    <label style="display:flex; align-items:center; gap:0.45rem; cursor:pointer; font-weight:500;">
                        <input type="checkbox" id="use_dynamic_today" name="use_dynamic_today" value="1" <?= $isDynamicToday ? 'checked' : '' ?> onchange="document.getElementById('end_date').disabled = this.checked;">
                        Always use today's date (<code>date('Y-m-d')</code>)
                    </label>
                </div>
            </div>
        </div>

        <div class="card">
            <h2>2. Portfolio Positions</h2>
            <table id="holdingsTable">
                <thead>
                    <tr>
                        <th>ISIN (12 chars)</th>
                        <th>Start Date</th>
                        <th>Shares</th>
                        <th>Label / Note</th>
                        <th>Cached Ticker &amp; Name</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="holdingsBody">
                    <?php foreach ($holdings as $item): ?>
                        <?php
                            $isin     = $item['isin'] ?? '';
                            $cacheKey = "{$isin}_{$suffix}";
                            $cached   = $isinMap[$cacheKey] ?? null;
                            $note     = $item['note'] ?? ($cached['name'] ?? '');
                        ?>
                        <tr>
                            <td><input type="text" name="isin[]" value="<?= htmlspecialchars($isin) ?>" maxlength="12" style="width: 135px; text-transform: uppercase;" required></td>
                            <td><input type="date" name="start_date[]" value="<?= htmlspecialchars($item['start_date'] ?? '') ?>" required></td>
                            <td><input type="text" name="shares[]" value="<?= htmlspecialchars((string)($item['shares'] ?? '')) ?>" style="width: 95px;" required></td>
                            <td><input type="text" name="note[]" value="<?= htmlspecialchars($note) ?>" placeholder="Optional note" style="width: 210px;"></td>
                            <td class="resolved-info">
                                <?php if ($cached): ?>
                                    <span class="resolved-ticker"><?= htmlspecialchars($cached['symbol']) ?></span><br>
                                    <?= htmlspecialchars($cached['name']) ?>
                                <?php else: ?>
                                    <em>Not cached yet</em>
                                <?php endif; ?>
                            </td>
                            <td><button type="button" class="btn btn-danger" onclick="removeRow(this)">Remove</button></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="actions">
                <button type="button" class="btn btn-secondary" onclick="addRow()">+ Add New Holding</button>
                <button type="submit" class="btn">Save Changes to holdings.php</button>
            </div>
        </div>
    </form>
</div>

<script>
    function addRow() {
        const tbody = document.getElementById('holdingsBody');
        const today = new Date().toISOString().split('T')[0];
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><input type="text" name="isin[]" placeholder="IE00..." maxlength="12" style="width: 135px; text-transform: uppercase;" required></td>
            <td><input type="date" name="start_date[]" value="${today}" required></td>
            <td><input type="text" name="shares[]" placeholder="10.0" style="width: 95px;" required></td>
            <td><input type="text" name="note[]" placeholder="Optional note" style="width: 210px;"></td>
            <td class="resolved-info"><em>New position</em></td>
            <td><button type="button" class="btn btn-danger" onclick="removeRow(this)">Remove</button></td>
        `;
        tbody.appendChild(tr);
    }

    function removeRow(btn) {
        const tr = btn.closest('tr');
        if (tr) {
            tr.remove();
        }
    }
</script>
</body>
</html>

