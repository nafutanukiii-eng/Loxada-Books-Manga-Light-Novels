<?php
require_role(['admin']);
/* ---------- data helpers ---------- */
function dash_one(PDO $pdo, string $sql, array $args=[]): float { try { $q=$pdo->prepare($sql); $q->execute($args); return (float)$q->fetchColumn(); } catch (Throwable $e) { return 0; } }
function dash_rows(PDO $pdo, string $sql, array $args=[]): array { try { $q=$pdo->prepare($sql); $q->execute($args); return $q->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) { return []; } }
/* ---------- chart helpers (pure SVG/CSS, no external libraries) ---------- */
function dash_money_short($n){ $n=(float)$n; if($n>=1000000)return '₱'.rtrim(rtrim(number_format($n/1000000,1),'0'),'.').'M'; if($n>=1000)return '₱'.rtrim(rtrim(number_format($n/1000,1),'0'),'.').'k'; return '₱'.number_format($n,0); }
function dash_delta($cur,$prev){ if($prev>0){$p=($cur-$prev)/$prev*100;return[($p>=0?'▲ ':'▼ ').number_format(abs($p),0).'%',$p>=0?'up':'down'];} return $cur>0?['New','up']:['—','flat']; }
function dash_nice_max($m){ if($m<=0)return 1000; $e=pow(10,floor(log10($m/4))); foreach([1,1.5,2,2.5,3,4,5,6,8,10] as $f){ if(4*$f*$e>=$m)return 4*$f*$e; } return 40*$e; }
function dash_spark(array $v,string $color='#a95f46'): string {
 $w=100;$h=32;$n=count($v);if($n<2)return '';$max=max($v);$min=0;$rng=$max>$min?$max-$min:1;$pts=[];
 foreach($v as $i=>$val){$pts[]=[round($w*$i/($n-1),2),round($h-3-($h-6)*(($val-$min)/$rng),2)];}
 $line=implode(' ',array_map(fn($p)=>$p[0].','.$p[1],$pts));$area='0,'.$h.' '.$line.' '.$w.','.$h;
 return '<svg class="kpi-spark" viewBox="0 0 '.$w.' '.$h.'" preserveAspectRatio="none" aria-hidden="true"><polygon points="'.$area.'" fill="'.$color.'" opacity=".13"/><polyline points="'.$line.'" fill="none" stroke="'.$color.'" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"/></svg>';
}
function dash_area_chart(array $labels,array $values,array $counts,string $id,int $every=1): string {
 $W=720;$H=290;$pl=56;$pr=16;$pt=16;$pb=34;$n=count($values);if($n<1)return '';$iw=$W-$pl-$pr;$ih=$H-$pt-$pb;
 $max=dash_nice_max(max($values));
 $X=fn($i)=>$pl+($n>1?$iw*$i/($n-1):$iw/2);$Y=fn($v)=>$pt+$ih-($max>0?$ih*$v/$max:0);
 $P=[];foreach($values as $i=>$v)$P[]=[$X($i),$Y($v)];
 $cl=fn($y)=>max($pt,min($pt+$ih,$y));
 $d='M'.round($P[0][0],1).' '.round($P[0][1],1);
 for($i=0;$i<$n-1;$i++){$p0=$P[max($i-1,0)];$p1=$P[$i];$p2=$P[$i+1];$p3=$P[min($i+2,$n-1)];
  $d.=' C'.round($p1[0]+($p2[0]-$p0[0])/6,1).' '.round($cl($p1[1]+($p2[1]-$p0[1])/6),1).' '.round($p2[0]-($p3[0]-$p1[0])/6,1).' '.round($cl($p2[1]-($p3[1]-$p1[1])/6),1).' '.round($p2[0],1).' '.round($p2[1],1);}
 $area=$d.' L'.round($P[$n-1][0],1).' '.($pt+$ih).' L'.round($P[0][0],1).' '.($pt+$ih).' Z';
 $s='<svg class="chart-svg" viewBox="0 0 '.$W.' '.$H.'" role="img" aria-label="Revenue line chart, highest value '.e(dash_money_short(max($values))).'"><defs><linearGradient id="g'.$id.'" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#a95f46" stop-opacity=".34"/><stop offset="100%" stop-color="#a95f46" stop-opacity="0"/></linearGradient></defs><g class="chart-grid">';
 for($k=0;$k<=4;$k++){$val=$max*$k/4;$yy=$Y($val);$s.='<line x1="'.$pl.'" x2="'.($W-$pr).'" y1="'.round($yy,1).'" y2="'.round($yy,1).'"/><text x="'.($pl-9).'" y="'.round($yy+3.5,1).'" text-anchor="end">'.e(dash_money_short($val)).'</text>';}
 $s.='</g><g class="chart-xlabels">';
 foreach($labels as $i=>$lb){if($i%$every===0)$s.='<text x="'.round($X($i),1).'" y="'.($H-10).'" text-anchor="middle">'.e($lb).'</text>';}
 $s.='</g><path class="chart-area" d="'.$area.'" fill="url(#g'.$id.')"/><path class="chart-line" d="'.$d.'" fill="none"/><g class="chart-dots">';
 foreach($values as $i=>$v){$cx=round($P[$i][0],1);$cy=round($P[$i][1],1);$tip='data-label="'.e($labels[$i]).'" data-value="'.e(money($v)).'" data-orders="'.(int)($counts[$i]??0).'"';
  $s.='<circle class="dot'.($v>0?'':' is-zero').'" cx="'.$cx.'" cy="'.$cy.'" r="3.6"/><circle class="hit" cx="'.$cx.'" cy="'.$cy.'" r="'.max(8,min(18,$iw/max($n,1)/2)).'" '.$tip.' tabindex="0"/>';}
 return $s.'</g></svg>';
}
function dash_donut(array $items,string $center,string $sub,bool $stacked=false): string {
 $total=array_sum(array_column($items,1));$svg='<svg class="donut" viewBox="0 0 42 42" role="img" aria-label="'.e($sub.': '.$center).'"><circle cx="21" cy="21" r="15.9155" fill="none" stroke="#efe6db" stroke-width="5.2"/>';
 if($total>0){$off=25;foreach($items as $it){$pct=$it[1]/$total*100;if($pct<=0)continue;$len=max($pct-($pct<100?0.7:0),0.3);$svg.='<circle class="donut-seg" cx="21" cy="21" r="15.9155" fill="none" stroke="'.$it[2].'" stroke-width="5.2" stroke-dasharray="'.round($len,2).' '.round(100-$len,2).'" stroke-dashoffset="'.round($off,2).'"><title>'.e($it[0]).': '.number_format($pct,1).'%</title></circle>';$off-=$pct;}}
 $svg.='<text x="21" y="21.3" text-anchor="middle" class="donut-num">'.e($center).'</text><text x="21" y="26.2" text-anchor="middle" class="donut-sub">'.e($sub).'</text></svg>';
 $lg='<ul class="donut-legend">';foreach($items as $it){$pct=$total>0?$it[1]/$total*100:0;$lg.='<li><i style="background:'.$it[2].'"></i><span>'.e($it[0]).'</span><b>'.e($it[3]??number_format($it[1])).'</b><em>'.number_format($pct,0).'%</em></li>';}
 return '<div class="donut-wrap'.($stacked?' is-stacked':'').'">'.$svg.$lg.'</ul></div>';
}
function dash_hbars(array $items,float $max,?callable $fmt=null,?callable $color=null): string {
 $o='<div class="hbars">';$max=$max>0?$max:1;
 foreach($items as $i=>$it){$w=max(2,min(100,$it[1]/$max*100));$c=$color?$color($it[1],$i):'#a95f46';$val=$fmt?$fmt($it[1]):number_format($it[1]);
  $o.='<div class="hbar"><div class="hbar-top"><span class="hbar-label" title="'.e($it[0]).'">'.e($it[0]).'</span><b>'.e($val).'</b></div><div class="hbar-track"><i style="width:'.round($w,1).'%;background:'.$c.'"></i></div></div>';}
 return $o.'</div>';
}
function dash_stack(string $title,array $items): string {
 $t=array_sum(array_column($items,1));$o='<div class="stack-row"><div class="stack-title"><span>'.e($title).'</span><b>'.number_format($t).'</b></div><div class="stack">';
 if($t>0){foreach($items as $it){if($it[1]>0)$o.='<i style="width:'.round($it[1]/$t*100,2).'%;background:'.$it[2].'" title="'.e($it[0]).': '.number_format($it[1]).'"></i>';}}
 $o.='</div><div class="stack-legend">';foreach($items as $it)$o.='<span><i style="background:'.$it[2].'"></i>'.e($it[0]).' <b>'.number_format($it[1]).'</b></span>';
 return $o.'</div></div>';
}
/* ---------- gather live data ---------- */
$demo=isset($_GET['demo']);
$P=['#a95f46','#66775d','#c9a35a','#5b7c99','#8a6a8f','#d28b6f','#9aa58f'];
$todaySales=dash_one($pdo,"SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid' AND DATE(created_at)=CURDATE()");
$monthSales=dash_one($pdo,"SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid' AND YEAR(created_at)=YEAR(CURDATE()) AND MONTH(created_at)=MONTH(CURDATE())");
$pendingOrders=dash_one($pdo,"SELECT COUNT(*) FROM orders WHERE order_status NOT IN ('delivered','cancelled')");
$totalOrders=dash_one($pdo,"SELECT COUNT(*) FROM orders");
$avgOrder=dash_one($pdo,"SELECT COALESCE(AVG(total),0) FROM orders WHERE payment_status='paid'");
$customers=dash_one($pdo,"SELECT COUNT(*) FROM users WHERE role='customer'");
$authors=dash_one($pdo,"SELECT COUNT(*) FROM users WHERE role='author'");
$admins=dash_one($pdo,"SELECT COUNT(*) FROM users WHERE role='admin'");
$productsCount=dash_one($pdo,"SELECT COUNT(*) FROM products WHERE status='active'");
$lowStock=dash_one($pdo,"SELECT COUNT(*) FROM products WHERE status='active' AND stock<=5 AND price>0");
$pendingSeries=dash_one($pdo,"SELECT COUNT(*) FROM manga_series WHERE publication_status='pending'");
$pendingChapters=dash_one($pdo,"SELECT COUNT(*) FROM chapters WHERE status='pending'");
$pendingApps=dash_one($pdo,"SELECT COUNT(*) FROM author_applications WHERE status='pending'");
$pendingNovelChapters=dash_one($pdo,"SELECT COUNT(*) FROM novel_chapters WHERE status='pending'");
$pendingDigital=dash_one($pdo,"SELECT COUNT(*) FROM products WHERE product_review_status='pending'");
$recentOrders=dash_rows($pdo,"SELECT o.id,o.order_number,o.total,o.payment_status,o.order_status,o.created_at,u.name customer FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.created_at DESC LIMIT 7");
$stockRows=dash_rows($pdo,"SELECT title,stock FROM products WHERE status='active' AND price>0 ORDER BY stock ASC,title ASC LIMIT 8");
$recentActivity=dash_rows($pdo,"SELECT a.action,a.entity_type,a.details,a.created_at,u.name actor FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.created_at DESC LIMIT 6");
// daily series (30 days) and monthly series (12 months), paid orders only
$d30=[];for($i=29;$i>=0;$i--){$k=date('Y-m-d',strtotime("-$i day"));$d30[$k]=['l'=>date('M j',strtotime($k)),'v'=>0.0,'c'=>0];}
foreach(dash_rows($pdo,"SELECT DATE(created_at) d,SUM(total) v,COUNT(*) c FROM orders WHERE payment_status='paid' AND created_at>=CURDATE()-INTERVAL 29 DAY GROUP BY DATE(created_at)") as $r){if(isset($d30[$r['d']])){$d30[$r['d']]['v']=(float)$r['v'];$d30[$r['d']]['c']=(int)$r['c'];}}
$m12=[];for($i=11;$i>=0;$i--){$k=date('Y-m',strtotime("first day of -$i month"));$m12[$k]=['l'=>date('M',strtotime($k.'-01')),'v'=>0.0,'c'=>0];}
foreach(dash_rows($pdo,"SELECT DATE_FORMAT(created_at,'%Y-%m') ym,SUM(total) v,COUNT(*) c FROM orders WHERE payment_status='paid' AND created_at>=DATE_FORMAT(CURDATE()-INTERVAL 11 MONTH,'%Y-%m-01') GROUP BY ym") as $r){if(isset($m12[$r['ym']])){$m12[$r['ym']]['v']=(float)$r['v'];$m12[$r['ym']]['c']=(int)$r['c'];}}
$prev30=dash_one($pdo,"SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid' AND created_at>=CURDATE()-INTERVAL 59 DAY AND created_at<CURDATE()-INTERVAL 29 DAY");
$prev12=dash_one($pdo,"SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid' AND created_at>=DATE_FORMAT(CURDATE()-INTERVAL 23 MONTH,'%Y-%m-01') AND created_at<DATE_FORMAT(CURDATE()-INTERVAL 11 MONTH,'%Y-%m-01')");
$orders14=[];for($i=13;$i>=0;$i--)$orders14[date('Y-m-d',strtotime("-$i day"))]=0;
foreach(dash_rows($pdo,"SELECT DATE(created_at) d,COUNT(*) c FROM orders WHERE created_at>=CURDATE()-INTERVAL 13 DAY GROUP BY DATE(created_at)") as $r){if(isset($orders14[$r['d']]))$orders14[$r['d']]=(int)$r['c'];}
$statusCounts=[];foreach(dash_rows($pdo,"SELECT order_status s,COUNT(*) c FROM orders GROUP BY order_status") as $r)$statusCounts[$r['s']]=(int)$r['c'];
$editionRev=['physical'=>0,'digital'=>0];foreach(dash_rows($pdo,"SELECT oi.edition ed,SUM(oi.quantity*oi.unit_price) v FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.payment_status='paid' GROUP BY oi.edition") as $r)$editionRev[$r['ed']]=(float)$r['v'];
$genreRev=[];foreach(dash_rows($pdo,"SELECT COALESCE(NULLIF(p.genre,''),'Other') g,SUM(oi.quantity*oi.unit_price) v FROM order_items oi JOIN orders o ON o.id=oi.order_id JOIN products p ON p.id=oi.product_id WHERE o.payment_status='paid' GROUP BY g ORDER BY v DESC LIMIT 5") as $r)$genreRev[$r['g']]=(float)$r['v'];
$topProducts=[];foreach(dash_rows($pdo,"SELECT p.title,SUM(oi.quantity*oi.unit_price) v,SUM(oi.quantity) u FROM order_items oi JOIN orders o ON o.id=oi.order_id JOIN products p ON p.id=oi.product_id WHERE o.payment_status='paid' GROUP BY p.id,p.title ORDER BY v DESC LIMIT 5") as $r)$topProducts[]=[$r['title'],(float)$r['v'],(int)$r['u']];
$chFree=dash_one($pdo,"SELECT COUNT(*) FROM chapters WHERE status='published' AND access_type='free'");
$chPaid=dash_one($pdo,"SELECT COUNT(*) FROM chapters WHERE status='published' AND access_type='paid'");
$seriesStatus=[];foreach(dash_rows($pdo,"SELECT publication_status s,COUNT(*) c FROM manga_series GROUP BY publication_status") as $r)$seriesStatus[$r['s']]=(int)$r['c'];
$formatCounts=[];foreach(dash_rows($pdo,"SELECT format f,COUNT(*) c FROM products WHERE status='active' GROUP BY format") as $r)$formatCounts[$r['f']]=(int)$r['c'];

/* ---------- optional sample-data preview (clearly labelled) ---------- */
if($demo){
 mt_srand(7);$i=0;foreach($d30 as $k=>$_){$base=2600+$i*55+sin($i/1.15)*520+mt_rand(-380,720);$d30[$k]['v']=round(max(300,$base),2);$d30[$k]['c']=max(1,(int)round($base/430));$i++;}
 $i=0;foreach($m12 as $k=>$_){$base=34000+$i*4300+mt_rand(-3500,6200);$m12[$k]['v']=(float)$base;$m12[$k]['c']=(int)round($base/395);$i++;}
 $prev30=array_sum(array_column($d30,'v'))*0.86;$prev12=array_sum(array_column($m12,'v'))*0.7;
 $statusCounts=['placed'=>14,'processing'=>9,'packed'=>6,'shipped'=>11,'delivered'=>212,'cancelled'=>9];
 $sum12=array_sum(array_column($m12,'v'));$editionRev=['physical'=>round($sum12*0.58,2),'digital'=>round($sum12*0.42,2)];
 $names=array_values(array_unique(array_filter(array_column(dash_rows($pdo,"SELECT genre FROM products WHERE status='active'"),'genre'))));$names=array_slice(array_merge($names,['Fantasy Adventure','Slice of Life Romance','Cyberpunk Sci-Fi','Supernatural Comedy','Sports Game']),0,5);
 $genreRev=[];$gv=[0.31,0.24,0.19,0.15,0.11];foreach($names as $gi=>$g)$genreRev[$g]=round($sum12*$gv[$gi],2);
 $tp=dash_rows($pdo,"SELECT title FROM products WHERE status='active' ORDER BY id DESC LIMIT 5");$topProducts=[];$tv=[1.0,0.82,0.66,0.49,0.33];foreach($tp as $ti=>$r)$topProducts[]=[$r['title'],round($sum12*0.22*$tv[$ti],2),(int)round($sum12*0.22*$tv[$ti]/290)];
 $totalOrders=array_sum($statusCounts);$pendingOrders=$statusCounts['placed']+$statusCounts['processing']+$statusCounts['packed']+$statusCounts['shipped'];
 $todaySales=end($d30)['v'];$monthSales=end($m12)['v'];$avgOrder=$sum12/max(1,array_sum(array_column($m12,'c')));
 $o14=array_slice(array_column($d30,'c'),-14);$orders14=array_combine(array_keys($orders14),$o14);
}
$yesterdaySales=array_values($d30)[28]['v']??0;$prevMonth=array_values($m12)[10]['v']??0;
$d7=array_slice($d30,-7);$prev7=array_sum(array_column(array_slice($d30,-14,7),'v'));
$tot7=array_sum(array_column($d7,'v'));$tot30=array_sum(array_column($d30,'v'));$tot12=array_sum(array_column($m12,'v'));
$cnt7=array_sum(array_column($d7,'c'));$cnt30=array_sum(array_column($d30,'c'));$cnt12=array_sum(array_column($m12,'c'));
$ranges=[
 '7'=>['label'=>'7 days','tot'=>$tot7,'cnt'=>$cnt7,'delta'=>dash_delta($tot7,$prev7),'data'=>$d7,'every'=>1],
 '30'=>['label'=>'30 days','tot'=>$tot30,'cnt'=>$cnt30,'delta'=>dash_delta($tot30,$prev30),'data'=>$d30,'every'=>5],
 '12'=>['label'=>'12 months','tot'=>$tot12,'cnt'=>$cnt12,'delta'=>dash_delta($tot12,$prev12),'data'=>$m12,'every'=>1],
];
$hasSales=($tot12>0);
$tasks=[
 ['Author applications',$pendingApps,'author-application','Review applicants'],
 ['Manga submissions',$pendingSeries,'publishing','Review series'],
 ['Manga chapters',$pendingChapters,'publishing','Review chapters'],
 ['Light novel chapters',$pendingNovelChapters,'publishing','Review novels'],
 ['Digital product listings',$pendingDigital,'merchandise','Review products'],
 ['Orders to process',$pendingOrders,'orders','Manage orders'],
 ['Low-stock products',$lowStock,'merchandise','Check inventory'],
];
$taskTotal=array_sum(array_column($tasks,1));
$statusColors=['placed'=>'#c9a35a','processing'=>'#5b7c99','packed'=>'#8a6a8f','shipped'=>'#66775d','delivered'=>'#4f7548','cancelled'=>'#b8554a'];
$statusItems=[];foreach($statusColors as $s=>$c){if(!empty($statusCounts[$s]))$statusItems[]=[ucfirst($s),$statusCounts[$s],$c];}
foreach($statusCounts as $s=>$n){if(!isset($statusColors[$s]))$statusItems[]=[ucfirst($s),$n,'#9aa58f'];}
$genreItems=[];$gi=0;foreach($genreRev as $g=>$v){$genreItems[]=[$g,$v,$P[$gi%count($P)],money($v)];$gi++;}
$editionItems=[['Physical',$editionRev['physical'],'#a95f46',money($editionRev['physical'])],['Digital',$editionRev['digital'],'#5b7c99',money($editionRev['digital'])]];
[$dT,$dTc]=dash_delta($todaySales,$yesterdaySales);[$dM,$dMc]=dash_delta($monthSales,$prevMonth);
$kpis=[
 ['₱','Sales today',money($todaySales),$dT.' vs yesterday',$dTc,dash_spark(array_column($d7,'v'))],
 ['↗','Sales this month',money($monthSales),$dM.' vs last month',$dMc,dash_spark(array_column($m12,'v'),'#66775d')],
 ['▤','Total orders',number_format($totalOrders),number_format($pendingOrders).' in progress','flat',dash_spark(array_values($orders14),'#5b7c99')],
 ['◎','Avg. order value',money($avgOrder),'per paid order','flat',''],
 ['☺','Readers',number_format($customers),number_format($authors).' authors · '.number_format($admins).' admin','flat',''],
 ['▣','Active products',number_format($productsCount),number_format($lowStock).' low-stock alerts',$lowStock>0?'down':'flat',''],
];
$maxStock=max(10,...array_map('intval',array_column($stockRows,'stock')?:[0]));
?>
<link rel="stylesheet" href="assets/admin-dashboard.css">
<div class="admin-dash">
 <section class="dash-welcome">
  <div><span class="dash-eyebrow">LOXADA BOOKS · ADMINISTRATION</span><h1>Good day, <?=e(user()['name'])?>.</h1><p>Here's your store overview and the work that needs attention.</p></div>
  <div class="dash-date"><span>Today</span><b><?=date('l, F j, Y')?></b><small>All amounts in Philippine pesos (₱)</small>
   <?php if($demo):?><a class="dash-link-btn" href="index.php?page=admin-dashboard">← Back to live data</a><?php else:?><a class="dash-link-btn" href="index.php?page=admin-dashboard&demo=1">Preview with sample data</a><?php endif;?></div>
 </section>
 <?php if($demo):?><div class="sample-banner" role="note"><b>Sample data preview.</b> These charts show made-up numbers so you can see how the dashboard looks with activity. Nothing here is real or saved.</div><?php endif;?>

 <section class="dash-kpi-grid">
  <?php foreach($kpis as [$icon,$label,$value,$sub,$cls,$spark]):?>
  <article class="dash-kpi"><div class="kpi-head"><span class="stat-icon"><?=e($icon)?></span><small><?=e($label)?></small></div><strong><?=e($value)?></strong><em class="kpi-delta <?=e($cls)?>"><?=e($sub)?></em><?=$spark?></article>
  <?php endforeach;?>
 </section>

 <section class="dash-grid dash-grid-chart">
  <div class="dash-panel chart-panel" data-chart-tabs>
   <div class="dash-panel-head"><div><span class="dash-eyebrow">SALES TREND</span><h2>Revenue overview</h2><p>Confirmed (paid) orders only.</p></div>
    <div class="dash-tabs" role="tablist" aria-label="Revenue range"><?php foreach($ranges as $k=>$r):?><button type="button" role="tab" class="dash-tab" data-range="<?=$k?>" aria-selected="<?=(string)$k==='30'?'true':'false'?>"><?=(string)$k==='12'?'12M':$k.'D'?></button><?php endforeach;?></div></div>
   <div class="chart-summary"><?php foreach($ranges as $k=>$r):?><div class="chart-sum" data-range="<?=$k?>"<?=(string)$k==='30'?'':' hidden'?>><strong><?=money($r['tot'])?></strong><span class="kpi-delta <?=e($r['delta'][1])?>"><?=e($r['delta'][0])?></span><small>last <?=e($r['label'])?> · <?=number_format($r['cnt'])?> paid order<?=$r['cnt']==1?'':'s'?></small></div><?php endforeach;?></div>
   <div class="chart-box"><?php foreach($ranges as $k=>$r):?><div class="chart-view" data-range="<?=$k?>"<?=(string)$k==='30'?'':' hidden'?>><?=dash_area_chart(array_column($r['data'],'l'),array_column($r['data'],'v'),array_column($r['data'],'c'),'r'.$k,$r['every'])?></div><?php endforeach;?>
    <div class="chart-tip" hidden></div>
    <?php if(!$hasSales):?><div class="chart-empty"><b>No paid orders yet</b><span>The chart fills in as soon as you confirm a payment. <a href="index.php?page=admin-dashboard&demo=1">Preview with sample data</a></span></div><?php endif;?></div>
  </div>
  <div class="dash-panel">
   <div class="dash-panel-head"><div><span class="dash-eyebrow">FULFILMENT</span><h2>Orders by status</h2><p>Every order placed so far.</p></div></div>
   <?=dash_donut($statusItems,number_format($totalOrders),'orders')?>
   <?php if(!$statusItems):?><div class="dash-empty"><b>No orders yet</b><span>Order statuses will be charted here.</span></div><?php endif;?>
  </div>
 </section>

 <section class="dash-grid dash-grid-3">
  <div class="dash-panel">
   <div class="dash-panel-head"><div><span class="dash-eyebrow">BEST SELLERS</span><h2>Top products</h2><p>By paid revenue.</p></div></div>
   <?php if($topProducts):?><?=dash_hbars(array_map(fn($t)=>[$t[0],$t[1]],$topProducts),(float)$topProducts[0][1],fn($v)=>money($v),fn($v,$i)=>$P[$i%count($P)])?>
   <?php else:?><div class="dash-empty"><b>No sales yet</b><span>Your best sellers will rank here.</span></div><?php endif;?>
  </div>
  <div class="dash-panel">
   <div class="dash-panel-head"><div><span class="dash-eyebrow">CATEGORIES</span><h2>Revenue by genre</h2><p>Share of paid revenue.</p></div></div>
   <?=dash_donut($genreItems,dash_money_short(array_sum($genreRev)),'revenue',true)?>
  </div>
  <div class="dash-panel">
   <div class="dash-panel-head"><div><span class="dash-eyebrow">FORMAT</span><h2>Physical vs digital</h2><p>Share of paid revenue.</p></div></div>
   <?=dash_donut($editionItems,dash_money_short($editionRev['physical']+$editionRev['digital']),'revenue',true)?>
  </div>
 </section>

 <section class="dash-grid dash-main-grid">
  <div class="dash-panel dash-work-panel">
   <div class="dash-panel-head"><div><span class="dash-eyebrow">WORK QUEUE</span><h2>Needs your attention</h2><p>Pending reviews and operational reminders.</p></div><span class="dash-count"><?=number_format($taskTotal)?> tasks</span></div>
   <div class="dash-task-list">
    <?php foreach($tasks as [$label,$count,$url,$cta]):?><a class="dash-task" href="index.php?page=<?=e($url)?>"><span class="task-dot <?=((int)$count>0?'is-pending':'is-clear')?>"></span><span class="task-name"><?=e($label)?></span><b class="task-number"><?=number_format($count)?></b><span class="task-cta"><?=e($cta)?> →</span></a><?php endforeach;?>
   </div>
  </div>
  <div class="dash-panel">
   <div class="dash-panel-head"><div><span class="dash-eyebrow">CATALOG</span><h2>Content overview</h2><p>What's live on the platform.</p></div></div>
   <?=dash_stack('Published chapters',[['Free',$chFree,'#66775d'],['Paid',$chPaid,'#a95f46']])?>
   <?php $sc=['published'=>'#4f7548','pending'=>'#c9a35a','rejected'=>'#b8554a','draft'=>'#9aa58f'];$si=[];foreach($seriesStatus as $s=>$n)$si[]=[ucfirst($s),$n,$sc[$s]??'#9aa58f'];?>
   <?=dash_stack('Manga & novel series',$si)?>
   <?php $fi=[];$fc=0;foreach($formatCounts as $f=>$n){$fi[]=[$f,$n,$P[$fc%count($P)]];$fc++;}?>
   <?=dash_stack('Active products',$fi)?>
   <?=dash_stack('Community',[['Readers',$customers,'#5b7c99'],['Authors',$authors,'#c9a35a'],['Admins',$admins,'#a95f46']])?>
   <div class="dash-shortcuts"><a href="index.php?page=author-application">Review author applications <span>→</span></a><a href="index.php?page=publishing">Open publishing studio <span>→</span></a><a href="index.php?page=bi">Open BI & analytics <span>→</span></a></div>
  </div>
 </section>

 <section class="dash-grid dash-lower-grid">
  <div class="dash-panel"><div class="dash-panel-head"><div><span class="dash-eyebrow">LATEST TRANSACTIONS</span><h2>Recent orders</h2><p>Latest customer orders and their current status.</p></div><a class="dash-view-all" href="index.php?page=orders">View all →</a></div>
   <?php if($recentOrders):?><div class="dash-table-wrap"><table class="dash-table"><thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Payment</th><th>Order status</th></tr></thead><tbody><?php foreach($recentOrders as $o):?><tr><td><b><?=e($o['order_number'])?></b><small><?=e(date('M j, Y',strtotime($o['created_at'])))?></small></td><td><?=e($o['customer'])?></td><td><?=money($o['total'])?></td><td><span class="dash-status status-<?=e($o['payment_status'])?>"><?=e(ucwords(str_replace('_',' ',$o['payment_status'])))?></span></td><td><?=e(ucwords(str_replace('_',' ',$o['order_status'])))?></td></tr><?php endforeach;?></tbody></table></div><?php else:?><div class="dash-empty"><b>No orders yet</b><span>Customer orders will appear here once they are placed.</span></div><?php endif;?>
  </div>
  <div class="dash-panel"><div class="dash-panel-head"><div><span class="dash-eyebrow">INVENTORY WATCH</span><h2>Stock levels</h2><p>Lowest stock first. Red = out, amber = 5 or fewer.</p></div><a class="dash-view-all" href="index.php?page=merchandise">Manage →</a></div>
   <?php if($stockRows):?><?=dash_hbars(array_map(fn($r)=>[$r['title'],(int)$r['stock']],$stockRows),(float)$maxStock,fn($v)=>$v.' left',fn($v)=>$v<=0?'#b8554a':($v<=5?'#c9a35a':'#66775d'))?><?php else:?><div class="dash-empty"><b>No physical products</b><span>Stock levels will show here.</span></div><?php endif;?>
  </div>
 </section>

 <section class="dash-panel dash-activity-panel"><div class="dash-panel-head"><div><span class="dash-eyebrow">AUDIT TRAIL</span><h2>Recent admin activity</h2><p>A quick view of recorded system actions.</p></div></div>
  <?php if($recentActivity):?><div class="dash-activity-list"><?php foreach($recentActivity as $a):?><div class="dash-activity"><span class="activity-mark">•</span><div><b><?=e($a['action']?:'System activity')?></b><small><?=e($a['actor']?:'System')?> · <?=e($a['entity_type']?:'record')?><?=!empty($a['details'])?' · '.e($a['details']):''?></small></div><time><?=e(date('M j, g:i a',strtotime($a['created_at'])))?></time></div><?php endforeach;?></div><?php else:?><div class="dash-empty"><b>No activity recorded yet</b><span>Important account and administration actions will appear here.</span></div><?php endif;?>
 </section>
 <p class="dash-footnote">Sales figures include confirmed paid orders only. Simulated historical BI data is shown in the BI & Analytics section and is not included in live sales totals.</p>
</div>
<script src="assets/admin-dashboard.js" defer></script>
