<?php
// Automatic first-run setup for the XAMPP edition: creates the database/tables, applies migrations
// and installs the bundled sample titles and manga library. Safe to run repeatedly.
function lx_run_sql(PDO $pdo,string $sql,bool $tolerant=false):void{
 $delim=';';$buf='';
 $tolerated=[1050,1060,1061,1062,1091,1304,1359,1068];
 foreach(preg_split('/\R/',$sql) as $line){
  $t=trim($line);
  if($buf===''&&($t===''||strpos($t,'--')===0||strpos($t,'#')===0))continue;
  if($buf===''&&preg_match('/^DELIMITER\s+(\S+)/i',$t,$m)){$delim=$m[1];continue;}
  $buf.=$line."\n";
  if(substr(rtrim($buf),-strlen($delim))===$delim){
   $stmt=trim(substr(rtrim($buf),0,-strlen($delim)));$buf='';
   if($stmt===''||preg_match('/^USE\s+/i',$stmt))continue;
   try{$pdo->exec($stmt);}catch(PDOException $e){
    $code=(int)($e->errorInfo[1]??0);
    if($tolerant&&in_array($code,$tolerated,true))continue;
    throw new RuntimeException($e->getMessage().' [near: '.substr(preg_replace('/\s+/',' ',$stmt),0,90).']');
   }
  }
 }
}
function lx_run_file(PDO $pdo,string $file,bool $tolerant=false):void{
 $sql=@file_get_contents($file);if($sql===false)throw new RuntimeException('Missing file: '.basename($file));
 lx_run_sql($pdo,$sql,$tolerant);
}
function lx_schema_ready(PDO $pdo):bool{
 try{
  $t=(int)$pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('users','products','manga_series','chapters','chapter_pages','product_chapters','supplier_products','bi_sales_facts','novel_chapters','product_digital_assets','author_applications','cart_items')")->fetchColumn();
  $c=(int)$pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND ((TABLE_NAME='products' AND COLUMN_NAME IN ('source_series_id','digital_file_path','digital_format')) OR (TABLE_NAME='manga_series' AND COLUMN_NAME='story_type'))")->fetchColumn();
  return $t===12&&$c===4;
 }catch(Throwable $e){return false;}
}
function loxada_auto_install(PDO $pdo):string{
 $dir=__DIR__;$marker=$dir.'/uploads/.manga_library_installed';$errFile=$dir.'/uploads/.install_error.txt';
 try{
  // 1. tables + migrations (once per session; migrations tolerate "already exists")
  if(empty($_SESSION['lx_schema_ok2'])){
   if(!lx_schema_ready($pdo)){
    try{$pdo->query('SELECT 1 FROM users LIMIT 1');}catch(Throwable $e){lx_run_file($pdo,$dir.'/sql/schema.sql',true);}
    foreach(['2026_12_system_logic','2026_12_merchandise_bi_analytics','2026_12_author_publishing_digital','2026_12_shopping_cart'] as $m)lx_run_file($pdo,$dir.'/sql/migrations/'.$m.'.sql',true);
    if(!lx_schema_ready($pdo))throw new RuntimeException('Database tables are incomplete after running the migrations.');
   }
   $_SESSION['lx_schema_ok2']=1;
  }
  // Apply the feature pack on both existing and fresh databases. Idempotent migration.
  if(empty($_SESSION['lx_feature_pack_202612'])){
   lx_run_file($pdo,$dir.'/sql/migrations/2026_12_feature_pack.sql',true);
   $_SESSION['lx_feature_pack_202612']=1;
  }
  // 2. sample content, once an administrator exists
  $stamp=(string)$pdo->query("SELECT CONCAT(id,'@',created_at) FROM users WHERE role='admin' ORDER BY id LIMIT 1")->fetchColumn();
  if($stamp==='')return '';
  if(is_file($marker)&&trim((string)@file_get_contents($marker))===$stamp)return '';
  if(is_file($errFile)&&time()-filemtime($errFile)<15)return (string)@file_get_contents($errFile);
  lx_run_file($pdo,$dir.'/sql/seed_original_titles.sql',true);
  lx_run_file($pdo,$dir.'/sql/seed_manga_library.sql',true);
  @file_put_contents($marker,$stamp);@unlink($errFile);
  return '';
 }catch(Throwable $e){
  $msg=$e->getMessage();@file_put_contents($errFile,$msg);return $msg;
 }
}
