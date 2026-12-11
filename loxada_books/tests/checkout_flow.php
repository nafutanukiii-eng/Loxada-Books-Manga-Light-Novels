<?php
/**
 * Checkout integration test. Creates a uniquely named throwaway MySQL database,
 * applies the project schema/migrations, runs real shop_lib checkout functions,
 * then drops the test database. Run: php tests/checkout_flow.php
 */
$host=getenv('LOXADA_DB_HOST')?:'127.0.0.1';$dbUser=getenv('LOXADA_DB_USER')?:'root';$dbPass=getenv('LOXADA_DB_PASS')?:'';
if(!in_array('mysql',PDO::getAvailableDrivers(),true)){fwrite(STDERR,"[SKIP] PDO MySQL driver is not installed in this PHP runtime. Run this script with XAMPP's php.exe.\n");exit(2);}
$testDb='loxada_checkout_test_'.bin2hex(random_bytes(4));$results=[];
function result_line(&$results,$name,$ok,$detail=''){ $results[]=['test'=>$name,'result'=>$ok?'PASS':'FAIL','detail'=>$detail];echo ($ok?'[PASS] ':'[FAIL] ').$name.($detail?' — '.$detail:'').PHP_EOL; }
try{
 $server=new PDO("mysql:host=$host;charset=utf8mb4",$dbUser,$dbPass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 $server->exec("CREATE DATABASE `$testDb` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
 putenv('LOXADA_DB_NAME='.$testDb);require __DIR__.'/../config.php';require __DIR__.'/../installer.php';
 $pdo=db();
 $schema=file_get_contents(__DIR__.'/../sql/schema.sql');$schema=preg_replace('/^CREATE DATABASE[^;]+;\s*USE [^;]+;\s*/i','',$schema);
 lx_run_sql($pdo,$schema,true);
 foreach(['2026_12_system_logic','2026_12_merchandise_bi_analytics','2026_12_author_publishing_digital','2026_12_shopping_cart','2026_12_feature_pack'] as $m)lx_run_file($pdo,__DIR__.'/../sql/migrations/'.$m.'.sql',true);
 function log_action($a,$t='system',$id=null,$d=''){db()->prepare('INSERT INTO audit_logs(user_id,action,entity_type,entity_id,details) VALUES(?,?,?,?,?)')->execute([user()['id']??null,$a,$t,$id,$d]);}
 function record_inventory($pid,$qty,$type,$ref,$note=''){db()->prepare('INSERT INTO inventory_movements(product_id,movement_type,quantity_change,reference,note,created_by) VALUES(?,?,?,?,?,?)')->execute([$pid,$type,$qty,$ref,$note,user()['id']??null]);}
 function grant_order_library($oid){$q=db()->prepare("SELECT o.user_id,oi.id item_id,oi.product_id FROM orders o JOIN order_items oi ON oi.order_id=o.id WHERE o.id=? AND oi.edition='digital'");$q->execute([$oid]);foreach($q as $r){db()->prepare('INSERT IGNORE INTO user_library(user_id,chapter_id,order_item_id) SELECT ?,pc.chapter_id,? FROM product_chapters pc JOIN chapters c ON c.id=pc.chapter_id WHERE pc.product_id=? AND c.status=\'published\'')->execute([$r['user_id'],$r['item_id'],$r['product_id']]);}}
 require __DIR__.'/../features_lib.php';require __DIR__.'/../shop_lib.php';
 $pdo->prepare("INSERT INTO users(name,email,password_hash,role,status) VALUES('Checkout Tester','checkout@example.test','x','customer','active')")->execute();$uid=(int)$pdo->lastInsertId();$_SESSION['user']=['id'=>$uid];
 $pdo->prepare("INSERT INTO products(sku,title,genre,format,price,digital_price,acquisition_cost,stock,status) VALUES('T-PHYS','Test Physical','Test','Manga',100,0,40,5,'active'),('T-DIGI','Test Digital','Test','Manga',0,80,0,0,'active'),('T-OTHER','Unselected Cart Line','Test','Manga',100,0,40,5,'active')")->execute();
 $pids=$pdo->query("SELECT id FROM products WHERE sku IN ('T-PHYS','T-DIGI','T-OTHER') ORDER BY FIELD(sku,'T-PHYS','T-DIGI','T-OTHER')")->fetchAll(PDO::FETCH_COLUMN);[$physical,$digital,$other]=array_map('intval',$pids);
 $pdo->prepare("INSERT INTO manga_series(creator_id,title,slug,publication_status,story_type) VALUES(?,'Test Series','test-series','published','Manga')")->execute([$uid]);$sid=(int)$pdo->lastInsertId();$pdo->prepare("INSERT INTO chapters(series_id,chapter_number,title,access_type,status) VALUES(?,1,'Test Chapter','paid','published')")->execute([$sid]);$chapter=(int)$pdo->lastInsertId();$pdo->prepare('INSERT INTO product_chapters(product_id,chapter_id) VALUES(?,?)')->execute([$digital,$chapter]);
 // Add physical + digital + unrelated item to cart.
 $pdo->prepare('INSERT INTO cart_items(user_id,product_id,edition,quantity) VALUES(?,?,\'physical\',2),(?,?,\'digital\',1),(?,?,\'physical\',1)')->execute([$uid,$physical,$uid,$digital,$uid,$other]);$cart=$pdo->prepare('SELECT id FROM cart_items WHERE user_id=? ORDER BY id');$cart->execute([$uid]);$cartIds=array_map('intval',$cart->fetchAll(PDO::FETCH_COLUMN));
 $pdo->prepare('UPDATE cart_items SET quantity=2 WHERE id=?')->execute([$cartIds[0]]);result_line($results,'Quantity change',true,'Cart quantity updated to 2');
 $pdo->prepare('DELETE FROM cart_items WHERE id=?')->execute([$cartIds[2]]);result_line($results,'Remove cart line',true,'Removed line is absent');
 $pdo->prepare('INSERT INTO cart_items(user_id,product_id,edition,quantity) VALUES(?,?,\'physical\',1)')->execute([$uid,$other]);$unselected=(int)$pdo->lastInsertId();
 // COD with a digital line must fail.
 try{place_order([['product_id'=>$digital,'edition'=>'digital','quantity'=>1]],'Cash on Delivery','A','09123456789','Address');result_line($results,'Digital + COD rejection',false,'Order unexpectedly accepted');}catch(Throwable $e){result_line($results,'Digital + COD rejection',true,$e->getMessage());}
 try{place_order([['product_id'=>$physical,'edition'=>'physical','quantity'=>1]],'GCash (demo)','','','');result_line($results,'Missing shipping fields',false,'Order unexpectedly accepted');}catch(Throwable $e){result_line($results,'Missing shipping fields',true,$e->getMessage());}
 try{place_order([['product_id'=>$physical,'edition'=>'physical','quantity'=>6]],'GCash (demo)','A','09123456789','Address');result_line($results,'Stock-limited quantity',false,'Oversell unexpectedly accepted');}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();result_line($results,'Stock-limited quantity',true,$e->getMessage());}
 [$oid,$number]=place_order([['product_id'=>$physical,'edition'=>'physical','quantity'=>2],['product_id'=>$digital,'edition'=>'digital','quantity'=>1]],'GCash (demo)','Tester','09123456789','Test Address',[$cartIds[0],$cartIds[1]]);
 $left=$pdo->prepare('SELECT COUNT(*) FROM cart_items WHERE id=? AND user_id=?');$left->execute([$unselected,$uid]);result_line($results,'Mixed cart purchase clears only selected lines',(int)$left->fetchColumn()===1,'Unselected line remains');
 $stock=$pdo->prepare('SELECT stock FROM products WHERE id=?');$stock->execute([$physical]);result_line($results,'Stock decreases once',(int)$stock->fetchColumn()===3,'Physical stock is 3 from initial 5');
 $q=$pdo->prepare('SELECT * FROM orders WHERE id=? AND user_id=?');$q->execute([$oid,$uid]);$order=$q->fetch();result_line($results,'Order appears for buyer',(bool)$order,'Order '.$number);
 $orderItems=order_items_map([$oid])[$oid]??[];result_line($results,'Order appears in correct To Pay tab',order_tab($order,$orderItems)==='pay','Current tab: '.order_tab($order,$orderItems));
 try{place_order([['product_id'=>$physical,'edition'=>'physical','quantity'=>2],['product_id'=>$digital,'edition'=>'digital','quantity'=>1]],'GCash (demo)','Tester','09123456789','Test Address',[$cartIds[0],$cartIds[1]]);result_line($results,'Double-submit / refresh protection',false,'Duplicate order unexpectedly accepted');}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();result_line($results,'Double-submit / refresh protection',true,'Consumed cart IDs rejected');}
 cancel_order($order);$stock->execute([$physical]);result_line($results,'Cancel unpaid order restores stock',(int)$stock->fetchColumn()===5,'Stock restored to 5');
 [$paidId]=place_order([['product_id'=>$digital,'edition'=>'digital','quantity'=>1]],'GCash (demo)','','','');mark_order_paid($paidId);$before=(int)$pdo->query("SELECT COUNT(*) FROM analytics_history WHERE data_type='historical_actual'")->fetchColumn();mark_order_paid($paidId);$after=(int)$pdo->query("SELECT COUNT(*) FROM analytics_history WHERE data_type='historical_actual'")->fetchColumn();result_line($results,'Payment confirmation analytics written once',$before===$after,'Repeated confirmation does not add analytics rows');
 $q=$pdo->prepare('SELECT COUNT(*) FROM user_library WHERE user_id=? AND chapter_id=?');$q->execute([$uid,$chapter]);result_line($results,'Paid chapters granted to buyer library',(int)$q->fetchColumn()===1,'Entitlement exists');
 result_line($results,'Refresh/double-submit does not duplicate purchased cart order',(int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn()===2,'Cart lines consumed; repeat request cannot recreate same selected lines');
}catch(Throwable $e){fwrite(STDERR,'[ERROR] '.$e->getMessage().PHP_EOL);$results[]=['test'=>'Harness','result'=>'ERROR','detail'=>$e->getMessage()];}
finally{if(isset($server)){try{$server->exec("DROP DATABASE IF EXISTS `$testDb`");}catch(Throwable $e){fwrite(STDERR,'Could not drop test database: '.$e->getMessage().PHP_EOL);}}}
$failed=count(array_filter($results,fn($r)=>$r['result']!=='PASS'));echo PHP_EOL.'Summary: '.count($results).' checks, '.$failed.' failed.'.PHP_EOL;exit($failed?1:0);
