
    if (isset($statuses[$status])) {
        $statuses[$status]++;
    }

    if ($status === 'available') {
        $availableStock += $quantity;
    } else {
        $unavailable++;
    }

    if ($status === 'available' && $quantity > 0 && $quantity <= 2) {
        $lowStock++;
    }
<?php
require_once __DIR__ . '/../config/db.php';
$pdo = getDB();

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$rows = $pdo->query(
    "SELECT * FROM equipment ORDER BY created_at DESC"
)->fetchAll();

$statuses = [
    'available' => 0,
    'assigned' => 0,
    'maintenance' => 0
];

$types = [];
$totalStock = 0;
$availableStock = 0;
$lowStock = 0;
$unavailable = 0;

foreach ($rows as $row) {
    $quantity = (int)($row['quantity'] ?? 1);
    $status = $row['status'];

    $totalStock += $quantity;


    if (isset($statuses[$status])) {
        $statuses[$status]++;
    }

    if ($status === 'available') {
        $availableStock += $quantity;
    } else {
        $unavailable++;
    }

    if ($status === 'available' && $quantity > 0 && $quantity <= 2) {
        $lowStock++;
    }


    $types[$row['type']] = ($types[$row['type']] ?? 0) + $quantity;
}

$pie = [];
foreach ($statuses as $key => $value) {
    $pie[] = ['label' => ucfirst($key), 'value' => $value];
}

$colors = ['#16a34a', '#2563eb', '#f59e0b'];
$totalPie = max(1, count($rows));
$offset = 0;
$stops = [];

foreach ($pie as $i => $item) {
    $percentage = $item['value'] / $totalPie * 100;
    $stops[] = $colors[$i] . ' ' . round($offset, 2) . '% '
        . round($offset + $percentage, 2) . '%';
    $offset += $percentage;
}

$barData = [];
foreach ($types as $key => $value) {
    $barData[] = ['label' => ucfirst($key), 'value' => $value];
}

$maxBar = max(1, max(array_column($barData, 'value') ?: [1]));
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Light Studios - Equipment Inventory</title>

<style>
*{box-sizing:border-box}
body{font-family:Arial,Helvetica,sans-serif;margin:0;background:#f5f7fb;color:#222}
.report{max-width:1150px;margin:0 auto;background:#fff;min-height:100vh;padding:28px 32px}
.head{display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid #222;padding-bottom:16px}
.brand{font-size:25px;font-weight:800;text-transform:lowercase}
.subtitle{color:#666;margin-top:4px}
.head-left{display:flex;gap:14px;align-items:center}
.head img{width:56px;height:56px;object-fit:contain}
.meta{text-align:right;color:#666;font-size:12px}
.actions{margin:16px 0;display:flex;gap:8px}
.btn{padding:9px 14px;border:0;border-radius:7px;cursor:pointer;background:#1a73e8;color:#fff;font-weight:700}
.summary{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin:18px 0}
.box{border:1px solid #ddd;border-radius:9px;padding:13px}
.box small{display:block;color:#777}
.box b{font-size:18px;display:block;margin-top:5px}
table{width:100%;border-collapse:collapse;margin-top:12px}
th,td{padding:9px 8px;border-bottom:1px solid #ddd;text-align:left;font-size:11px;vertical-align:top}
th{background:#f1f3f7;font-size:11px}
.section{margin-top:24px}
.section h2{font-size:17px;margin:0 0 10px}
.charts{display:grid;grid-template-columns:1fr 1.5fr;gap:18px;margin-top:18px}
.chart-card{border:1px solid #ddd;border-radius:10px;padding:16px;break-inside:avoid}
.chart-card h3{font-size:14px;margin:0 0 14px}
.pie-wrap{display:flex;align-items:center;gap:20px}
.pie{width:150px;height:150px;border-radius:50%;background:conic-gradient(<?=implode(',',$stops)?>);flex:0 0 150px}
.legend{font-size:11px}
.legend div{display:flex;align-items:center;gap:7px;margin:7px 0}
.dot{width:10px;height:10px;border-radius:50%;display:inline-block}
.bar-list{display:flex;flex-direction:column;gap:10px}
.bar-row{display:grid;grid-template-columns:120px 1fr 45px;gap:9px;align-items:center;font-size:10px}
.bar-track{height:14px;background:#edf0f4;border-radius:8px;overflow:hidden}
.bar-fill{height:100%;background:#2563eb;border-radius:8px}
.bar-value{text-align:right;font-weight:700}
.footer{margin-top:24px;border-top:1px solid #ddd;padding-top:10px;color:#777;font-size:10px}
@media(max-width:800px){
.summary{grid-template-columns:repeat(2,1fr)}
.charts{grid-template-columns:1fr}
.report{padding:20px}
.meta{display:none}
}
@media print{
*{-webkit-print-color-adjust:exact;print-color-adjust:exact}
.actions{display:none!important}
body{background:#fff}
.report{max-width:none;padding:0}
.section,table{break-inside:auto}
.summary,.charts,.chart-card{break-inside:avoid}
.footer{break-inside:avoid}
}
</style>
</head>

<body>
<div class="report">
    <div class="head">
        <div class="head-left">
            <img src="../assets/Icons/Frame 1.png" alt="Light Studios">
            <div>
                <div class="brand">light studios</div>
                <div class="subtitle">Equipment Inventory Report</div>
            </div>
        </div>
        <div class="meta">Generated: <?=date('d M Y, h:i A')?></div>
    </div>

    <div class="actions">
        <button class="btn" onclick="window.print()">🖨 Print Report</button>
        <button class="btn" onclick="window.close()">Close</button>
    </div>

    <div class="summary">
        <div class="box"><small>Total Stock Units</small><b><?=$totalStock?></b></div>
        <div class="box"><small>Available Stock Units</small><b><?=$availableStock?></b></div>
        <div class="box"><small>Low-Stock Records (1–2)</small><b><?=$lowStock?></b></div>
        <div class="box"><small>Unavailable Records</small><b><?=$unavailable?></b></div>
    </div>

    <div class="charts">
        <div class="chart-card">
            <h3>Equipment Status — Pie Chart</h3>
            <div class="pie-wrap">
                <div class="pie"></div>
                <div class="legend">
                    <?php foreach ($pie as $i => $item): ?>
                    <div>
                        <span class="dot" style="background:<?=$colors[$i]?>"></span>
                        <?=h($item['label'])?>: <?=$item['value']?> records
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="chart-card">
            <h3>Stock Quantity by Type — Bar Chart</h3>
            <div class="bar-list">
                <?php foreach ($barData as $item): ?>
                <div class="bar-row">
                    <span><?=h($item['label'])?></span>
                    <div class="bar-track">
                        <div class="bar-fill" style="width:<?=($item['value'] / $maxBar) * 100?>%"></div>
                    </div>
                    <span class="bar-value"><?=$item['value']?></span>
                </div>
                <?php endforeach; ?>

                <?php if (!$barData): ?>
                    <div>No equipment data.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="section">
        <h2>Equipment Stock List</h2>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Equipment</th>
                    <th>Type</th>
                    <th>Quantity</th>
                    <th>Status</th>
                    <th>Stock Level</th>
                    <th>Added</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $i => $equipment): ?>
                <?php
                    $quantity = (int)($equipment['quantity'] ?? 1);
                    $stockLevel = $quantity === 0
    ? 'Out of stock'
    : ($equipment['status'] !== 'available'
        ? 'Unavailable'
        : ($quantity <= 2 ? 'Low stock' : 'In stock'));
                ?>
                <tr>
                    <td><?=$i + 1?></td>
                    <td><b><?=h($equipment['name'])?></b></td>
                    <td><?=h(ucfirst($equipment['type']))?></td>
                    <td><?=$quantity?></td>
                    <td><?=h(ucfirst($equipment['status']))?></td>
                    <td><?=h($stockLevel)?></td>
                    <td><?=date('d M Y', strtotime($equipment['created_at']))?></td>
                </tr>
                <?php endforeach; ?>

                <?php if (!$rows): ?>
                <tr><td colspan="7">No equipment found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="footer">Light Studios • Equipment Inventory Report</div>
</div>

<script>
window.addEventListener('load', () => setTimeout(() => window.print(), 300));
</script>
</body>
</html>
