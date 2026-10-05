<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/role.php';
$pdo = getDB();

$page_title = 'Dashboard';
$active = 'dashboard';
$nav_depth = 0;

function safeCount(PDO $pdo, string $table): int {
    try { return (int)$pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn(); }
    catch (Throwable $e) { return 0; }
}

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function money($v): string { return 'LKR ' . number_format((float)$v, 2); }
function validMonth(string $m): string {
    return preg_match('/^\d{4}-\d{2}$/', $m) ? $m : date('Y-m');
}

$selectedMonth = validMonth($_GET['month'] ?? date('Y-m'));
$monthStart = $selectedMonth . '-01';
$monthEnd = date('Y-m-d', strtotime($monthStart . ' +1 month'));
$monthLabel = date('F Y', strtotime($monthStart));

$stats = [
  'packages' => safeCount($pdo,'packages'),
  'customers' => safeCount($pdo,'customers'),
  'bookings' => safeCount($pdo,'bookings'),
  'enquiries' => safeCount($pdo,'enquiries'),
  'invoices' => safeCount($pdo,'invoices'),
  'equipment' => safeCount($pdo,'equipment')
];

try {
  $packages = $pdo->query("SELECT id,name,price,duration,status,created_at FROM packages WHERE status='active' ORDER BY id DESC LIMIT 6")->fetchAll();
} catch (Throwable $e) { $packages = []; }

// Monthly finance and shoot summary. Income is recognized from PAID invoices.
$summary = ['shoots'=>0,'completed'=>0,'pending'=>0,'cancelled'=>0,'package_value'=>0,'income'=>0,'pending_income'=>0];
try {
  $stmt = $pdo->prepare("SELECT
      COUNT(*) AS shoots,
      SUM(CASE WHEN b.status='completed' THEN 1 ELSE 0 END) AS completed,
      SUM(CASE WHEN b.status IN ('pending','confirmed','rescheduled') THEN 1 ELSE 0 END) AS pending,
      SUM(CASE WHEN b.status='cancelled' THEN 1 ELSE 0 END) AS cancelled,
      COALESCE(SUM(CASE WHEN b.status <> 'cancelled' THEN p.price ELSE 0 END),0) AS package_value,
      COALESCE(SUM(CASE WHEN i.payment_status='paid' THEN i.total ELSE 0 END),0) AS income,
      COALESCE(SUM(CASE WHEN i.id IS NULL OR i.payment_status <> 'paid' THEN p.price ELSE 0 END),0) AS pending_income
    FROM bookings b
    JOIN packages p ON p.id=b.package_id
    LEFT JOIN invoices i ON i.booking_id=b.id
    WHERE b.booking_date >= ? AND b.booking_date < ?");
  $stmt->execute([$monthStart,$monthEnd]);
  $summary = array_merge($summary, $stmt->fetch() ?: []);
} catch (Throwable $e) {}

try {
  $stmt = $pdo->prepare("SELECT
      p.id, p.name,
      COUNT(DISTINCT b.id) AS shoots,
      COUNT(DISTINCT b.customer_id) AS customers,
      COALESCE(SUM(CASE WHEN b.status <> 'cancelled' THEN p.price ELSE 0 END),0) AS package_value,
      COALESCE(SUM(CASE WHEN i.payment_status='paid' THEN i.total ELSE 0 END),0) AS income,
      COALESCE(SUM(CASE WHEN i.id IS NULL OR i.payment_status <> 'paid' THEN p.price ELSE 0 END),0) AS pending_income,
      SUM(CASE WHEN b.status='completed' THEN 1 ELSE 0 END) AS completed,
      SUM(CASE WHEN b.status IN ('pending','confirmed','rescheduled') THEN 1 ELSE 0 END) AS pending
    FROM bookings b
    JOIN packages p ON p.id=b.package_id
    LEFT JOIN invoices i ON i.booking_id=b.id
    WHERE b.booking_date >= ? AND b.booking_date < ? AND b.status <> 'cancelled'
    GROUP BY p.id,p.name
    ORDER BY income DESC, shoots DESC, p.name ASC");
  $stmt->execute([$monthStart,$monthEnd]);
  $monthlyPackages = $stmt->fetchAll();
} catch (Throwable $e) { $monthlyPackages = []; }

try {
  $stmt = $pdo->prepare("SELECT b.id,b.booking_date,b.booking_time,b.status,
      c.name AS customer_name,p.name AS package_name,p.price,
      COALESCE(i.total,0) AS invoice_total, COALESCE(i.payment_status,'not invoiced') AS payment_status,
      CASE WHEN i.payment_status='paid' THEN COALESCE(i.total,0) ELSE 0 END AS income
    FROM bookings b
    JOIN customers c ON c.id=b.customer_id
    JOIN packages p ON p.id=b.package_id
    LEFT JOIN invoices i ON i.booking_id=b.id
    WHERE b.booking_date >= ? AND b.booking_date < ?
    ORDER BY b.booking_date DESC,b.booking_time DESC,b.id DESC");
  $stmt->execute([$monthStart,$monthEnd]);
  $monthlyBookings = $stmt->fetchAll();
} catch (Throwable $e) { $monthlyBookings = []; }

function packageImage(string $name, int $index): string {
  // Active package images use online Unsplash image URLs.
  // This keeps the dashboard images independent of the local asset folders.
  $n = strtolower(trim($name));

  $exact = [
    'fashion / editorial' => 'https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=900&q=80',
    'fashion/editorial'   => 'https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=900&q=80',
    'senior / graduate'   => 'assets/Senior.jpg',
    'senior/graduate'     => 'assets/Senior.jpg',
    'birthday'            => 'https://images.unsplash.com/photo-1530103862676-de8c9debad1d?auto=format&fit=crop&w=900&q=80',
    'brithday'            => 'https://images.unsplash.com/photo-1530103862676-de8c9debad1d?auto=format&fit=crop&w=900&q=80',
    'drone'               => 'https://images.unsplash.com/photo-1473968512647-3e447244af8f?auto=format&fit=crop&w=900&q=80',
    'wedding premium'     => 'https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=900&q=80',
    'portrait session'    => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=900&q=80',
    'family & newborn'    => 'https://images.unsplash.com/photo-1609220136736-443140cffec6?auto=format&fit=crop&w=900&q=80',
    'family and newborn'  => 'https://images.unsplash.com/photo-1609220136736-443140cffec6?auto=format&fit=crop&w=900&q=80',
    'cinematic video'     => 'https://images.unsplash.com/photo-1485846234645-a62644f84728?auto=format&fit=crop&w=900&q=80',
    'event coverage'      => 'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?auto=format&fit=crop&w=900&q=80',
    'outdoor photoshoot'  => 'https://images.unsplash.com/photo-1500534623283-312aade485b7?auto=format&fit=crop&w=900&q=80',
    'golden hour photoshoot' => 'https://images.unsplash.com/photo-1500534314209-a25ddb2bd429?auto=format&fit=crop&w=900&q=80',
    'couple photoshoot'   => 'https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=900&q=80'
  ];

  if (isset($exact[$n])) return $exact[$n];

  // Keyword fallback for newly-created packages.
  $maps = [
    'wedding' => 'https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=900&q=80',
    'couple' => 'https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=900&q=80',
    'pre wedding' => 'https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=900&q=80',
    'family' => 'https://images.unsplash.com/photo-1609220136736-443140cffec6?auto=format&fit=crop&w=900&q=80',
    'newborn' => 'https://images.unsplash.com/photo-1609220136736-443140cffec6?auto=format&fit=crop&w=900&q=80',
    'portrait' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=900&q=80',
    'graduation' => 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&w=900&q=80',
    'senior' => 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&w=900&q=80',
    'fashion' => 'https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=900&q=80',
    'editorial' => 'https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=900&q=80',
    'birthday' => 'https://images.unsplash.com/photo-1530103862676-de8c9debad1d?auto=format&fit=crop&w=900&q=80',
    'brithday' => 'https://images.unsplash.com/photo-1530103862676-de8c9debad1d?auto=format&fit=crop&w=900&q=80',
    'event' => 'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?auto=format&fit=crop&w=900&q=80',
    'outdoor' => 'https://images.unsplash.com/photo-1500534623283-312aade485b7?auto=format&fit=crop&w=900&q=80',
    'nature' => 'https://images.unsplash.com/photo-1500534314209-a25ddb2bd429?auto=format&fit=crop&w=900&q=80',
    'golden' => 'https://images.unsplash.com/photo-1500534314209-a25ddb2bd429?auto=format&fit=crop&w=900&q=80',
    'travel' => 'https://images.unsplash.com/photo-1500534623283-312aade485b7?auto=format&fit=crop&w=900&q=80',
    'cinematic' => 'https://images.unsplash.com/photo-1485846234645-a62644f84728?auto=format&fit=crop&w=900&q=80',
    'video' => 'https://images.unsplash.com/photo-1485846234645-a62644f84728?auto=format&fit=crop&w=900&q=80',
    'drone' => 'https://images.unsplash.com/photo-1473968512647-3e447244af8f?auto=format&fit=crop&w=900&q=80'
  ];
  foreach ($maps as $keyword => $url) {
    if (strpos($n, $keyword) !== false) return $url;
  }

  $fallbacks = [
    'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1530103862676-de8c9debad1d?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1609220136736-443140cffec6?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1473968512647-3e447244af8f?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1485846234645-a62644f84728?auto=format&fit=crop&w=900&q=80'
  ];
  return $fallbacks[$index % count($fallbacks)];
}

require __DIR__ . '/includes/header.php';
?>
<style>
.month-toolbar{display:flex;align-items:end;justify-content:space-between;gap:16px;flex-wrap:wrap;margin:22px 0 12px}
.month-picker{display:flex;gap:8px;align-items:end}.month-picker label{display:block;font-size:.76rem;color:#777;font-weight:700;margin-bottom:5px}.month-picker input{padding:9px 11px;border:1px solid #d9ddea;border-radius:8px;background:#fff}
.btn-report{display:inline-flex;align-items:center;gap:7px;padding:10px 14px;border-radius:8px;background:#1a73e8;color:#fff;text-decoration:none;font-weight:700;border:0;cursor:pointer}.btn-report:hover{background:#155fc0}
.dashboard-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:16px;margin:20px 0 30px}.stat-card{background:#fff;border-radius:12px;padding:18px;box-shadow:2px 2px 12px #e3e3ee}.stat-card .num{font-size:1.65rem;font-weight:800;color:#1a73e8}.stat-card .label{font-size:.82rem;color:#777;margin-top:4px}
.month-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin:12px 0 26px}.summary-card{background:#fff;border-radius:12px;padding:17px;box-shadow:2px 2px 12px #e3e3ee}.summary-card .small{font-size:.76rem;color:#888}.summary-card .big{font-size:1.25rem;font-weight:800;margin-top:5px;color:#494545}.summary-card.income .big{color:#1a73e8}
.package-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:22px}.pkg-card{background:#fff;border-radius:10px;overflow:hidden;box-shadow:2px 2px 12px 2px #e3e3ee;display:flex;flex-direction:column}.pkg-img{width:100%;height:170px;background:#f0f0fa;overflow:hidden}.pkg-img img{width:100%;height:100%;object-fit:cover;display:block}.pkg-body{padding:16px 18px 20px;display:flex;flex-direction:column;gap:8px;flex:1}.pkg-name{font-size:1.1rem;font-weight:bold;color:#494545}.pkg-price{color:#1a73e8;font-weight:700;font-size:1.05rem}.pkg-meta{font-size:.85rem;color:#888}.package-detail-box{background:#f8f9fd;border:1px solid #eceef5;border-radius:8px;padding:10px 12px}.package-detail-title{font-size:.78rem;font-weight:700;color:#494545;margin-bottom:5px;text-transform:uppercase}.pkg-desc{font-size:.88rem;color:#555;line-height:1.45}.pkg-photographer{display:flex;align-items:center;gap:8px;margin-top:4px;padding-top:10px;border-top:1px solid #f0f0f5}.pkg-photographer img{width:20px;height:20px;object-fit:contain}.p-name{font-size:.85rem;font-weight:600;color:#494545}.p-tag{font-size:.7rem;text-transform:uppercase;color:#a97300;background:#fff3d6;padding:2px 8px;border-radius:10px;margin-left:auto}.pkg-validity{font-size:.75rem;font-weight:600;padding:4px 10px;border-radius:10px;display:inline-block;width:fit-content}.open{color:#1a7f37;background:#e3f9e5}.expired{color:#b02a2a;background:#fde3e3}
.section-title{font-size:1.2rem;font-weight:bold;color:#494545;margin:8px 0 4px}.section-subtitle{color:#888;font-size:.9rem;margin-bottom:18px}.dashboard-section{margin-top:34px}.table-wrap{overflow:auto;background:#fff;border-radius:12px;box-shadow:2px 2px 12px #e3e3ee}.dash-table{width:100%;border-collapse:collapse;min-width:820px}.dash-table th,.dash-table td{padding:12px 14px;text-align:left;border-bottom:1px solid #eee;font-size:.84rem}.dash-table th{background:#f7f7fb;color:#494545}.pill{display:inline-block;padding:4px 9px;border-radius:10px;font-size:.7rem;font-weight:700;background:#eef3ff}.pill.good{background:#e3f9e5;color:#1a7f37}.pill.warn{background:#fff3d6;color:#9a6500}.pill.bad{background:#fde3e3;color:#b02a2a}
.report-charts{display:grid;grid-template-columns:1.35fr .85fr;gap:20px;margin-top:14px;align-items:stretch}.chart-card{background:#fff;border-radius:12px;padding:18px;box-shadow:2px 2px 12px #e3e3ee;overflow:hidden}.chart-card h3{margin:0 0 4px;font-size:1rem}.chart-note{font-size:.78rem;color:#888;margin-bottom:14px}.bar-axis-title{font-size:.68rem;font-weight:700;color:#666;margin:0 0 5px 38px}.bar-chart-shell{display:grid;grid-template-columns:58px 1fr;gap:8px;min-width:0}.bar-y-axis{height:270px;display:flex;flex-direction:column;justify-content:space-between;align-items:flex-end;padding:4px 0 35px;font-size:.64rem;color:#777;box-sizing:border-box}.bar-plot{position:relative;min-width:0;height:270px;padding:4px 4px 35px;box-sizing:border-box;border-left:1px solid #d9dce5;border-bottom:1px solid #8f96a3;background:linear-gradient(to bottom,transparent 0,transparent 24.7%,#e9ecf2 24.7%,#e9ecf2 25.2%,transparent 25.2%,transparent 49.7%,#e9ecf2 49.7%,#e9ecf2 50.2%,transparent 50.2%,transparent 74.7%,#e9ecf2 74.7%,#e9ecf2 75.2%,transparent 75.2%)}.bar-chart{height:230px;display:flex;align-items:flex-end;gap:10px;padding:0 4px;box-sizing:border-box}.bar-item{height:100%;flex:1;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;min-width:55px;position:relative}.bar-values{height:39px;font-size:.62rem;color:#444;text-align:center;line-height:1.18;margin-bottom:3px;white-space:nowrap;position:relative;z-index:3}.income-label{display:inline-block}.bar-group{height:180px;width:100%;display:flex;align-items:flex-end;justify-content:center;gap:5px;position:relative;z-index:2}.bar{width:min(26px,38%);min-height:2px;border-radius:5px 5px 0 0;box-shadow:0 1px 2px rgba(0,0,0,.12)}.bar-value-income{opacity:1}.bar-value-package{opacity:.38}.bar-label{font-size:.66rem;color:#555;margin-top:7px;text-align:center;max-width:90px;white-space:normal;line-height:1.15;height:30px;overflow:hidden}.bar-x-axis{font-size:.68rem;font-weight:700;color:#666;text-align:center;margin-top:4px}.chart-legend-inline{display:flex;justify-content:center;gap:18px;margin-top:10px;font-size:.72rem;color:#666;flex-wrap:wrap}.chart-legend-inline span{display:inline-flex;align-items:center;gap:5px}.chart-legend-inline i{width:9px;height:9px;border-radius:3px;display:inline-block}.bar-chart-empty{height:270px;display:flex;align-items:center;justify-content:center;color:#999;font-size:.85rem}.pie-wrap{display:flex;align-items:center;justify-content:center;gap:20px;min-height:250px}.pie{width:190px;height:190px;border-radius:50%;background:#edf0f6;position:relative;flex:0 0 auto}.pie-hole{position:absolute;inset:48px;background:#fff;border-radius:50%;display:flex;align-items:center;justify-content:center;text-align:center;font-size:.72rem;color:#777;padding:15px}.legend{display:flex;flex-direction:column;gap:8px;max-height:220px;overflow:auto}.legend-row{display:flex;gap:7px;align-items:center;font-size:.74rem}.dot{width:10px;height:10px;border-radius:50%;display:inline-block;flex:0 0 auto}
.no-data{padding:30px;text-align:center;color:#999}.status-text{font-weight:700}.status-completed{color:#1a7f37}.status-pending,.status-confirmed,.status-rescheduled{color:#9a6500}.status-cancelled{color:#b02a2a}
@media(max-width:900px){.month-summary{grid-template-columns:repeat(2,1fr)}.report-charts{grid-template-columns:1fr}}@media(max-width:520px){.month-summary{grid-template-columns:1fr}.pie-wrap{flex-direction:column}.bar-chart{gap:7px}}
@media print{.no-print,.sidebar,.admin-header .role-switch{display:none!important}.layout{display:block!important}.content{margin:0!important;padding:0!important}.print-only{display:block!important}body{background:#fff}.dashboard-hero,.stat-card,.summary-card,.chart-card,.pkg-card,.table-wrap{box-shadow:none;border:1px solid #ddd}}
</style>

<div id="dashboard-live">
<div class="dashboard-hero" style="background:#fff;border-radius:14px;padding:26px 30px;box-shadow:2px 2px 12px #e3e3ee;">
  <div style="display:flex;justify-content:space-between;gap:18px;align-items:flex-start;flex-wrap:wrap;">
    <div><h1 style="margin:0 0 6px;">Dashboard</h1><p style="margin:0;color:#777;">Complete overview of Light Studios and monthly income.</p></div>
    <div class="no-print" style="display:flex;gap:8px;align-items:end;flex-wrap:wrap;">
      <form class="month-picker" method="get">
        <div><label for="month">Income month</label><input id="month" name="month" type="month" value="<?= h($selectedMonth) ?>"></div>
        <button class="btn btn-secondary" type="submit">View</button>
      </form>
      <a class="btn-report" href="monthly_report.php?month=<?= urlencode($selectedMonth) ?>" target="_blank">🖨 Print Monthly Report</a>
    </div>
  </div>
</div>

<div class="no-print" style="display:flex;justify-content:flex-end;align-items:center;gap:8px;margin:10px 0 2px;color:#777;font-size:.78rem;">
  <span style="width:8px;height:8px;border-radius:50%;background:#1a7f37;display:inline-block;"></span>
  Live dashboard — payment and package changes update automatically
</div>

<div class="dashboard-stats">
<?php foreach ([['packages','Packages'],['customers','Customers'],['bookings','Bookings'],['enquiries','Enquiries'],['invoices','Invoices'],['equipment','Equipment']] as $s): ?>
  <div class="stat-card"><div class="num"><?= (int)$stats[$s[0]] ?></div><div class="label"><?= h($s[1]) ?></div></div>
<?php endforeach; ?>
</div>

<div class="section-title">Monthly Income — <?= h($monthLabel) ?></div>
<div class="section-subtitle">Income is counted from paid invoices for shoots booked in the selected month. Unpaid and not-yet-invoiced amounts remain pending.</div>
<div class="month-summary">
  <div class="summary-card income"><div class="small">Income received</div><div class="big"><?= money($summary['income']) ?></div></div>
  <div class="summary-card"><div class="small">Pending income</div><div class="big"><?= money($summary['pending_income']) ?></div></div>
  <div class="summary-card"><div class="small">Completed shoots</div><div class="big"><?= (int)$summary['completed'] ?></div></div>
  <div class="summary-card"><div class="small">Pending shoots</div><div class="big"><?= (int)$summary['pending'] ?></div></div>
</div>

<?php
// Charts show the number of customers per package for the selected month.
$maxCustomerCount = 0;
foreach($monthlyPackages as $r) {
  $maxCustomerCount = max($maxCustomerCount, (int)$r['customers']);
}
$palette=['#1a73e8','#6c5ce7','#00a884','#f59e0b','#ef5350','#7b8794','#8e44ad','#16a085','#d35400','#2c3e50'];
$chartYMax = max(1, $maxCustomerCount);
$chartTicks = [ceil($chartYMax), ceil($chartYMax*0.75), ceil($chartYMax*0.50), ceil($chartYMax*0.25), 0];
$chartTicks = array_values(array_unique($chartTicks));
if (count($chartTicks) < 5) {
  $chartTicks = range($chartYMax, 0, -1);
  if (count($chartTicks) > 5) $chartTicks = [$chartYMax, ceil($chartYMax*0.75), ceil($chartYMax*0.5), ceil($chartYMax*0.25), 0];
}
$pieParts=[];
$totalPackageValue=0.0;
foreach($monthlyPackages as $r) $totalPackageValue += (float)$r['package_value'];
$idx=0;
foreach($monthlyPackages as $r){
  $v=(float)$r['package_value'];
  if($v<=0) continue;
  $pct=$totalPackageValue>0?($v/$totalPackageValue*100):0;
  $pieParts[]=['name'=>$r['name'],'value'=>$v,'income'=>(float)$r['income'],'pct'=>$pct,'color'=>$palette[$idx%count($palette)]];
  $idx++;
}
$grad=[];$start=0;
foreach($pieParts as $part){$end=$start+$part['pct'];$grad[]=$part['color'].' '.$start.'% '.$end.'%';$start=$end;}
$pieStyle=$grad?'conic-gradient('.implode(',',$grad).')':'#edf0f6';
?>
<div class="report-charts">
  <div class="chart-card">
    <h3>Customers by Package</h3><div class="chart-note">Number of customers with a non-cancelled shoot in <?= h($monthLabel) ?>.</div>
    <?php if($monthlyPackages && $maxCustomerCount > 0): ?>
    <div class="bar-axis-title">Y-axis: Number of Customers</div>
    <div class="bar-chart-shell">
      <div class="bar-y-axis">
        <?php foreach($chartTicks as $tick): ?><span><?= (int)$tick ?></span><?php endforeach; ?>
      </div>
      <div>
        <div class="bar-plot">
          <div class="bar-chart">
            <?php foreach($monthlyPackages as $barIndex=>$r):
              $customers=(int)$r['customers'];
              if($customers <= 0) continue;
              $height=max(6,($customers/$chartYMax)*180);
              $barColor=$palette[$barIndex%count($palette)];
            ?>
              <div class="bar-item">
                <div class="bar-values"><span class="income-label"><?= $customers ?> customer<?= $customers===1?'':'s' ?></span></div>
                <div class="bar-group">
                  <div class="bar" style="height:<?= $height ?>px;background:<?= h($barColor) ?>" title="<?= h($r['name']) ?>: <?= $customers ?> customer<?= $customers===1?'':'s' ?>"></div>
                </div>
                <div class="bar-label" title="<?= h($r['name']) ?>"><?= h($r['name']) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="bar-x-axis">X-axis: Packages</div>
      </div>
    </div>
    <div class="chart-legend-inline"><span><i style="background:#1a73e8"></i>Each bar = number of customers</span></div>
    <?php else: ?><div class="bar-chart-empty">No customer activity recorded for this month.</div><?php endif; ?>
  </div>
  <div class="chart-card">
    <h3>Package Share</h3><div class="chart-note">Each slice represents the selected month's package value. The legend also shows income received.</div>
    <div class="pie-wrap">
      <div class="pie" style="background:<?= h($pieStyle) ?>"><div class="pie-hole"><?= money($summary['income']) ?><br>received</div></div>
      <div class="legend">
      <?php if($pieParts): foreach($pieParts as $part): ?><div class="legend-row"><span class="dot" style="background:<?= h($part['color']) ?>"></span><span><?= h($part['name']) ?> — <?= number_format($part['pct'],1) ?>% value<br><small style="color:#999">Income: <?= money($part['income']) ?></small></span></div><?php endforeach; else: ?><div style="color:#999;font-size:.8rem;">No package activity to display.</div><?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="dashboard-section">
  <div class="section-title"><?= h($monthLabel) ?> Shoot & Income Details</div>
  <div class="section-subtitle">Every shoot scheduled in the selected month, including completed and pending work, package price, payment and income.</div>
  <div class="table-wrap"><table class="dash-table"><thead><tr><th>Customer</th><th>Package</th><th>Shoot Date</th><th>Package Price</th><th>Booking Status</th><th>Payment</th><th>Income</th></tr></thead><tbody>
  <?php if($monthlyBookings): foreach($monthlyBookings as $b): ?>
    <tr>
      <td><?= h($b['customer_name']) ?></td><td><?= h($b['package_name']) ?></td><td><?= date('d M Y',strtotime($b['booking_date'])) ?></td>
      <td><?= money($b['price']) ?></td><td><span class="status-text status-<?= h($b['status']) ?>"><?= h(ucfirst($b['status'])) ?></span></td>
      <td><?= h(ucfirst($b['payment_status'])) ?></td><td><b><?= money($b['income']) ?></b></td>
    </tr>
  <?php endforeach; else: ?><tr><td colspan="7" class="no-data">No shoots were recorded for <?= h($monthLabel) ?>.</td></tr><?php endif; ?>
  </tbody></table></div>
</div>

<div class="dashboard-section">
  <div class="section-title">Package Summary — <?= h($monthLabel) ?></div>
  <div class="table-wrap"><table class="dash-table"><thead><tr><th>Package</th><th>Shoots</th><th>Completed</th><th>Pending</th><th>Package Value</th><th>Income</th><th>Pending Amount</th></tr></thead><tbody>
  <?php if($monthlyPackages): foreach($monthlyPackages as $r): ?><tr><td><b><?= h($r['name']) ?></b></td><td><?= (int)$r['shoots'] ?></td><td><?= (int)$r['completed'] ?></td><td><?= (int)$r['pending'] ?></td><td><?= money($r['package_value']) ?></td><td><b><?= money($r['income']) ?></b></td><td><?= money($r['pending_income']) ?></td></tr><?php endforeach; else: ?><tr><td colspan="7" class="no-data">No package activity for <?= h($monthLabel) ?>.</td></tr><?php endif; ?>
  </tbody></table></div>
</div>

<div class="dashboard-section">
  <div class="section-title">Active Photoshoot Packages</div>
  <div class="section-subtitle">Current package details, pricing, duration, photographer and package image.</div>
  <div class="package-cards">
  <?php if (!$packages): ?><p style="color:#999;">No active packages found.</p><?php endif; ?>
  <?php foreach ($packages as $index=>$p): $img=packageImage((string)$p['name'],(int)$index); $created=!empty($p['created_at'])?strtotime($p['created_at']):false; $until=$created?strtotime('+30 days',$created):false; $expired=$until&&time()>$until; ?>
    <article class="pkg-card"><div class="pkg-img"><img src="<?= h($img) ?>" alt="<?= h($p['name']) ?>" loading="lazy" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='assets/Icons/Frame 1.png';"></div><div class="pkg-body"><div class="pkg-name"><?= h($p['name']) ?></div><div class="pkg-price"><?= money($p['price']) ?></div><div class="pkg-meta">Duration: <strong><?= h($p['duration']) ?></strong></div><div class="pkg-meta">Status: <span class="pill good"><?= h($p['status']) ?></span></div><div class="pkg-validity <?= $expired?'expired':'open' ?>"><?= $expired?'Listing expired':'Available package' ?></div><div class="package-detail-box"><div class="package-detail-title">Package Details</div><div class="pkg-desc">Professional photoshoot package with customized session coverage, edited photographs and dedicated session setup.</div></div><div class="pkg-photographer"><img src="assets/Icons/Frame 1.png" alt=""><span class="p-name">Light Studios Photographer</span><span class="p-tag">Photographer</span></div></div></article>
  <?php endforeach; ?>
  </div>
</div>

<div class="dashboard-section">
  <div class="section-title">Photo Shoot Packages</div><div class="section-subtitle">Choose a package based on session duration, edited photos, outfits and locations.</div>
  <div class="table-wrap"><table class="dash-table"><thead><tr><th>Package</th><th>Price</th><th>Duration</th><th>Included</th></tr></thead><tbody>
    <tr><td>Mini Session</td><td>LKR 5,000</td><td>30 min</td><td>5 edited photos, 1 outfit, 1 location</td></tr><tr><td>Classic Session</td><td>LKR 10,000</td><td>1 hour</td><td>15 edited photos, 2 outfits, 1 location</td></tr><tr><td>Premium Session</td><td>LKR 15,000</td><td>1.5 hours</td><td>25 edited photos, 2–3 outfits, 2 locations</td></tr><tr><td>Luxury Session</td><td>LKR 25,000</td><td>2–3 hours</td><td>40 edited photos, 3 outfits, 2 locations, premium retouching</td></tr>
  </tbody></table></div>
</div>

</div>

<script>
(function () {
  // Live updates without reloading/navigating the page.
  // This keeps the current scroll position and prevents the dashboard from jumping to the top.
  const REFRESH_MS = 5000;
  const live = document.getElementById('dashboard-live');
  if (!live) return;
  let busy = false;
  let lastHtml = live.innerHTML;

  async function updateDashboard() {
    if (busy || document.visibilityState !== 'visible') return;
    busy = true;
    try {
      const url = new URL(window.location.href);
      url.searchParams.set('_ajax', '1');
      url.searchParams.set('_ts', Date.now().toString());

      const response = await fetch(url.toString(), {
        cache: 'no-store',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      });
      if (!response.ok) return;

      const html = await response.text();
      const doc = new DOMParser().parseFromString(html, 'text/html');
      const incoming = doc.getElementById('dashboard-live');
      if (!incoming) return;

      const nextHtml = incoming.innerHTML;
      if (nextHtml === lastHtml) return;

      // Preserve the exact position before replacing dynamic dashboard content.
      const scrollX = window.scrollX;
      const scrollY = window.scrollY;
      live.innerHTML = nextHtml;
      lastHtml = nextHtml;

      requestAnimationFrame(function () {
        window.scrollTo(scrollX, scrollY);
      });
    } catch (error) {
      // Keep the current dashboard visible if a background refresh fails.
    } finally {
      busy = false;
    }
  }

  setInterval(updateDashboard, REFRESH_MS);
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
