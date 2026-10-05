<?php
require_once __DIR__ . '/config/db.php';
$pdo=getDB();
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function money($v){return 'LKR '.number_format((float)$v,2);}
$month=$_GET['month']??date('Y-m'); if(!preg_match('/^\d{4}-\d{2}$/',$month)) $month=date('Y-m');
$start=$month.'-01'; $end=date('Y-m-d',strtotime($start.' +1 month')); $label=date('F Y',strtotime($start));
$summary=['completed'=>0,'pending'=>0,'cancelled'=>0,'package_value'=>0,'income'=>0,'pending_income'=>0];
try{$st=$pdo->prepare("SELECT SUM(CASE WHEN b.status='completed' THEN 1 ELSE 0 END) completed,SUM(CASE WHEN b.status IN ('pending','confirmed','rescheduled') THEN 1 ELSE 0 END) pending,SUM(CASE WHEN b.status='cancelled' THEN 1 ELSE 0 END) cancelled,COALESCE(SUM(CASE WHEN b.status<>'cancelled' THEN p.price ELSE 0 END),0) package_value,COALESCE(SUM(CASE WHEN i.payment_status='paid' THEN i.total ELSE 0 END),0) income,COALESCE(SUM(CASE WHEN i.id IS NULL OR i.payment_status<>'paid' THEN p.price ELSE 0 END),0) pending_income FROM bookings b JOIN packages p ON p.id=b.package_id LEFT JOIN invoices i ON i.booking_id=b.id WHERE b.booking_date>=? AND b.booking_date<?");$st->execute([$start,$end]);$summary=array_merge($summary,$st->fetch()?:[]);}catch(Throwable $e){}
try{$st=$pdo->prepare("SELECT p.name,COUNT(DISTINCT b.id) shoots,SUM(CASE WHEN b.status='completed' THEN 1 ELSE 0 END) completed,SUM(CASE WHEN b.status IN ('pending','confirmed','rescheduled') THEN 1 ELSE 0 END) pending,COALESCE(SUM(CASE WHEN b.status<>'cancelled' THEN p.price ELSE 0 END),0) package_value,COALESCE(SUM(CASE WHEN i.payment_status='paid' THEN i.total ELSE 0 END),0) income,COALESCE(SUM(CASE WHEN i.id IS NULL OR i.payment_status<>'paid' THEN p.price ELSE 0 END),0) pending_income FROM bookings b JOIN packages p ON p.id=b.package_id LEFT JOIN invoices i ON i.booking_id=b.id WHERE b.booking_date>=? AND b.booking_date<? AND b.status<>'cancelled' GROUP BY p.id,p.name ORDER BY income DESC,shoots DESC,p.name");$st->execute([$start,$end]);$packages=$st->fetchAll();}catch(Throwable $e){$packages=[];}
try{$st=$pdo->prepare("SELECT b.booking_date,b.status,c.name customer_name,p.name package_name,p.price,COALESCE(i.payment_status,'not invoiced') payment_status,CASE WHEN i.payment_status='paid' THEN COALESCE(i.total,0) ELSE 0 END income FROM bookings b JOIN customers c ON c.id=b.customer_id JOIN packages p ON p.id=b.package_id LEFT JOIN invoices i ON i.booking_id=b.id WHERE b.booking_date>=? AND b.booking_date<? ORDER BY b.booking_date,b.booking_time,b.id");$st->execute([$start,$end]);$bookings=$st->fetchAll();}catch(Throwable $e){$bookings=[];}
$max=0;foreach($packages as $r)$max=max($max,(float)$r['income']);
$colors=['#1a73e8','#6c5ce7','#00a884','#f59e0b','#ef5350','#7b8794','#8e44ad','#16a085'];
$parts=[];$total=(float)$summary['income'];$offset=0;$i=0;foreach($packages as $r){$v=(float)$r['income'];if($v<=0)continue;$pct=$total?($v/$total*100):0;$parts[]=['name'=>$r['name'],'value'=>$v,'pct'=>$pct,'color'=>$colors[$i%count($colors)]];$i++;}
$grad=[];$s=0;foreach($parts as $x){$grad[]=$x['color'].' '.$s.'% '.($s+$x['pct']).'%';$s+=$x['pct'];}$pie=$grad?'conic-gradient('.implode(',',$grad).')':'#e9edf4';
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Light Studios - Monthly Income Report</title><style>
*{box-sizing:border-box}body{font-family:Arial,Helvetica,sans-serif;margin:0;color:#222;background:#fff}.report{max-width:1100px;margin:0 auto;padding:28px}.head{display:flex;align-items:center;gap:16px;border-bottom:2px solid #222;padding-bottom:16px}.head img{width:58px;height:58px;object-fit:contain}.brand{font-size:25px;font-weight:800;text-transform:lowercase}.subtitle{color:#666;margin-top:3px}.report-actions{margin:16px 0;display:flex;gap:8px}.btn{padding:9px 14px;border:0;border-radius:7px;cursor:pointer;background:#1a73e8;color:#fff;font-weight:700}.summary{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin:18px 0}.box{border:1px solid #ddd;border-radius:9px;padding:13px}.box small{display:block;color:#777}.box b{font-size:18px;display:block;margin-top:5px}.income{color:#1a73e8}.charts{display:grid;grid-template-columns:1.3fr .8fr;gap:18px;margin:18px 0}.card{border:1px solid #ddd;border-radius:9px;padding:15px}.card h2{font-size:16px;margin:0 0 12px}.chart-svg{width:100%;height:285px;display:block}.piearea{display:flex;align-items:center;justify-content:center;gap:18px;min-height:285px}.pie-svg{width:220px;height:220px;display:block;overflow:visible;flex:0 0 220px}.legend{font-size:11px;max-width:180px}.legend div{margin:7px 0}.dot{width:10px;height:10px;display:inline-block;border-radius:50%;margin-right:6px;vertical-align:middle}table{width:100%;border-collapse:collapse;margin-top:18px}th,td{padding:9px 8px;border-bottom:1px solid #ddd;text-align:left;font-size:11px}th{background:#f4f5f8}.status-completed{color:#16803a;font-weight:700}.status-pending,.status-confirmed,.status-rescheduled{color:#9a6500;font-weight:700}.status-cancelled{color:#b02a2a;font-weight:700}.footer{margin-top:20px;font-size:10px;color:#777;border-top:1px solid #ddd;padding-top:10px}@media(max-width:800px){.charts{grid-template-columns:1fr}.summary{grid-template-columns:repeat(2,1fr)}}@media print{*{-webkit-print-color-adjust:exact;print-color-adjust:exact}.report-actions{display:none!important}.report{max-width:none;padding:0}.charts{break-inside:avoid;page-break-inside:avoid}.card{break-inside:avoid;page-break-inside:avoid;overflow:visible}.piearea{overflow:visible}.pie-svg{overflow:visible}.card,table{break-inside:avoid;page-break-inside:avoid}}
</style></head><body><div class="report">
<div class="head"><img src="assets/Icons/Frame 1.png" alt="Light Studios logo"><div><div class="brand">light studios</div><div class="subtitle">Monthly Income & Photoshoot Report — <?= h($label) ?></div></div></div>
<div class="report-actions"><button class="btn" onclick="window.print()">🖨 Print Report</button><button class="btn" onclick="window.close()">Close</button></div>
<div class="summary"><div class="box income"><small>Income received</small><b><?= money($summary['income']) ?></b></div><div class="box"><small>Pending income</small><b><?= money($summary['pending_income']) ?></b></div><div class="box"><small>Completed shoots</small><b><?= (int)$summary['completed'] ?></b></div><div class="box"><small>Pending shoots</small><b><?= (int)$summary['pending'] ?></b></div></div>
<div class="charts">
<div class="card"><h2>Income by Package</h2>
<?php
$incomePackages=array_values(array_filter($packages,fn($r)=>(float)$r['income']>0));
$incomeMax=0; foreach($incomePackages as $r){$incomeMax=max($incomeMax,(float)$r['income']);}
if($incomePackages && $incomeMax>0):
$w=650; $h=285; $left=58; $right=12; $top=22; $bottom=55; $plotW=$w-$left-$right; $plotH=$h-$top-$bottom; $n=count($incomePackages); $gap=14; $barW=max(24,min(70,($plotW-$gap*($n+1))/$n));
?>
<svg class="chart-svg" viewBox="0 0 <?= $w ?> <?= $h ?>" role="img" aria-label="Income by package bar chart">
<line x1="<?= $left ?>" y1="<?= $top ?>" x2="<?= $left ?>" y2="<?= $top+$plotH ?>" stroke="#777" stroke-width="1"/>
<line x1="<?= $left ?>" y1="<?= $top+$plotH ?>" x2="<?= $w-$right ?>" y2="<?= $top+$plotH ?>" stroke="#777" stroke-width="1"/>
<?php for($g=0;$g<=4;$g++): $gv=$incomeMax*$g/4; $gy=$top+$plotH-($plotH*$g/4); ?>
<line x1="<?= $left ?>" y1="<?= $gy ?>" x2="<?= $w-$right ?>" y2="<?= $gy ?>" stroke="#e2e6ec" stroke-width="1"/>
<text x="<?= $left-7 ?>" y="<?= $gy+4 ?>" text-anchor="end" font-size="10" fill="#666"><?= h(money($gv)) ?></text>
<?php endfor; ?>
<text x="18" y="<?= $top+$plotH/2 ?>" transform="rotate(-90 18 <?= $top+$plotH/2 ?>)" text-anchor="middle" font-size="11" fill="#555">Income (LKR)</text>
<?php foreach($incomePackages as $idx=>$r): $v=(float)$r['income']; $bh=$incomeMax>0?($v/$incomeMax)*$plotH:0; $x=$left+$gap+$idx*($barW+$gap); $y=$top+$plotH-$bh; $cx=$x+$barW/2; ?>
<rect x="<?= $x ?>" y="<?= $y ?>" width="<?= $barW ?>" height="<?= $bh ?>" rx="4" fill="#1a73e8"/>
<text x="<?= $cx ?>" y="<?= max($top+11,$y-6) ?>" text-anchor="middle" font-size="10" fill="#222"><?= h(money($v)) ?></text>
<text x="<?= $cx ?>" y="<?= $top+$plotH+17 ?>" text-anchor="middle" font-size="9" fill="#333"><?= h($r['name']) ?></text>
<?php endforeach; ?>
<text x="<?= $left+$plotW/2 ?>" y="<?= $h-5 ?>" text-anchor="middle" font-size="11" fill="#555">Packages</text>
</svg>
<?php else: ?><p style="color:#777">No paid income recorded.</p><?php endif; ?></div>
<div class="card"><h2>Income Share by Package</h2><div class="piearea">
<?php if($parts):
$offset=0;
?>
<svg class="pie-svg" viewBox="0 0 220 220" role="img" aria-label="Income share by package" style="overflow:visible">
<circle cx="110" cy="110" r="78" fill="none" stroke="#e9edf4" stroke-width="42"/>
<?php foreach($parts as $x): $pct=(float)$x['pct']; $dashOffset=-$offset; ?>
<circle cx="110" cy="110" r="78" fill="none" stroke="<?= h($x['color']) ?>" stroke-width="42" stroke-linecap="butt" pathLength="100" stroke-dasharray="<?= h(number_format($pct,6,'.','')) ?> <?= h(number_format(100-$pct,6,'.','')) ?>" stroke-dashoffset="<?= h(number_format($dashOffset,6,'.','')) ?>" transform="rotate(-90 110 110)"/>
<?php $offset += $pct; endforeach; ?>
<circle cx="110" cy="110" r="48" fill="#fff"/>
<text x="110" y="103" text-anchor="middle" font-size="11" fill="#666">LKR</text>
<text x="110" y="118" text-anchor="middle" font-size="12" font-weight="700" fill="#444"><?= h(number_format($summary['income'],2)) ?></text>
<text x="110" y="132" text-anchor="middle" font-size="10" fill="#666">received</text>
</svg>
<div class="legend"><?php foreach($parts as $x): ?><div><span class="dot" style="background:<?= h($x['color']) ?>"></span><?= h($x['name']) ?> — <?= number_format($x['pct'],1) ?>%</div><?php endforeach; ?></div>
<?php else: ?><span style="color:#777">No income recorded.</span><?php endif; ?></div></div></div>
<h2 style="font-size:17px;margin-top:24px">All Shoots — <?= h($label) ?></h2><table><thead><tr><th>Customer</th><th>Package</th><th>Date</th><th>Price</th><th>Booking</th><th>Payment</th><th>Income</th></tr></thead><tbody><?php if($bookings):foreach($bookings as $b):?><tr><td><?= h($b['customer_name']) ?></td><td><?= h($b['package_name']) ?></td><td><?= date('d M Y',strtotime($b['booking_date'])) ?></td><td><?= money($b['price']) ?></td><td class="status-<?= h($b['status']) ?>"><?= h(ucfirst($b['status'])) ?></td><td><?= h(ucfirst($b['payment_status'])) ?></td><td><b><?= money($b['income']) ?></b></td></tr><?php endforeach;else:?><tr><td colspan="7">No shoots recorded for this month.</td></tr><?php endif;?></tbody></table>
<h2 style="font-size:17px;margin-top:24px">Package Summary</h2><table><thead><tr><th>Package</th><th>Shoots</th><th>Completed</th><th>Pending</th><th>Package Value</th><th>Income</th><th>Pending Amount</th></tr></thead><tbody><?php if($packages):foreach($packages as $r):?><tr><td><?= h($r['name']) ?></td><td><?= (int)$r['shoots'] ?></td><td><?= (int)$r['completed'] ?></td><td><?= (int)$r['pending'] ?></td><td><?= money($r['package_value']) ?></td><td><?= money($r['income']) ?></td><td><?= money($r['pending_income']) ?></td></tr><?php endforeach;else:?><tr><td colspan="7">No package activity.</td></tr><?php endif;?></tbody></table>
<div class="footer">Light Studios • Monthly report generated for <?= h($label) ?> • Income is based on paid invoices.</div>
</div><script>window.addEventListener('load',()=>setTimeout(()=>window.print(),350));</script></body></html>
